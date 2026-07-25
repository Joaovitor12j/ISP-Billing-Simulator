<?php

declare(strict_types=1);

namespace App\Auth;

function exigirAutenticacao(): void
{
    if (!estaAutenticado()) {
        header('Location: /login.php');
        exit;
    }
}
