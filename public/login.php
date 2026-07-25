<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use function App\Auth\autenticarAdmin;
use function App\Csrf\exigirCsrf;
use function App\Csrf\gerarTokenCsrf;
use function App\Database\getConnection;

gerarTokenCsrf();

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();

    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');
    $lembrarUsuario = isset($_POST['lembrar_usuario']);

    if (autenticarAdmin(getConnection(), $usuario, $senha)) {
        if ($lembrarUsuario) {
            setcookie('lembrar_usuario', $usuario, time() + 30 * 24 * 60 * 60, '/');
        }

        header('Location: /clientes.php');
        exit;
    }

    $erros[] = 'Usuário ou senha inválidos';
}

$usuarioPreenchido = (string) ($_COOKIE['lembrar_usuario'] ?? '');

require dirname(__DIR__) . '/templates/auth/login.php';
