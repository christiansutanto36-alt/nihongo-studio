<?php
// beranda: hero, daftar kelas (bisa difilter per kategori), info kontak
require 'koneksi.php';

$kelas = $koneksi->query("SELECT k.*, c.nama_kategori FROM tb_kelas k
    LEFT JOIN tb_kategori c ON k.id_kategori = c.id_kategori ORDER BY k.id")->fetch_all(MYSQLI_ASSOC);
$kategori = $koneksi->query("SELECT * FROM tb_kategori ORDER BY id_kategori")->fetch_all(MYSQLI_ASSOC);

require 'header.php';
?>
<header class="hero">
    <div class="container">
        <div class="jp">日本語を学ぼう</div>
        <h1>Bahasa Jepang.<br>Dipelajari dengan tenang.</h1>
        <p class="lead">Kelas JLPT, percakapan, dan bisnis. Dari pemula sampai mahir.</p>
        <a href="#kelas" class="btn btn-earth">Lihat kelas</a>
        <a href="#tentang" class="btn btn-ghost">Pelajari lebih lanjut</a>
    </div>
</header>

<section id="kelas" class="band">
    <div class="container">
        <h2 class="sec-title">Pilih kelasmu.</h2>
        <p class="sec-sub">Semua level, satu tempat.</p>

        <div class="text-center mb-5">
            <button class="btn chip active" data-kat="all">Semua</button>
            <?php foreach ($kategori as $c): ?>
                <button class="btn chip" data-kat="<?= e($c['nama_kategori']) ?>"><?= e($c['nama_kategori']) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <?php foreach ($kelas as $k): ?>
                <?php $tanya = "Halo Nihongo Studio, saya tertarik dengan kelas *{$k['nama']}* (" . rupiah($k['harga']) . "). Mohon info lebih lanjut."; ?>
                <div class="col-md-6 col-lg-3 item" data-kat="<?= e($k['nama_kategori']) ?>">
                    <div class="card card-kelas">
                        <div class="kanji"><?= e($k['kanji']) ?></div>
                        <small class="text-muted"><?= e($k['nama_kategori']) ?> · <?= e($k['level']) ?></small>
                        <h5 class="mt-1"><?= e($k['nama']) ?></h5>
                        <p class="small"><?= e($k['deskripsi']) ?></p>
                        <p class="small text-muted mb-2"><?= e($k['durasi']) ?> · <?= e($k['format']) ?> · Kuota <?= (int) $k['kuota'] ?></p>
                        <div class="harga mb-3"><?= rupiah($k['harga']) ?></div>
                        <div class="d-grid gap-2 mt-auto">
                            <?php if ($k['kuota'] > 0): ?>
                                <a href="keranjang.php?tambah=<?= (int) $k['id'] ?>" class="btn btn-earth">Tambah ke keranjang</a>
                            <?php else: ?>
                                <button class="btn btn-secondary" disabled>Kuota penuh</button>
                            <?php endif; ?>
                            <a href="<?= e(link_wa($tanya)) ?>" target="_blank" class="text-center small">Tanya via WhatsApp ›</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="tentang" class="band band-dark">
    <div class="container text-center" style="max-width:720px">
        <h2 class="sec-title">Belajar dengan cara yang masuk akal.</h2>
        <p class="sec-sub">Kelas kecil, supaya semua peserta dapat perhatian.</p>
        <p class="mb-0">
            WhatsApp: <a href="<?= e(link_wa()) ?>" target="_blank">+<?= e(cfg('no_wa')) ?></a><br>
            <?php if (cfg('alamat')): ?>Alamat: <?= e(cfg('alamat')) ?><br><?php endif; ?>
            Senin–Sabtu, 09.00–20.00 WIB
        </p>
    </div>
</section>

<script>
    // filter kelas per kategori (tanpa reload)
    document.querySelectorAll('.chip').forEach(function(b) {
        b.addEventListener('click', function() {
            document.querySelectorAll('.chip').forEach(function(x) {
                x.classList.remove('active');
            });
            b.classList.add('active');
            document.querySelectorAll('.item').forEach(function(i) {
                i.style.display = (b.dataset.kat === 'all' || i.dataset.kat === b.dataset.kat) ? '' : 'none';
            });
        });
    });
</script>
<?php require 'footer.php'; ?>
