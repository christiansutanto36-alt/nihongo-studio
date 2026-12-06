<?php
// login. akun yg blm verifikasi email dilempar ke halaman otp
require 'koneksi.php';
require 'otp.php';

if (!empty($_SESSION['id'])) {
    ke('index.php');
}

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');

    $stmt = $koneksi->prepare("SELECT id, username, password, role, email_verified,
        TIMESTAMPDIFF(SECOND, otp_dikirim, NOW()) AS detik
        FROM tb_user WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data && password_verify($_POST['password'] ?? '', $data['password'])) {
        if (!$data['email_verified']) {
            // kode dikirim ulang cuma kalau yg lama udh lewat 1 menit (anti spam email)
            if ($data['detik'] === null || $data['detik'] >= 60) {
                kirim_kode_baru($koneksi, $data['id']);
            }
            $_SESSION['verif_id'] = $data['id'];
            ke('verifikasi.php');
        }

        session_regenerate_id(true); // anti session fixation
        $_SESSION['id']       = $data['id'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role']     = $data['role'];
        ke($data['role'] === 'admin' ? 'dashboard.php' : 'index.php');
    }
    $error = 'Username atau password salah.';
}

$judul = 'Login';
require 'header.php';
?>
<div class="auth-card">
    <?= logo('logo-auth') ?>
    <h3>Selamat Datang</h3>
    <?php if (isset($_GET['verifikasi'])): ?><div class="alert alert-success">Email terverifikasi, silakan login.</div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3"><label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-3"><label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" name="login" class="btn btn-earth w-100">Login</button>
    </form>
    <p class="text-center mt-3 small">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
</div>
<?php require 'footer.php'; ?>
