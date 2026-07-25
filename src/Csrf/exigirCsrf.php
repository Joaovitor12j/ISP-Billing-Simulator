<?php

declare(strict_types=1);

namespace App\Csrf;

function exigirCsrf(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!tokenCsrfValido($token)) {
        http_response_code(403);
        exit('Token CSRF inválido');
    }
}
