<?php

declare(strict_types=1);

namespace App\Auth;

function estaAutenticado(): bool
{
    iniciarSessaoSegura();

    return isset($_SESSION['admin_id']);
}
