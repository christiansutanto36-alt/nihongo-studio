<?php
// header + navbar. set $judul di halaman utk ganti judul tab
$judul    = isset($judul) ? $judul . ' · Nihongo Studio' : 'Nihongo Studio';
$jml_cart = count($_SESSION['cart'] ?? []);
$flash    = tampil_flash();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?></title>
    <link rel="icon" type="image/png" href="img/favicon.png">

    <!-- set tema sebelum halaman dirender, biar ga kedip putih -->
    <script>
        (function() {
            var t = localStorage.getItem('tema');
            if (t !== 'light' && t !== 'dark') {
                t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="img/logo-gelap.png" alt="Nihongo Studio" class="logo-nav">
            </a>
            <div class="navbar-nav ms-auto align-items-center">
                <a class="nav-link" href="index.php#kelas">Kelas</a>
                <a class="nav-link" href="keranjang.php">Keranjang (<?= $jml_cart ?>)</a>
                <?php if (isset($_SESSION['username'])): ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <a class="nav-link" href="dashboard.php">Admin</a>
                    <?php endif; ?>
                    <a class="nav-link" href="profil.php"><?= e($_SESSION['username']) ?></a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="login.php">Login</a>
                <?php endif; ?>
                <button type="button" id="btn-tema" class="btn-tema" aria-label="Ganti tema"></button>
            </div>
        </div>
    </nav>
    <?php if ($flash): ?>
        <div class="container pt-4"><?= $flash ?></div>
    <?php endif; ?>
