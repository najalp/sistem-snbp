<?php
require_once __DIR__ . '/fungsi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem SNBP</title>
    <link rel="stylesheet" href="assets/css/style_login.css">
</head>
<body class="login-page">
    <main class="login-card">
        <h1>Sistem SNBP</h1>
        <p>Pemeringkatan dan Penetapan Siswa Eligible</p>
        <?php if ($flash = notice()): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <form action="cek_login.php" method="post" id="loginForm">
            <?= csrf_input() ?>
            <label for="username">Username</label>
            <input id="username" name="username" maxlength="50" autocomplete="username" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
