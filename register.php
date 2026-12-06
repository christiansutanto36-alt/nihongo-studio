<?php
// daftar akun baru. akun baru blm aktif sblm email diverifikasi lewat otp
require 'koneksi.php';
require 'otp.php';

if (!empty($_SESSION['id'])) {
    ke('index.php');
}

$error = '';
$nama = $username = $email = $hp = '';

if (isset($_POST['register'])) {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $hp       = bersihkan_hp(trim($_POST['hp'] ?? ''));
    $password = $_POST['password'] ?? '';

    // validasi dasar dulu
    if (strlen($nama) < 2) {
        $error = 'Nama minimal 2 karakter.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $error = 'Username 4-20 karakter, hanya huruf, angka, dan _.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!valid_hp($hp)) {
        $error = 'No. HP tidak valid (contoh: 08123456789).';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        // email / username udh dipakai akun yg terverifikasi?
        $cek = $koneksi->prepare("SELECT email FROM tb_user
            WHERE email_verified = 1 AND (email = ? OR username = ?)");
        $cek->bind_param('ss', $email, $username);
        $cek->execute();
        $ada = $cek->get_result()->fetch_assoc();

        if ($ada) {
            $error = ($ada['email'] === $email) ? 'Email sudah terdaftar.' : 'Username sudah digunakan.';
        } else {
            // sisa daftar lama yg ga pernah diverifikasi → buang
            $del = $koneksi->prepare("DELETE FROM tb_user
                WHERE email_verified = 0 AND (email = ? OR username = ?)");
            $del->bind_param('ss', $email, $username);
            $del->execute();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $koneksi->prepare("INSERT INTO tb_user (nama, email, username, password, hp)
                VALUES (?,?,?,?,?)");
            $ins->bind_param('sssss', $nama, $email, $username, $hash, $hp);
            $ins->execute();
            $id = $koneksi->insert_id;

            if (kirim_kode_baru($koneksi, $id)) {
                $_SESSION['verif_id'] = $id;
                ke('verifikasi.php');
            }
            $error = 'Gagal mengirim email verifikasi. Coba lagi beberapa saat.';
        }
    }
}

$judul = 'Daftar';
require 'header.php';
?>
<div class="auth-card">
    <?= logo('logo-auth') ?>
    <h3>Buat Akun</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3"><label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" value="<?= e($nama) ?>" required>
        </div>
        <div class="mb-3"><label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" value="<?= e($username) ?>" required>
        </div>
        <div class="mb-3"><label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" minlength="8" required>
        </div>
        <div class="mb-3"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
        </div>
        <div class="mb-3"><label class="form-label">No. HP</label>
            <input type="text" name="hp" class="form-control" value="<?= e($hp) ?>" required>
        </div>
        <button type="submit" name="register" class="btn btn-earth w-100">Daftar</button>
    </form>
    <p class="text-center mt-3 small">Sudah punya akun? <a href="login.php">Login</a></p>
</div>
<?php require 'footer.php'; ?>
