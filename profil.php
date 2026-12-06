<?php
// profil user: edit data diri, ganti email (wajib otp), ganti password, riwayat pesanan
require 'koneksi.php';
require 'otp.php';
wajib_login();

$id  = (int) $_SESSION['id'];
$err = ['profil' => '', 'password' => ''];

// ambil data user + detik sejak otp terakhir dikirim
function ambil_user($koneksi, $id)
{
    $q = $koneksi->prepare("SELECT nama, username, email, email_baru, hp,
        TIMESTAMPDIFF(SECOND, otp_dikirim, NOW()) AS detik
        FROM tb_user WHERE id = ?");
    $q->bind_param('i', $id);
    $q->execute();
    return $q->get_result()->fetch_assoc();
}
$u = ambil_user($koneksi, $id);

// isi form (kalau ada error, tampilkan lagi yg tadi diketik)
$form = ['nama' => $u['nama'], 'hp' => $u['hp'], 'email' => $u['email_baru'] ?: $u['email']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    // ---- simpan nama, hp, email ----
    if ($aksi === 'profil') {
        $form['nama']  = trim($_POST['nama'] ?? '');
        $form['hp']    = bersihkan_hp(trim($_POST['hp'] ?? ''));
        $form['email'] = strtolower(trim($_POST['email'] ?? ''));

        if (strlen($form['nama']) < 2) {
            $err['profil'] = 'Nama minimal 2 karakter.';
        } elseif (!valid_hp($form['hp'])) {
            $err['profil'] = 'No. HP tidak valid (contoh: 08123456789).';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $err['profil'] = 'Format email tidak valid.';
        } else {
            $s = $koneksi->prepare("UPDATE tb_user SET nama = ?, hp = ? WHERE id = ?");
            $s->bind_param('ssi', $form['nama'], $form['hp'], $id);
            $s->execute();

            if ($form['email'] === $u['email']) {
                // email sama kayak yg aktif → batalin permintaan ganti yg msh nunggu
                $b = $koneksi->prepare("UPDATE tb_user SET email_baru = NULL WHERE id = ?");
                $b->bind_param('i', $id);
                $b->execute();
                flash('success', 'Profil disimpan.');
                ke('profil.php');
            }

            // email beda → harus verifikasi otp dulu
            $c = $koneksi->prepare("SELECT id FROM tb_user WHERE email = ? AND id <> ? AND email_verified = 1");
            $c->bind_param('si', $form['email'], $id);
            $c->execute();

            if ($c->get_result()->fetch_assoc()) {
                $err['profil'] = 'Email itu sudah dipakai akun lain. (Nama & HP sudah tersimpan.)';
            } elseif ($u['detik'] !== null && $u['detik'] < 60) {
                $err['profil'] = 'Tunggu ' . (60 - $u['detik']) . ' detik sebelum minta kode lagi. (Nama & HP sudah tersimpan.)';
            } else {
                // sisa daftar lama yg ga pernah diverifikasi pakai email itu → buang
                $d = $koneksi->prepare("DELETE FROM tb_user WHERE email = ? AND email_verified = 0 AND id <> ?");
                $d->bind_param('si', $form['email'], $id);
                $d->execute();

                $n = $koneksi->prepare("UPDATE tb_user SET email_baru = ? WHERE id = ?");
                $n->bind_param('si', $form['email'], $id);
                $n->execute();

                if (kirim_kode_baru($koneksi, $id)) {
                    $_SESSION['verif_id'] = $id;
                    ke('verifikasi.php');
                }
                $err['profil'] = 'Gagal mengirim email verifikasi. Coba lagi. (Nama & HP sudah tersimpan.)';
            }
        }
    }

    // ---- ganti password ----
    if ($aksi === 'password') {
        $lama  = $_POST['lama'] ?? '';
        $baru  = $_POST['baru'] ?? '';
        $ulang = $_POST['ulang'] ?? '';

        $q = $koneksi->prepare("SELECT password FROM tb_user WHERE id = ?");
        $q->bind_param('i', $id);
        $q->execute();
        $hash_lama = $q->get_result()->fetch_assoc()['password'];

        if (!password_verify($lama, $hash_lama)) {
            $err['password'] = 'Password lama salah.';
        } elseif (strlen($baru) < 8) {
            $err['password'] = 'Password baru minimal 8 karakter.';
        } elseif ($baru !== $ulang) {
            $err['password'] = 'Ulangi password tidak sama.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $s = $koneksi->prepare("UPDATE tb_user SET password = ? WHERE id = ?");
            $s->bind_param('si', $hash, $id);
            $s->execute();
            session_regenerate_id(true);
            flash('success', 'Password berhasil diganti.');
            ke('profil.php');
        }
    }

    $u = ambil_user($koneksi, $id); // segarkan data utk tampilan
}

// ada permintaan ganti email yg msh nunggu → izinkan buka halaman verifikasi
if ($u['email_baru']) {
    $_SESSION['verif_id'] = $id;
}

// riwayat pesanan + nama kelasnya
$q = $koneksi->prepare("SELECT t.id_transaksi, t.tanggal, t.total_harga, t.status,
    GROUP_CONCAT(k.nama SEPARATOR ', ') AS kelas
    FROM tb_transaksi t
    LEFT JOIN tb_detail d ON d.id_transaksi = t.id_transaksi
    LEFT JOIN tb_kelas k ON k.id = d.id_kelas
    WHERE t.id_pelanggan = ?
    GROUP BY t.id_transaksi ORDER BY t.id_transaksi DESC");
$q->bind_param('i', $id);
$q->execute();
$riwayat = $q->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Profil';
require 'header.php';
?>
<div class="container pt-5" style="max-width:900px">
    <h2 class="mb-4">Profil</h2>

    <?php if ($u['email_baru']): ?>
        <div class="alert alert-info">
            Penggantian email ke <b><?= e($u['email_baru']) ?></b> belum selesai.
            <a href="verifikasi.php">Masukkan kode verifikasi</a>.
        </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <form method="POST" class="box h-100">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="profil">
                <h5 class="mb-3">Data Diri</h5>
                <?php if ($err['profil']): ?><div class="alert alert-danger"><?= e($err['profil']) ?></div><?php endif; ?>

                <div class="mb-3"><label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= e($u['username']) ?>" readonly>
                </div>
                <div class="mb-3"><label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?= e($form['nama']) ?>" required>
                </div>
                <div class="mb-3"><label class="form-label">No. HP</label>
                    <input type="text" name="hp" class="form-control" value="<?= e($form['hp']) ?>" required>
                </div>
                <div class="mb-3"><label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
                    <div class="form-text">Kalau email diganti, kami kirim kode ke email baru dulu.</div>
                </div>
                <button type="submit" class="btn btn-earth">Simpan</button>
            </form>
        </div>

        <div class="col-md-6">
            <form method="POST" class="box h-100">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="password">
                <h5 class="mb-3">Ganti Password</h5>
                <?php if ($err['password']): ?><div class="alert alert-danger"><?= e($err['password']) ?></div><?php endif; ?>

                <div class="mb-3"><label class="form-label">Password Lama</label>
                    <input type="password" name="lama" class="form-control" required>
                </div>
                <div class="mb-3"><label class="form-label">Password Baru</label>
                    <input type="password" name="baru" class="form-control" minlength="8" required>
                </div>
                <div class="mb-3"><label class="form-label">Ulangi Password Baru</label>
                    <input type="password" name="ulang" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-earth">Ganti Password</button>
            </form>
        </div>
    </div>

    <div class="box">
        <h5 class="mb-3">Riwayat Pesanan</h5>
        <?php if (!$riwayat): ?>
            <p class="mb-0 text-muted">Belum ada pesanan. <a href="index.php#kelas">Lihat kelas</a></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kelas</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $r): ?>
                            <tr>
                                <td><a href="struk.php?id=<?= (int) $r['id_transaksi'] ?>"><?= (int) $r['id_transaksi'] ?></a></td>
                                <td><?= e($r['kelas']) ?></td>
                                <td><?= e($r['tanggal']) ?></td>
                                <td><?= rupiah($r['total_harga']) ?></td>
                                <td><?= badge_status($r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require 'footer.php'; ?>
