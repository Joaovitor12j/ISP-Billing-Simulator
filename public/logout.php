<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use function App\Auth\logout;

logout();

header('Location: /login.php');
exit;
