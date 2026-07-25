<?php

declare(strict_types=1);

namespace App\Csrf;

use function App\Http\escapeHtml;

function campoCsrfHtml(): string
{
    return '<input type="hidden" name="csrf_token" value="' . escapeHtml(gerarTokenCsrf()) . '">';
}
