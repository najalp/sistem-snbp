<?php
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/koneksi.php';
require_login();

$allowed_pages = [
    'beranda', 'siswa', 'siswa-input', 'siswa-edit',
    'nilai', 'nilai-input', 'laporan', 'export'
];
$page = $_GET['p'] ?? 'beranda';
if (!in_array($page, $allowed_pages, true)) {
    $page = 'beranda';
}
if ($page === 'export') {
    require __DIR__ . '/pages/export.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem SNBP</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <strong>Sistem SNBP</strong>
        <span>Halo, <?= e($_SESSION['nama'] ?? $_SESSION['username']) ?></span>
    </header>
    <aside class="sidebar">
        <nav>
            <a class="<?= $page === 'beranda' ? 'active' : '' ?>" href="<?= e(url('beranda')) ?>">Beranda</a>
            <p class="nav-label">Data Master</p>
            <a class="<?= str_starts_with($page, 'siswa') ? 'active' : '' ?>" href="<?= e(url('siswa')) ?>">Data Siswa</a>
            <p class="nav-label">Data Transaksi</p>
            <a class="<?= str_starts_with($page, 'nilai') ? 'active' : '' ?>" href="<?= e(url('nilai')) ?>">Nilai Siswa</a>
            <a class="<?= $page === 'laporan' ? 'active' : '' ?>" href="<?= e(url('laporan')) ?>">Laporan Eligible</a>
            <a href="logout.php">Logout</a>
        </nav>
    </aside>
    <main class="content">
        <?php if ($flash = notice()): ?>
            <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?php include __DIR__ . '/pages/' . $page . '.php'; ?>
    </main>
</div>
</body>
</html>
