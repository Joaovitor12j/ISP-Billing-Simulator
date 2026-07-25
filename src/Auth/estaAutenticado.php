<?php

declare(strict_types=1);

namespace App\Auth;

function estaAutenticado(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    return isset($_SESSION['admin_id']);
}
