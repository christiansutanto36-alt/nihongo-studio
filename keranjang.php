<?php
// keranjang (disimpan di session). tiap kelas cuma bisa 1x
require 'koneksi.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// tambah kelas, cuma kalau kuota msh ada & blm ada di keranjang
if (isset($_GET['tambah'])) {
    $id  = (int) $_GET['tambah'];
    $cek = $koneksi->prepare("SELECT id FROM tb_kelas WHERE id = ? AND kuota > 0");
    $cek->bind_param('i', $id);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0 && !in_array($id, $_SESSION['cart'])) {
        $_SESSION['cart'][] = $id;
    }
    ke('keranjang.php');
}

if (isset($_GET['hapus'])) {
    $_SESSION['cart'] = array_values(array_diff($_SESSION['cart'], [(int) $_GET['hapus']]));
    ke('keranjang.php');
}

// ambil detail kelas di keranjang (id udh di-cast int, aman utk IN)
$items = [];
$total = 0;
if ($_SESSION['cart']) {
    $ids   = implode(',', array_map('intval', $_SESSION['cart']));
    $items = $koneksi->query("SELECT * FROM tb_kelas WHERE id IN ($ids)")->fetch_all(MYSQLI_ASSOC);
    foreach ($items as $i) {
        $total += $i['harga'];
    }
}

$judul = 'Keranjang';
require 'header.php';
?>
<div class="container pt-5">
    <h2 class="mb-4">Keranjang</h2>
    <?php if (!$items): ?>
        <div class="box text-center">Keranjang masih kosong. <a href="index.php#kelas">Lihat kelas</a></div>
    <?php else: ?>
        <div class="box">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Kelas</th>
                            <th>Format</th>
                            <th class="text-end">Harga</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $i): ?>
                            <tr>
                                <td><?= e($i['kanji']) ?> &nbsp; <?= e($i['nama']) ?></td>
                                <td><?= e($i['format']) ?></td>
                                <td class="text-end"><?= rupiah($i['harga']) ?></td>
                                <td class="text-end"><a href="keranjang.php?hapus=<?= (int) $i['id'] ?>" class="btn btn-sm btn-outline-danger">Hapus</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th class="text-end"><?= rupiah($total) ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="text-end">
                <a href="index.php#kelas" class="btn btn-outline-secondary">Tambah Kelas Lain</a>
                <a href="checkout.php" class="btn btn-earth">Checkout</a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require 'footer.php'; ?>
