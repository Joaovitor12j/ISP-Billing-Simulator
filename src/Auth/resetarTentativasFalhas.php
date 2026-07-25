<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

function resetarTentativasFalhas(PDO $conexao, string $usuario): void
{
    $conexao->prepare('UPDATE admins SET tentativas_falhas = 0, bloqueado_ate = NULL WHERE usuario = :usuario')
        ->execute(['usuario' => $usuario]);
}
