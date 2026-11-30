// Contador de notas, aviso de perguntas sem resposta e de alterações não salvas.
(function () {
    'use strict';

    const form = document.getElementById('form-notas');
    if (!form) {
        return;
    }

    const perguntas = Array.from(form.querySelectorAll('.pergunta'));
    const progresso = document.getElementById('progresso');
    let alterado = false;

    const respondida = (pergunta) => pergunta.querySelector('input:checked') !== null;

    function marcar(pergunta, pendente) {
        pergunta.classList.toggle('pendente', pendente);
        pergunta.querySelector('.falta-nota').classList.toggle('d-none', !pendente);
    }

    function atualizarProgresso() {
        const total = perguntas.filter(respondida).length;
        progresso.textContent = total + ' de ' + perguntas.length + ' notas';
    }

    // A validação é feita aqui para levar o usuário até a primeira pergunta vazia.
    form.noValidate = true;

    form.addEventListener('change', (evento) => {
        alterado = true;
        marcar(evento.target.closest('.pergunta'), false);
        atualizarProgresso();
    });

    form.addEventListener('submit', (evento) => {
        const pendentes = perguntas.filter((pergunta) => !respondida(pergunta));
        pendentes.forEach((pergunta) => marcar(pergunta, true));

        if (pendentes.length > 0) {
            evento.preventDefault();
            pendentes[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            progresso.textContent = pendentes.length === 1
                ? 'Falta 1 nota'
                : 'Faltam ' + pendentes.length + ' notas';
            return;
        }
        alterado = false;
    });

    window.addEventListener('beforeunload', (evento) => {
        if (alterado) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });

    atualizarProgresso();
})();
