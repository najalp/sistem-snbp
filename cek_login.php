<?php
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/koneksi.php';

require_post();
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
if ($username === '' || $password === '') {
    flash('error', 'Username dan password wajib diisi.');
    go('login.php');
}

$stmt = $db->prepare('SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password'])) {
    flash('error', 'Username atau password salah.');
    go('login.php');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['role'] = $user['role'];
$_SESSION['username'] = $user['username'];
flash('success', 'Berhasil masuk sebagai ' . $user['nama'] . '.');
go('index.php');
