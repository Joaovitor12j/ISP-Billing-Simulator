<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

const LIMITE_TENTATIVAS_LOGIN = 5;
const BLOQUEIO_LOGIN_MINUTOS = 15;

function registrarTentativaFalha(PDO $conexao, string $usuario): void
{
    $stmtAtual = $conexao->prepare('SELECT tentativas_falhas FROM admins WHERE usuario = :usuario');
    $stmtAtual->execute(['usuario' => $usuario]);
    $admin = $stmtAtual->fetch(PDO::FETCH_ASSOC);

    if ($admin === false) {
        return;
    }

    $novasTentativas = (int) $admin['tentativas_falhas'] + 1;
    $bloqueadoAte = $novasTentativas >= LIMITE_TENTATIVAS_LOGIN
        ? date('Y-m-d H:i:s', time() + BLOQUEIO_LOGIN_MINUTOS * 60)
        : null;

    $stmt = $conexao->prepare(
        'UPDATE admins SET tentativas_falhas = :tentativas, bloqueado_ate = :bloqueado_ate WHERE usuario = :usuario'
    );
    $stmt->execute([
        'tentativas' => $novasTentativas,
        'bloqueado_ate' => $bloqueadoAte,
        'usuario' => $usuario,
    ]);
}
