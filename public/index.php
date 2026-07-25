<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use function App\Auth\exigirAutenticacao;

exigirAutenticacao();

require dirname(__DIR__) . '/templates/home/pagina.php';
