<?php
// input kode otp. 2 mode:
//  - daftar baru: akun diaktifkan
//  - ganti email (email_baru terisi): email diganti kalau kodenya bener
require 'koneksi.php';
require 'otp.php';

if (empty($_SESSION['verif_id'])) {
    ke('login.php');
}
$id = (int) $_SESSION['verif_id'];

$stmt = $koneksi->prepare("SELECT email, email_baru, email_verified, otp_hash, otp_percobaan,
    (otp_expired > NOW()) AS berlaku,
    TIMESTAMPDIFF(SECOND, otp_dikirim, NOW()) AS detik
    FROM tb_user WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();

$ganti = $u && !empty($u['email_baru']);

// ga ada akun / udh aktif & ga lagi ganti email → ga ada yg perlu diverifikasi
if (!$u || ($u['email_verified'] == 1 && !$ganti)) {
    unset($_SESSION['verif_id']);
    ke('login.php');
}
// mode ganti email cuma boleh dari akun yg lagi login
if ($ganti && (int) ($_SESSION['id'] ?? 0) !== $id) {
    unset($_SESSION['verif_id']);
    ke('login.php');
}

$error = '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    // batalin ganti email
    if (isset($_POST['batal']) && $ganti) {
        $b = $koneksi->prepare("UPDATE tb_user SET email_baru = NULL WHERE id = ?");
        $b->bind_param('i', $id);
        $b->execute();
        reset_otp($koneksi, $id);
        unset($_SESSION['verif_id'], $_SESSION['dev_otp']);
        flash('info', 'Penggantian email dibatalkan.');
        ke('profil.php');
    }

    // cek kode
    if (isset($_POST['verifikasi'])) {
        $kode = trim($_POST['kode'] ?? '');

        if ($u['otp_percobaan'] >= 5) {
            $error = 'Terlalu banyak percobaan. Klik "Kirim ulang kode".';
        } elseif (!$u['berlaku']) {
            $error = 'Kode sudah kedaluwarsa. Klik "Kirim ulang kode".';
        } elseif (!password_verify($kode, (string) $u['otp_hash'])) {
            $n = $koneksi->prepare("UPDATE tb_user SET otp_percobaan = otp_percobaan + 1 WHERE id = ?");
            $n->bind_param('i', $id);
            $n->execute();
            $error = 'Kode salah.';
        } elseif ($ganti) {
            // email baru jgn sampe keburu dipakai akun lain
            $c = $koneksi->prepare("SELECT id FROM tb_user WHERE email = ? AND id <> ?");
            $c->bind_param('si', $u['email_baru'], $id);
            $c->execute();
            if ($c->get_result()->fetch_assoc()) {
                $error = 'Email itu sudah dipakai akun lain. Ganti dgn email lain lewat halaman profil.';
            } else {
                $s = $koneksi->prepare("UPDATE tb_user SET email = email_baru, email_baru = NULL WHERE id = ?");
                $s->bind_param('i', $id);
                $s->execute();
                reset_otp($koneksi, $id);
                unset($_SESSION['verif_id'], $_SESSION['dev_otp']);
                flash('success', 'Email berhasil diganti.');
                ke('profil.php');
            }
        } else {
            $s = $koneksi->prepare("UPDATE tb_user SET email_verified = 1 WHERE id = ?");
            $s->bind_param('i', $id);
            $s->execute();
            reset_otp($koneksi, $id);
            unset($_SESSION['verif_id'], $_SESSION['dev_otp']);
            ke('login.php?verifikasi=berhasil');
        }
    }

    // kirim ulang, jeda minimal 1 menit
    if (isset($_POST['kirim_ulang'])) {
        if ($u['detik'] !== null && $u['detik'] < 60) {
            $error = 'Tunggu ' . (60 - $u['detik']) . ' detik sebelum kirim ulang.';
        } elseif (kirim_kode_baru($koneksi, $id)) {
            $pesan = 'Kode baru sudah dikirim.';
        } else {
            $error = 'Gagal mengirim email. Coba lagi.';
        }
    }
}

// email disamarkan: ab***@gmail.com
$tujuan = $ganti ? $u['email_baru'] : $u['email'];
$bagian = explode('@', $tujuan);
$samar  = substr($bagian[0], 0, 2) . '***@' . ($bagian[1] ?? '');

$judul = 'Verifikasi Email';
require 'header.php';
?>
<div class="auth-card">
    <?= logo('logo-auth') ?>
    <h3 class="mb-2"><?= $ganti ? 'Verifikasi Email Baru' : 'Verifikasi Email' ?></h3>
    <p class="text-center text-muted small mb-4">Kami mengirim kode 6 digit ke <b><?= e($samar) ?></b>. Kode berlaku 10 menit.</p>

    <?php if (cfg('otp_dev') && isset($_SESSION['dev_otp'])): ?>
        <div class="alert alert-info text-center">Mode dev. Kode kamu: <b><?= e($_SESSION['dev_otp']) ?></b></div>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($pesan): ?><div class="alert alert-success"><?= e($pesan) ?></div><?php endif; ?>

    <form method="POST" class="mb-3">
        <?= csrf_field() ?>
        <input type="text" name="kode" class="form-control kode-otp mb-3"
            maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required autofocus>
        <button type="submit" name="verifikasi" class="btn btn-earth w-100">Verifikasi</button>
    </form>

    <form method="POST" class="text-center">
        <?= csrf_field() ?>
        <button type="submit" name="kirim_ulang" class="btn btn-link small">Kirim ulang kode</button>
        <?php if ($ganti): ?>
            <button type="submit" name="batal" class="btn btn-link small text-danger">Batalkan</button>
        <?php endif; ?>
    </form>
</div>
<?php require 'footer.php'; ?>
