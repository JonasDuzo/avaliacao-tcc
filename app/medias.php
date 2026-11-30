<?php
// Cálculo das médias exibidas ao administrador.

declare(strict_types=1);

function media(array $valores): ?float
{
    return $valores === [] ? null : array_sum($valores) / count($valores);
}

function formatar_media(?float $valor): string
{
    return $valor === null ? '—' : number_format($valor, 2, ',', '.');
}

// Retorna, para cada grupo, as médias de cada avaliador e a média do grupo.
// A média do grupo considera somente os avaliadores que já enviaram notas.
function calcular_medias(PDO $pdo): array
{
    $notas = [];
    foreach ($pdo->query('SELECT usuario_id, grupo, pergunta, nota FROM notas') as $linha) {
        $notas[(int) $linha['grupo']][(int) $linha['usuario_id']][$linha['pergunta']] = (int) $linha['nota'];
    }

    $grupos = [];
    for ($grupo = 1; $grupo <= TOTAL_GRUPOS; $grupo++) {
        $avaliacoes = [];
        foreach ($notas[$grupo] ?? [] as $usuarioId => $respostas) {
            $avaliacao = ['notas' => $respostas];
            foreach (SECOES as $codigo => $secao) {
                $avaliacao[$codigo] = media(array_values(array_intersect_key($respostas, $secao['perguntas'])));
            }
            $avaliacao['geral'] = media(array_values(array_intersect_key($respostas, todas_perguntas())));
            $avaliacoes[$usuarioId] = $avaliacao;
        }

        $dados = ['grupo' => $grupo, 'avaliacoes' => $avaliacoes];
        foreach ([...array_keys(SECOES), 'geral'] as $campo) {
            $dados[$campo] = media(array_filter(
                array_column($avaliacoes, $campo),
                fn ($valor) => $valor !== null
            ));
        }
        $grupos[$grupo] = $dados;
    }

    return $grupos;
}

// Ordena da maior para a menor média; empates recebem a mesma posição.
function classificar(array $grupos): array
{
    $lista = array_values($grupos);
    usort($lista, function (array $a, array $b): int {
        return [$b['geral'] !== null, $b['geral'], $a['grupo']]
           <=> [$a['geral'] !== null, $a['geral'], $b['grupo']];
    });

    $posicao = 0;
    $anterior = null;
    foreach ($lista as $indice => &$item) {
        if ($item['geral'] === null) {
            $item['posicao'] = null;
            continue;
        }
        $atual = round($item['geral'], 2);
        if ($atual !== $anterior) {
            $posicao = $indice + 1;
            $anterior = $atual;
        }
        $item['posicao'] = $posicao;
    }
    unset($item);

    return $lista;
}
