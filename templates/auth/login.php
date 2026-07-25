<?php

declare(strict_types=1);

use function App\Csrf\campoCsrfHtml;
use function App\Http\escapeHtml;

?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Login</title>
</head>
<body>
    <h1>Login</h1>

    <?php if ($erros !== []): ?>
        <ul style="color: red;">
            <?php foreach ($erros as $erro): ?>
                <li><?= escapeHtml($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/login.php">
        <?= campoCsrfHtml() ?>

        <label>
            Usuário
            <input type="text" name="usuario" value="<?= escapeHtml($usuarioPreenchido) ?>" required>
        </label>

        <label>
            Senha
            <input type="password" name="senha" required>
        </label>

        <label>
            <input type="checkbox" name="lembrar_usuario" value="1">
            Lembrar usuário
        </label>

        <button type="submit">Entrar</button>
    </form>
</body>
</html>
