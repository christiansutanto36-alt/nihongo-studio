<?php
// koneksi db + fungsi bantu. di-require paling atas di tiap halaman

date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$config = require __DIR__ . '/config.php';

$koneksi = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if ($koneksi->connect_error) {
    die('koneksi gagal: ' . $koneksi->connect_error);
}
$koneksi->set_charset('utf8mb4');
$koneksi->query("SET time_zone = '+07:00'"); // samain sama php, biar jam otp & struk ga geser


/* ===== umum ===== */

// ambil isi config, kalau key-nya blm ada pakai default
function cfg($kunci, $default = '')
{
    global $config;
    return $config[$kunci] ?? $default;
}

// escape output html
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// redirect + stop
function ke($url)
{
    header('Location: ' . $url);
    exit;
}

// link wa ke nomor usaha, pesan boleh kosong
function link_wa($pesan = '')
{
    $url = 'https://wa.me/' . cfg('no_wa');
    return $pesan === '' ? $url : $url . '?text=' . urlencode($pesan);
}

// logo 2 versi, yg tampil diatur css sesuai tema
function logo($kelas = '')
{
    $k = e($kelas);
    return '<img src="img/logo-terang.png" alt="Nihongo Studio" class="logo-utk-terang ' . $k . '">'
        . '<img src="img/logo-gelap.png" alt="" class="logo-utk-gelap ' . $k . '">';
}


/* ===== pesan sekali tampil (flash) ===== */

function flash($tipe, $teks)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'teks' => $teks];
}

// dipanggil di header.php, otomatis hilang setelah tampil
function tampil_flash()
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($f['tipe']) . '">' . e($f['teks']) . '</div>';
}


/* ===== csrf: tiap form POST wajib bawa token ===== */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_cek()
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        die('Sesi form kadaluarsa. Kembali ke halaman sebelumnya lalu coba lagi.');
    }
}


/* ===== akses halaman ===== */

// wajib login. sekalian cek akunnya msh ada & ambil role terbaru
function wajib_login()
{
    global $koneksi;
    if (empty($_SESSION['id'])) {
        ke('login.php');
    }
    $id = (int) $_SESSION['id'];
    $q = $koneksi->prepare("SELECT username, role FROM tb_user WHERE id = ? AND email_verified = 1");
    $q->bind_param('i', $id);
    $q->execute();
    $u = $q->get_result()->fetch_assoc();

    if (!$u) { // akun udh dihapus admin
        session_unset();
        session_destroy();
        ke('login.php');
    }
    $_SESSION['username'] = $u['username'];
    $_SESSION['role']     = $u['role'];
}

function wajib_admin()
{
    wajib_login();
    if ($_SESSION['role'] !== 'admin') {
        ke('index.php');
    }
}


/* ===== validasi input ===== */

// buang spasi/strip/titik dari nomor hp
function bersihkan_hp($hp)
{
    return preg_replace('/[\s\-\.]/', '', $hp);
}

// hp indonesia: 08xx / 628xx / +628xx
function valid_hp($hp)
{
    return (bool) preg_match('/^(\+62|62|0)8[0-9]{8,12}$/', $hp);
}


/* ===== pembayaran & tampilan status ===== */

function daftar_metode()
{
    return ['Transfer Bank', 'E-Wallet', 'QRIS'];
}

// teks petunjuk bayar per metode (nomor diambil dari config)
function info_bayar($metode)
{
    $no   = cfg('no_bayar');
    $an   = cfg('nama_pemilik', 'Nihongo Studio');
    $bank = cfg('nama_bank');

    if ($metode === 'Transfer Bank') {
        return trim($bank . ' ' . $no) . ' a.n. ' . $an;
    }
    if ($metode === 'E-Wallet') {
        return 'DANA / OVO / GoPay ' . $no . ' a.n. ' . $an;
    }
    if ($metode === 'QRIS') {
        return 'Kode QR dikirim lewat WhatsApp setelah pesanan dibuat';
    }
    return '';
}

function badge_status($status)
{
    $kelas = $status === 'lunas' ? 'bg-success' : 'bg-warning text-dark';
    return '<span class="badge ' . $kelas . '">' . e($status) . '</span>';
}
