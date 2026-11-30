<?php
// Tela do avaliador: escolhe o grupo e dá as notas.
// Cada avaliador vê somente as próprias notas, nunca as médias.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$usuario = exigir_perfil('avaliador');
$perguntas = todas_perguntas();

$enviando = $_SERVER['REQUEST_METHOD'] === 'POST';
$grupo = filter_var(
    $enviando ? ($_POST['grupo'] ?? null) : ($_GET['grupo'] ?? null),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => TOTAL_GRUPOS]]
) ?: null;

$erro = null;
$notas = [];

if ($enviando) {
    $recebidas = is_array($_POST['notas'] ?? null) ? $_POST['notas'] : [];
    foreach ($perguntas as $codigo => $texto) {
        $valor = $recebidas[$codigo] ?? null;
        if (is_string($valor) && preg_match('/^(10|[0-9])$/D', $valor)) {
            $notas[$codigo] = (int) $valor;
        }
    }

    if (!csrf_valido()) {
        $erro = 'A página expirou. Confira as notas e salve novamente.';
    } elseif ($grupo === null) {
        $erro = 'Escolha um grupo válido.';
    } elseif (count($notas) !== count($perguntas)) {
        $erro = 'Dê uma nota de 0 a 10 para todas as perguntas.';
    } else {
        $pdo = banco();
        $gravar = $pdo->prepare(
            'INSERT INTO notas (usuario_id, grupo, pergunta, nota, atualizado_em)
             VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (usuario_id, grupo, pergunta)
             DO UPDATE SET nota = excluded.nota, atualizado_em = excluded.atualizado_em'
        );
        $pdo->beginTransaction();
        foreach ($notas as $codigo => $nota) {
            $gravar->execute([$usuario['id'], $grupo, $codigo, $nota, date('Y-m-d H:i:s')]);
        }
        $pdo->commit();

        $_SESSION['aviso'] = "Notas do Grupo $grupo salvas com sucesso.";
        redirecionar('avaliar.php');
    }
} elseif ($grupo !== null) {
    $consulta = banco()->prepare('SELECT pergunta, nota FROM notas WHERE usuario_id = ? AND grupo = ?');
    $consulta->execute([$usuario['id'], $grupo]);
    $notas = array_map('intval', $consulta->fetchAll(PDO::FETCH_KEY_PAIR));
}

$consulta = banco()->prepare('SELECT DISTINCT grupo FROM notas WHERE usuario_id = ?');
$consulta->execute([$usuario['id']]);
$avaliados = array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

cabecalho('Avaliar', $usuario);
?>
<main class="container py-3 py-md-4 pagina-avaliacao">
    <?php if ($aviso !== null): ?>
        <div class="alert alert-success" role="alert"><?= e($aviso) ?></div>
    <?php endif; ?>
    <?php if ($erro !== null): ?>
        <div class="alert alert-danger" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-baseline gap-2 mb-3">
                <h1 class="h5 mb-0">Selecione o grupo</h1>
                <span class="small text-body-secondary"><?= count($avaliados) ?> de <?= TOTAL_GRUPOS ?> avaliados</span>
            </div>
            <div class="row row-cols-4 row-cols-md-8 g-2">
                <?php for ($n = 1; $n <= TOTAL_GRUPOS; $n++):
                    $feito = in_array($n, $avaliados, true);
                    $cor = $feito ? 'success' : 'primary';
                    $classe = $n === $grupo ? "btn-$cor" : "btn-outline-$cor";
                    ?>
                    <div class="col">
                        <a href="avaliar.php?grupo=<?= $n ?>" class="btn <?= $classe ?> w-100 botao-grupo"
                           aria-label="Grupo <?= $n ?><?= $feito ? ', já avaliado' : '' ?>"
                            <?= $n === $grupo ? 'aria-current="page"' : '' ?>>
                            <span class="d-block fs-4 fw-bold lh-1"><?= $n ?></span>
                            <span class="d-block small"><?= $feito ? '✓ feito' : 'grupo' ?></span>
                        </a>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <?php if ($grupo === null): ?>
        <p class="text-center text-body-secondary my-4">Toque em um grupo para começar a avaliação.</p>
    <?php else: ?>
        <form method="post" action="avaliar.php?grupo=<?= $grupo ?>" id="form-notas">
            <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
            <input type="hidden" name="grupo" value="<?= $grupo ?>">

            <h2 class="h4 mt-4 mb-1">Grupo <?= $grupo ?></h2>
            <p class="text-body-secondary">
                Dê uma nota de 0 a 10 para cada pergunta.
                <?php if (in_array($grupo, $avaliados, true)): ?>
                    Você já avaliou este grupo; salve novamente para alterar.
                <?php endif; ?>
            </p>

            <?php foreach (SECOES as $secao): ?>
                <h3 class="h5 text-primary mt-4 mb-3"><?= e($secao['titulo']) ?></h3>
                <?php $numero = 0; ?>
                <?php foreach ($secao['perguntas'] as $codigo => $texto): $numero++; ?>
                    <fieldset class="card border-0 shadow-sm mb-3 pergunta">
                        <div class="card-body">
                            <legend class="fs-6 fw-semibold mb-3"><?= $numero ?>. <?= e($texto) ?></legend>
                            <div class="escala">
                                <?php for ($nota = 0; $nota <= 10; $nota++): ?>
                                    <input type="radio" class="btn-check" name="notas[<?= $codigo ?>]"
                                           id="<?= $codigo ?>-<?= $nota ?>" value="<?= $nota ?>" required
                                        <?= ($notas[$codigo] ?? null) === $nota ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-primary" for="<?= $codigo ?>-<?= $nota ?>"><?= $nota ?></label>
                                <?php endfor; ?>
                            </div>
                            <div class="text-danger small mt-2 falta-nota d-none">Escolha uma nota.</div>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            <?php endforeach; ?>

            <div class="barra-salvar fixed-bottom bg-body border-top shadow">
                <div class="container d-flex align-items-center justify-content-between gap-3 py-2">
                    <span class="small" id="progresso" aria-live="polite"></span>
                    <button type="submit" class="btn btn-primary btn-lg">Salvar notas</button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</main>
<?php
rodape(['assets/avaliar.js']);
