<?php
// Perguntas da avaliação. Para mudar um texto, edite aqui.
// Não troque os códigos (doc1, apr1...) depois que houver notas gravadas.

declare(strict_types=1);

const SECOES = [
    'doc' => [
        'titulo'    => 'Documentação',
        'perguntas' => [
            'doc1' => 'A introdução apresenta com clareza o tema, o problema e a justificativa do projeto?',
            'doc2' => 'Os objetivos geral e específicos estão bem definidos e foram alcançados?',
            'doc3' => 'Os requisitos funcionais e não funcionais estão completos e bem descritos?',
            'doc4' => 'Os diagramas e a modelagem do banco de dados estão corretos e coerentes com o sistema?',
            'doc5' => 'O trabalho segue as normas da ABNT (formatação, citações e referências)?',
            'doc6' => 'O texto é claro, bem organizado e sem erros de português?',
        ],
    ],
    'apr' => [
        'titulo'    => 'Apresentação',
        'perguntas' => [
            'apr1' => 'Os integrantes demonstraram domínio do conteúdo e das tecnologias utilizadas?',
            'apr2' => 'A apresentação foi clara, organizada e dentro do tempo previsto?',
            'apr3' => 'Os slides e recursos visuais ajudaram a explicar o projeto?',
            'apr4' => 'O sistema foi demonstrado funcionando corretamente e atende ao que foi proposto?',
            'apr5' => 'A interface do sistema é intuitiva, responsiva e adequada ao público?',
            'apr6' => 'O grupo respondeu com segurança às perguntas da banca?',
        ],
    ],
];

// Todas as perguntas em uma única lista: código => texto.
function todas_perguntas(): array
{
    return array_merge(...array_values(array_column(SECOES, 'perguntas')));
}
