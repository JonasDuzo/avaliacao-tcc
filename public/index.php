<?php
// Tela de login.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

$logado = usuario_logado();
if ($logado !== null) {
    redirecionar(pagina_inicial($logado));
}

$erro = null;
$nomeDigitado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomeDigitado = is_string($_POST['usuario'] ?? null) ? strtolower(trim($_POST['usuario'])) : '';
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';

    if (!csrf_valido()) {
        $erro = 'A página expirou. Tente entrar novamente.';
    } else {
        $consulta = banco()->prepare('SELECT id, senha, perfil FROM usuarios WHERE usuario = ?');
        $consulta->execute([$nomeDigitado]);
        $usuario = $consulta->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            session_regenerate_id(true);
            $_SESSION = ['usuario_id' => $usuario['id']];
            redirecionar(pagina_inicial($usuario));
        }
        $erro = 'Usuário ou senha incorretos.';
    }
}

cabecalho('Entrar');
?>
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card shadow-sm border-0 w-100 cartao-login">
        <div class="card-body p-4">
            <h1 class="h4 text-center mb-1">Avaliação de TCC</h1>
            <p class="text-center text-body-secondary mb-4">Desenvolvimento de Sistemas</p>

            <?php if ($erro !== null): ?>
                <div class="alert alert-danger" role="alert"><?= e($erro) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php">
                <input type="hidden" name="csrf" value="<?= e(token_csrf()) ?>">
                <div class="mb-3">
                    <label for="usuario" class="form-label">Usuário</label>
                    <input type="text" class="form-control form-control-lg" id="usuario" name="usuario"
                           value="<?= e($nomeDigitado) ?>" autocomplete="username"
                           autocapitalize="none" autocorrect="off" spellcheck="false" required>
                </div>
                <div class="mb-4">
                    <label for="senha" class="form-label">Senha</label>
                    <input type="password" class="form-control form-control-lg" id="senha" name="senha"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">Entrar</button>
            </form>
        </div>
    </div>
</main>
<?php
rodape();
