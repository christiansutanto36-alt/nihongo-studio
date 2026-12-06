<?php
// admin: edit data pelanggan (nama, hp, peran). email sengaja ga bisa diubah dari sini,
// krn harus diverifikasi otp oleh pemilik emailnya (lewat halaman profil)
require 'koneksi.php';
wajib_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$s = $koneksi->prepare("SELECT id, nama, username, email, hp, role FROM tb_user WHERE id = ?");
$s->bind_param('i', $id);
$s->execute();
$u = $s->get_result()->fetch_assoc();

if (!$u) {
    flash('danger', 'Pelanggan tidak ditemukan.');
    ke('dashboard.php');
}

$diri_sendiri = ($id === (int) $_SESSION['id']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $nama = trim($_POST['nama'] ?? '');
    $hp   = bersihkan_hp(trim($_POST['hp'] ?? ''));
    // peran sendiri ga boleh diubah (biar ga ngunci diri dari admin)
    $role = $diri_sendiri ? $u['role'] : ($_POST['role'] ?? $u['role']);

    $u['nama'] = $nama;
    $u['hp']   = $hp;
    $u['role'] = $role;

    if (strlen($nama) < 2) {
        $error = 'Nama minimal 2 karakter.';
    } elseif (!valid_hp($hp)) {
        $error = 'No. HP tidak valid.';
    } elseif (!in_array($role, ['pelanggan', 'admin'], true)) {
        $error = 'Peran tidak valid.';
    } else {
        $q = $koneksi->prepare("UPDATE tb_user SET nama = ?, hp = ?, role = ? WHERE id = ?");
        $q->bind_param('sssi', $nama, $hp, $role, $id);
        $q->execute();
        flash('success', 'Data ' . $u['username'] . ' diperbarui.');
        ke('dashboard.php');
    }
}

$judul = 'Edit Pelanggan';
require 'header.php';
?>
<div class="container pt-5" style="max-width:560px">
    <h2 class="mb-4">Edit Pelanggan</h2>
    <form method="POST" class="box">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <div class="mb-3"><label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= e($u['username']) ?>" readonly>
        </div>
        <div class="mb-3"><label class="form-label">Email</label>
            <input type="text" class="form-control" value="<?= e($u['email']) ?>" readonly>
            <div class="form-text">Email hanya bisa diganti oleh pemilik akun (lewat verifikasi kode).</div>
        </div>
        <div class="mb-3"><label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama" class="form-control" value="<?= e($u['nama']) ?>" required>
        </div>
        <div class="mb-3"><label class="form-label">No. HP</label>
            <input type="text" name="hp" class="form-control" value="<?= e($u['hp']) ?>" required>
        </div>
        <div class="mb-4"><label class="form-label">Peran</label>
            <select name="role" class="form-select" <?= $diri_sendiri ? 'disabled' : '' ?>>
                <option value="pelanggan" <?= $u['role'] === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <?php if ($diri_sendiri): ?><div class="form-text">Peran akun sendiri tidak bisa diubah.</div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-earth">Simpan</button>
        <a href="dashboard.php" class="btn btn-outline-secondary">Batal</a>
    </form>
</div>
<?php require 'footer.php'; ?>
