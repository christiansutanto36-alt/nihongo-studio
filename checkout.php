<?php
// checkout: pilih metode bayar → buat pesanan → kuota dikurangi (dalam 1 transaksi db)
require 'koneksi.php';
wajib_login();

if (empty($_SESSION['cart'])) {
    ke('keranjang.php');
}

$ids   = implode(',', array_map('intval', $_SESSION['cart']));
$items = $koneksi->query("SELECT * FROM tb_kelas WHERE id IN ($ids)")->fetch_all(MYSQLI_ASSOC);

// kelas di keranjang ada yg udh dihapus admin → keranjang disesuaikan
if (count($items) !== count($_SESSION['cart'])) {
    $_SESSION['cart'] = array_map('intval', array_column($items, 'id'));
    flash('warning', 'Ada kelas di keranjang yang sudah tidak tersedia, keranjang diperbarui.');
    ke('keranjang.php');
}

$total = 0;
foreach ($items as $i) {
    $total += $i['harga'];
}

$error = '';
if (isset($_POST['buat_pesanan'])) {
    csrf_cek();
    $metode = $_POST['pembayaran'] ?? '';

    if (!in_array($metode, daftar_metode(), true)) {
        $error = 'Pilih metode pembayaran dulu.';
    } else {
        $koneksi->begin_transaction();
        try {
            $uid  = (int) $_SESSION['id'];
            $stmt = $koneksi->prepare("INSERT INTO tb_transaksi (id_pelanggan, total_harga, metode_pembayaran) VALUES (?,?,?)");
            $stmt->bind_param('iis', $uid, $total, $metode);
            $stmt->execute();
            $id_transaksi = $koneksi->insert_id;

            $det = $koneksi->prepare("INSERT INTO tb_detail (id_transaksi, id_kelas, harga) VALUES (?,?,?)");
            $kur = $koneksi->prepare("UPDATE tb_kelas SET kuota = kuota - 1 WHERE id = ? AND kuota > 0");
            foreach ($items as $i) {
                // kuota habis di tengah jalan (diambil org lain) → batal semua
                $kur->bind_param('i', $i['id']);
                $kur->execute();
                if ($kur->affected_rows == 0) {
                    throw new Exception('Kuota kelas ' . $i['nama'] . ' sudah penuh.');
                }
                $det->bind_param('iii', $id_transaksi, $i['id'], $i['harga']);
                $det->execute();
            }
            $koneksi->commit();
            $_SESSION['cart'] = [];
            ke('struk.php?id=' . $id_transaksi);
        } catch (Exception $ex) {
            $koneksi->rollback();
            $error = $ex->getMessage();
        }
    }
}

$judul = 'Checkout';
require 'header.php';
?>
<div class="container pt-5">
    <h2 class="mb-4">Checkout</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-md-6">
            <div class="box">
                <h5>Ringkasan</h5>
                <?php foreach ($items as $i): ?>
                    <div class="d-flex justify-content-between"><span><?= e($i['nama']) ?></span><span><?= rupiah($i['harga']) ?></span></div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between fw-bold"><span>Total</span><span><?= rupiah($total) ?></span></div>
            </div>
        </div>
        <div class="col-md-6">
            <form method="POST" class="box">
                <?= csrf_field() ?>
                <h5>Metode Pembayaran</h5>
                <?php foreach (daftar_metode() as $n => $m): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="pembayaran" value="<?= e($m) ?>" id="p<?= $n ?>" required>
                        <label class="form-check-label" for="p<?= $n ?>"><?= e($m) ?>
                            <small class="text-muted d-block"><?= e(info_bayar($m)) ?></small>
                        </label>
                    </div>
                <?php endforeach; ?>
                <button type="submit" name="buat_pesanan" class="btn btn-earth w-100 mt-3">Buat Pesanan</button>
            </form>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>
