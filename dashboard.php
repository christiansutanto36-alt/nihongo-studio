<?php
// dashboard admin: pesanan masuk, kelas, pelanggan
// semua aksi (lunas/hapus/tambah) lewat POST + token csrf, bukan link GET
require 'koneksi.php';
wajib_admin();

// bikin tombol kecil yg isinya form POST (dipakai di tabel)
function tombol_aksi($aksi, $id, $label, $kelas, $konfirmasi = '')
{
    $js = $konfirmasi ? ' onsubmit="return confirm(\'' . e($konfirmasi) . '\')"' : '';
    return '<form method="POST" class="d-inline"' . $js . '>'
        . csrf_field()
        . '<input type="hidden" name="aksi" value="' . e($aksi) . '">'
        . '<input type="hidden" name="id" value="' . (int) $id . '">'
        . '<button class="btn btn-sm ' . e($kelas) . '">' . e($label) . '</button></form>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';
    $idx  = (int) ($_POST['id'] ?? 0);

    // ---- tandai pesanan lunas ----
    if ($aksi === 'lunas') {
        $s = $koneksi->prepare("UPDATE tb_transaksi SET status = 'lunas' WHERE id_transaksi = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        flash('success', "Pesanan #$idx ditandai lunas.");

    // ---- hapus pesanan, kuota kelasnya dibalikin ----
    } elseif ($aksi === 'hapus_transaksi') {
        $koneksi->begin_transaction();
        $s = $koneksi->prepare("UPDATE tb_kelas k JOIN tb_detail d ON d.id_kelas = k.id
            SET k.kuota = k.kuota + 1 WHERE d.id_transaksi = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        $s = $koneksi->prepare("DELETE FROM tb_detail WHERE id_transaksi = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        $s = $koneksi->prepare("DELETE FROM tb_transaksi WHERE id_transaksi = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        $koneksi->commit();
        flash('success', "Pesanan #$idx dihapus, kuota dikembalikan.");

    // ---- tambah kelas ----
    } elseif ($aksi === 'tambah_kelas') {
        $kat    = (int) ($_POST['id_kategori'] ?? 0);
        $nama   = trim($_POST['nama'] ?? '');
        $kanji  = trim($_POST['kanji'] ?? '');
        $level  = trim($_POST['level'] ?? '');
        $durasi = trim($_POST['durasi'] ?? '');
        $format = trim($_POST['format'] ?? '');
        $harga  = (int) ($_POST['harga'] ?? -1);
        $kuota  = (int) ($_POST['kuota'] ?? -1);
        $desk   = trim($_POST['deskripsi'] ?? '');

        if ($nama === '' || $kanji === '' || $level === '' || $durasi === '' || $format === '' || $harga < 0 || $kuota < 0) {
            flash('danger', 'Data kelas belum lengkap atau angkanya tidak valid.');
        } else {
            $s = $koneksi->prepare("INSERT INTO tb_kelas (id_kategori, nama, kanji, level, durasi, format, harga, kuota, deskripsi)
                VALUES (?,?,?,?,?,?,?,?,?)");
            $s->bind_param('isssssiis', $kat, $nama, $kanji, $level, $durasi, $format, $harga, $kuota, $desk);
            $s->execute();
            flash('success', "Kelas $nama ditambahkan.");
        }

    // ---- hapus kelas (cuma kalau blm punya pendaftar) ----
    } elseif ($aksi === 'hapus_kelas') {
        $s = $koneksi->prepare("SELECT COUNT(*) FROM tb_detail WHERE id_kelas = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        if ($s->get_result()->fetch_row()[0] > 0) {
            flash('danger', 'Kelas ini sudah punya pendaftar, tidak bisa dihapus. Set kuota 0 saja kalau mau ditutup.');
        } else {
            $s = $koneksi->prepare("DELETE FROM tb_kelas WHERE id = ?");
            $s->bind_param('i', $idx);
            $s->execute();
            flash('success', 'Kelas dihapus.');
        }

    // ---- hapus pelanggan ----
    } elseif ($aksi === 'hapus_pelanggan') {
        $s = $koneksi->prepare("SELECT role FROM tb_user WHERE id = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        $target = $s->get_result()->fetch_assoc();

        $s = $koneksi->prepare("SELECT COUNT(*) FROM tb_transaksi WHERE id_pelanggan = ?");
        $s->bind_param('i', $idx);
        $s->execute();
        $jml_pesanan = $s->get_result()->fetch_row()[0];

        if ($idx === (int) $_SESSION['id']) {
            flash('danger', 'Akun sendiri tidak bisa dihapus.');
        } elseif (!$target) {
            flash('danger', 'Pelanggan tidak ditemukan.');
        } elseif ($target['role'] === 'admin') {
            flash('danger', 'Akun admin tidak bisa dihapus dari sini. Turunkan dulu perannya lewat Edit.');
        } elseif ($jml_pesanan > 0) {
            flash('danger', 'Pelanggan ini punya riwayat pesanan. Hapus pesanannya dulu kalau memang mau dihapus.');
        } else {
            $s = $koneksi->prepare("DELETE FROM tb_user WHERE id = ?");
            $s->bind_param('i', $idx);
            $s->execute();
            flash('success', 'Pelanggan dihapus.');
        }
    }

    ke('dashboard.php');
}

// data utk tampilan
$transaksi = $koneksi->query("SELECT t.*, u.nama FROM tb_transaksi t
    JOIN tb_user u ON t.id_pelanggan = u.id ORDER BY t.id_transaksi DESC")->fetch_all(MYSQLI_ASSOC);
$kelas = $koneksi->query("SELECT k.*, c.nama_kategori FROM tb_kelas k
    LEFT JOIN tb_kategori c ON k.id_kategori = c.id_kategori ORDER BY k.id")->fetch_all(MYSQLI_ASSOC);
$kategori = $koneksi->query("SELECT * FROM tb_kategori ORDER BY id_kategori")->fetch_all(MYSQLI_ASSOC);
$pelanggan = $koneksi->query("SELECT u.*,
    (SELECT COUNT(*) FROM tb_transaksi t WHERE t.id_pelanggan = u.id) AS jml_pesanan
    FROM tb_user u ORDER BY u.id")->fetch_all(MYSQLI_ASSOC);

$judul = 'Dashboard Admin';
require 'header.php';
?>
<div class="container pt-5">
    <h2 class="mb-4">Dashboard Admin</h2>

    <!-- pesanan masuk -->
    <div class="box mb-4">
        <h5>Pendaftaran Masuk</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Peserta</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transaksi as $t): ?>
                        <tr>
                            <td><a href="struk.php?id=<?= (int) $t['id_transaksi'] ?>"><?= (int) $t['id_transaksi'] ?></a></td>
                            <td><?= e($t['nama']) ?></td>
                            <td><?= e($t['tanggal']) ?></td>
                            <td><?= rupiah($t['total_harga']) ?></td>
                            <td><?= e($t['metode_pembayaran']) ?></td>
                            <td><?= badge_status($t['status']) ?></td>
                            <td class="text-end">
                                <?php if ($t['status'] !== 'lunas'): ?>
                                    <?= tombol_aksi('lunas', $t['id_transaksi'], 'Tandai Lunas', 'btn-success') ?>
                                <?php endif; ?>
                                <?= tombol_aksi('hapus_transaksi', $t['id_transaksi'], 'Hapus', 'btn-outline-danger', 'Hapus pesanan ini? Kuota kelasnya dikembalikan.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$transaksi): ?>
                        <tr><td colspan="7" class="text-center text-muted">Belum ada pesanan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- pelanggan -->
    <div class="box mb-4">
        <h5>Pelanggan</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>HP</th>
                        <th>Peran</th>
                        <th>Pesanan</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pelanggan as $p): ?>
                        <tr>
                            <td><?= e($p['nama']) ?></td>
                            <td><?= e($p['username']) ?></td>
                            <td>
                                <?= e($p['email']) ?>
                                <?php if (!$p['email_verified']): ?><span class="badge bg-secondary">belum verifikasi</span><?php endif; ?>
                            </td>
                            <td><?= e($p['hp']) ?></td>
                            <td><?= $p['role'] === 'admin' ? '<span class="badge bg-primary">admin</span>' : 'pelanggan' ?></td>
                            <td><?= (int) $p['jml_pesanan'] ?></td>
                            <td class="text-end">
                                <a href="pelanggan_edit.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <?php if ((int) $p['id'] === (int) $_SESSION['id']): ?>
                                    <span class="small text-muted">(kamu)</span>
                                <?php else: ?>
                                    <?= tombol_aksi('hapus_pelanggan', $p['id'], 'Hapus', 'btn-outline-danger', 'Hapus pelanggan ini?') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- kelas -->
    <div class="box mb-4">
        <h5>Kelas</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Kelas</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Kuota</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kelas as $k): ?>
                        <tr>
                            <td><?= e($k['kanji']) ?> &nbsp; <?= e($k['nama']) ?></td>
                            <td><?= e($k['nama_kategori']) ?></td>
                            <td><?= rupiah($k['harga']) ?></td>
                            <td><?= (int) $k['kuota'] ?></td>
                            <td class="text-end"><?= tombol_aksi('hapus_kelas', $k['id'], 'Hapus', 'btn-outline-danger', 'Hapus kelas ini?') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h6 class="mt-4">Tambah Kelas</h6>
        <form method="POST" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah_kelas">
            <div class="col-md-4"><input name="nama" class="form-control" placeholder="Nama kelas" required></div>
            <div class="col-md-2"><input name="kanji" class="form-control" placeholder="Kanji" maxlength="10" required></div>
            <div class="col-md-3">
                <select name="id_kategori" class="form-select">
                    <?php foreach ($kategori as $c): ?>
                        <option value="<?= (int) $c['id_kategori'] ?>"><?= e($c['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><input name="level" class="form-control" placeholder="Level (N5, Semua)" required></div>
            <div class="col-md-3"><input name="durasi" class="form-control" placeholder="Durasi" required></div>
            <div class="col-md-3"><input name="format" class="form-control" placeholder="Format (Grup/Privat)" required></div>
            <div class="col-md-3"><input name="harga" type="number" min="0" class="form-control" placeholder="Harga" required></div>
            <div class="col-md-3"><input name="kuota" type="number" min="0" class="form-control" placeholder="Kuota" required></div>
            <div class="col-12"><input name="deskripsi" class="form-control" placeholder="Deskripsi singkat"></div>
            <div class="col-12"><button type="submit" class="btn btn-earth">Tambah</button></div>
        </form>
    </div>
</div>
<?php require 'footer.php'; ?>
