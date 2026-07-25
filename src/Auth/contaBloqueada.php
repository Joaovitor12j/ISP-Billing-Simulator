<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

function contaBloqueada(PDO $conexao, string $usuario): bool
{
    $stmt = $conexao->prepare('SELECT bloqueado_ate FROM admins WHERE usuario = :usuario');
    $stmt->execute(['usuario' => $usuario]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    return $admin !== false && $admin['bloqueado_ate'] !== null && $admin['bloqueado_ate'] > date('Y-m-d H:i:s');
}
