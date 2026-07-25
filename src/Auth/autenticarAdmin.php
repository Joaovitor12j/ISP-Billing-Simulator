<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

function autenticarAdmin(PDO $conexao, string $usuario, string $senha): bool
{
    if (contaBloqueada($conexao, $usuario)) {
        return false;
    }

    $stmt = $conexao->prepare('SELECT id, senha_hash FROM admins WHERE usuario = :usuario');
    $stmt->execute(['usuario' => $usuario]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin === false || !password_verify($senha, $admin['senha_hash'])) {
        if ($admin !== false) {
            registrarTentativaFalha($conexao, $usuario);
        }

        return false;
    }

    resetarTentativasFalhas($conexao, $usuario);

    iniciarSessaoSegura();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];

    return true;
}
