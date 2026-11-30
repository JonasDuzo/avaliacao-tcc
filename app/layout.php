<?php
// Cabeçalho e rodapé comuns a todas as páginas.

declare(strict_types=1);

function cabecalho(string $titulo, ?array $usuario = null): void
{
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d6efd">
    <title><?= e($titulo) ?> · Avaliação de TCC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="assets/estilo.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<?php if ($usuario !== null): ?>
    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <span class="navbar-brand fw-semibold">Avaliação de TCC</span>
            <form method="post" action="sair.php" class="d-flex align-items-center gap-2 gap-sm-3">
                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                <span class="navbar-text text-white"><?= e($usuario['nome']) ?></span>
                <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
            </form>
        </div>
    </nav>
<?php endif; ?>
    <?php
}

function rodape(array $scripts = []): void
{
    ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<?php foreach ($scripts as $script): ?>
<script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
