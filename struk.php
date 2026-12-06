<?php
// struk pendaftaran. peserta cuma bisa lihat punya sendiri, admin bisa semua
require 'koneksi.php';
wajib_login();

$id   = (int) ($_GET['id'] ?? 0);
$uid  = (int) $_SESSION['id'];
$role = $_SESSION['role'];

$stmt = $koneksi->prepare("SELECT t.*, u.nama, u.hp FROM tb_transaksi t
    JOIN tb_user u ON t.id_pelanggan = u.id
    WHERE t.id_transaksi = ? AND (t.id_pelanggan = ? OR ? = 'admin')");
$stmt->bind_param('iis', $id, $uid, $role);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();
if (!$t) {
    ke('index.php');
}

$det = $koneksi->prepare("SELECT d.harga, k.nama FROM tb_detail d
    JOIN tb_kelas k ON d.id_kelas = k.id WHERE d.id_transaksi = ?");
$det->bind_param('i', $id);
$det->execute();
$rows = $det->get_result()->fetch_all(MYSQLI_ASSOC);

$bukti = "Halo Nihongo Studio, saya sudah melakukan pesanan #{$t['id_transaksi']} sebesar "
    . rupiah($t['total_harga']) . ". Berikut bukti pembayarannya.";

$judul = 'Struk #' . $t['id_transaksi'];
require 'header.php';
?>
<div class="container pt-5" style="max-width:640px">
    <div class="box">
        <?= logo('logo-struk') ?>
        <h3>Struk Pendaftaran</h3>
        <p class="text-muted mb-1">No. Pesanan: #<?= (int) $t['id_transaksi'] ?> · <?= e($t['tanggal']) ?></p>
        <p class="mb-3">Atas nama: <?= e($t['nama']) ?> (<?= e($t['hp']) ?>)</p>
        <table class="table">
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['nama']) ?></td>
                    <td class="text-end"><?= rupiah($r['harga']) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="fw-bold">
                <td>Total</td>
                <td class="text-end"><?= rupiah($t['total_harga']) ?></td>
            </tr>
        </table>
        <p>Metode bayar: <?= e($t['metode_pembayaran']) ?><br>
            Status: <?= badge_status($t['status']) ?></p>

        <?php if ($t['status'] !== 'lunas'): ?>
            <p class="small text-muted">Silakan bayar ke: <?= e(info_bayar($t['metode_pembayaran'])) ?>.
                Setelah bayar, kirim bukti lewat WhatsApp supaya pesananmu dikonfirmasi.</p>
        <?php endif; ?>

        <div class="no-print">
            <a href="<?= e(link_wa($bukti)) ?>" target="_blank" class="btn btn-success">Kirim Bukti Bayar via WA</a>
            <button onclick="window.print()" class="btn btn-outline-secondary">Cetak</button>
            <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>
