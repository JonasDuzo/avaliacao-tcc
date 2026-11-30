<?php
// Configuração, sessão, banco de dados e controle de acesso.

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

const TOTAL_GRUPOS = 8;
const DIR_DADOS = __DIR__ . '/../dados';

require __DIR__ . '/perguntas.php';
require __DIR__ . '/layout.php';

iniciar_sessao();

function iniciar_sessao(): void
{
    // A avaliação pode durar a apresentação inteira: a sessão vale 12 horas.
    $duracao = 12 * 60 * 60;
    $pasta = DIR_DADOS . '/sessoes';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0700, true);
    }

    ini_set('session.gc_maxlifetime', (string) $duracao);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    ini_set('session.use_strict_mode', '1');
    session_save_path($pasta);
    session_name('tcc_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function banco(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . DIR_DADOS . '/avaliacoes.sqlite', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    criar_tabelas($pdo);

    return $pdo;
}

function criar_tabelas(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id      INTEGER PRIMARY KEY AUTOINCREMENT,
        usuario TEXT NOT NULL UNIQUE,
        nome    TEXT NOT NULL,
        senha   TEXT NOT NULL,
        perfil  TEXT NOT NULL CHECK (perfil IN ('admin', 'avaliador'))
    )");

    $pdo->exec('CREATE TABLE IF NOT EXISTS notas (
        usuario_id    INTEGER NOT NULL REFERENCES usuarios(id),
        grupo         INTEGER NOT NULL CHECK (grupo BETWEEN 1 AND ' . TOTAL_GRUPOS . '),
        pergunta      TEXT    NOT NULL,
        nota          INTEGER NOT NULL CHECK (nota BETWEEN 0 AND 10),
        atualizado_em TEXT    NOT NULL,
        PRIMARY KEY (usuario_id, grupo, pergunta)
    )');

    if ((int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) {
        return;
    }

    // Usuários criados no primeiro acesso. As senhas são gravadas apenas como hash.
    $usuarios = [
        ['admin', 'Administrador', 'admin'],
        ['lucio', 'Lúcio', 'avaliador'],
        ['igor', 'Igor', 'avaliador'],
        ['guilherme', 'Guilherme', 'avaliador'],
    ];
    $inserir = $pdo->prepare(
        'INSERT OR IGNORE INTO usuarios (usuario, nome, senha, perfil) VALUES (?, ?, ?, ?)'
    );
    foreach ($usuarios as [$usuario, $nome, $perfil]) {
        $inserir->execute([$usuario, $nome, password_hash('123456', PASSWORD_DEFAULT), $perfil]);
    }
}

function e(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function pagina_inicial(array $usuario): string
{
    return $usuario['perfil'] === 'admin' ? 'admin.php' : 'avaliar.php';
}

function usuario_logado(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }
    $consulta = banco()->prepare('SELECT id, usuario, nome, perfil FROM usuarios WHERE id = ?');
    $consulta->execute([$_SESSION['usuario_id']]);

    return $consulta->fetch() ?: null;
}

// Garante que a página só seja aberta por quem tem o perfil indicado.
function exigir_perfil(string $perfil): array
{
    $usuario = usuario_logado();
    if ($usuario === null) {
        redirecionar('index.php');
    }
    if ($usuario['perfil'] !== $perfil) {
        redirecionar(pagina_inicial($usuario));
    }
    header('Cache-Control: no-store');

    return $usuario;
}

function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_valido(): bool
{
    $enviado = $_POST['csrf'] ?? '';

    return is_string($enviado) && hash_equals(token_csrf(), $enviado);
}
