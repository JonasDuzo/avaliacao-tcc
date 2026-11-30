<?php
// Painel do administrador: médias de cada avaliador e de cada grupo.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';
require __DIR__ . '/../app/medias.php';

$usuario = exigir_perfil('admin');

$avaliadores = banco()
    ->query("SELECT id, nome FROM usuarios WHERE perfil = 'avaliador' ORDER BY id")
    ->fetchAll(PDO::FETCH_KEY_PAIR);

$grupos = calcular_medias(banco());
$ranking = classificar($grupos);

$recebidas = array_sum(array_map(fn ($g) => count($g['avaliacoes']), $grupos));
$esperadas = TOTAL_GRUPOS * count($avaliadores);
$percentual = $esperadas > 0 ? (int) round($recebidas * 100 / $esperadas) : 0;

cabecalho('Médias', $usuario);
?>
<main class="container py-3 py-md-4">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Médias das avaliações</h1>
        <a href="admin.php" class="btn btn-outline-primary btn-sm">Atualizar</a>
    </div>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <p class="mb-2"><strong><?= $recebidas ?></strong> de <?= $esperadas ?> avaliações recebidas</p>
            <div class="progress mb-3" role="progressbar" aria-label="Avaliações recebidas"
                 aria-valuenow="<?= $percentual ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: <?= $percentual ?>%"></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($avaliadores as $id => $nome):
                    $feitos = count(array_filter($grupos, fn ($g) => isset($g['avaliacoes'][$id])));
                    ?>
                    <span class="badge text-bg-<?= $feitos === TOTAL_GRUPOS ? 'success' : 'secondary' ?>">
                        <?= e($nome) ?>: <?= $feitos ?>/<?= TOTAL_GRUPOS ?> grupos
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Classificação geral</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center mb-2 tabela-medias">
                    <thead>
                    <tr>
                        <th scope="col">Pos.</th>
                        <th scope="col" class="text-start">Grupo</th>
                        <th scope="col"><abbr title="Documentação">Doc.</abbr></th>
                        <th scope="col"><abbr title="Apresentação">Apres.</abbr></th>
                        <th scope="col">Média</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ranking as $item): ?>
                        <tr>
                            <td><?= $item['posicao'] === null ? '—' : $item['posicao'] . 'º' ?></td>
                            <th scope="row" class="text-start">
                                Grupo <?= $item['grupo'] ?>
                                <span class="d-block small fw-normal text-body-secondary text-nowrap">
                                    <?= count($item['avaliacoes']) ?>/<?= count($avaliadores) ?> avaliações
                                </span>
                            </th>
                            <td><?= formatar_media($item['doc']) ?></td>
                            <td><?= formatar_media($item['apr']) ?></td>
                            <td class="fw-bold"><?= formatar_media($item['geral']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="small text-body-secondary mb-0">
                A média do grupo considera apenas quem já avaliou. Com avaliações pendentes, o resultado é parcial.
            </p>
        </div>
    </section>

    <h2 class="h5 mb-3">Notas por grupo e por avaliador</h2>
    <div class="accordion shadow-sm" id="detalhes">
        <?php foreach ($grupos as $numero => $dados): ?>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                            data-bs-target="#grupo-<?= $numero ?>" aria-expanded="false"
                            aria-controls="grupo-<?= $numero ?>">
                        <span class="fw-semibold me-auto">Grupo <?= $numero ?></span>
                        <span class="badge text-bg-primary me-3">Média <?= formatar_media($dados['geral']) ?></span>
                    </button>
                </h3>
                <div id="grupo-<?= $numero ?>" class="accordion-collapse collapse" data-bs-parent="#detalhes">
                    <div class="accordion-body px-2 px-sm-3">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle text-center tabela-medias">
                                <thead>
                                <tr>
                                    <th scope="col" class="text-start">Avaliador</th>
                                    <th scope="col"><abbr title="Documentação">Doc.</abbr></th>
                                    <th scope="col"><abbr title="Apresentação">Apres.</abbr></th>
                                    <th scope="col">Média</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($avaliadores as $id => $nome):
                                    $avaliacao = $dados['avaliacoes'][$id] ?? null;
                                    ?>
                                    <tr>
                                        <th scope="row" class="text-start fw-normal"><?= e($nome) ?></th>
                                        <?php if ($avaliacao === null): ?>
                                            <td colspan="3" class="text-body-secondary">Ainda não avaliou</td>
                                        <?php else: ?>
                                            <td><?= formatar_media($avaliacao['doc']) ?></td>
                                            <td><?= formatar_media($avaliacao['apr']) ?></td>
                                            <td class="fw-bold"><?= formatar_media($avaliacao['geral']) ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-group-divider">
                                <tr>
                                    <th scope="row" class="text-start">Grupo</th>
                                    <th><?= formatar_media($dados['doc']) ?></th>
                                    <th><?= formatar_media($dados['apr']) ?></th>
                                    <th><?= formatar_media($dados['geral']) ?></th>
                                </tr>
                                </tfoot>
                            </table>
                        </div>

                        <?php if ($dados['avaliacoes'] !== []): ?>
                            <?php foreach (SECOES as $secao): ?>
                                <h4 class="h6 text-primary mt-4"><?= e($secao['titulo']) ?>: nota por pergunta</h4>
                                <ol class="list-group list-group-numbered">
                                    <?php foreach ($secao['perguntas'] as $codigo => $texto):
                                        $respostas = [];
                                        foreach ($dados['avaliacoes'] as $avaliacao) {
                                            if (isset($avaliacao['notas'][$codigo])) {
                                                $respostas[] = $avaliacao['notas'][$codigo];
                                            }
                                        }
                                        ?>
                                        <li class="list-group-item d-flex gap-2">
                                            <div class="flex-grow-1">
                                                <div class="mb-2"><?= e($texto) ?></div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php foreach ($avaliadores as $id => $nome): ?>
                                                        <span class="badge text-bg-light border">
                                                            <?= e($nome) ?>:
                                                            <?= $dados['avaliacoes'][$id]['notas'][$codigo] ?? '—' ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                    <span class="badge text-bg-primary">
                                                        Média: <?= formatar_media(media($respostas)) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>
<?php
rodape();
