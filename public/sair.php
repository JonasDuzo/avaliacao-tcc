<?php
// Encerra a sessão.

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    unset($cookie['lifetime']);
    setcookie(session_name(), '', ['expires' => time() - 3600] + $cookie);
    session_destroy();
}

redirecionar('index.php');
