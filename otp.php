<?php
// kirim & kelola kode otp. dipakai utk daftar baru dan ganti email

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// kirim email otp. mode dev: ga kirim apa2, kode cuma ditampilin di halaman verifikasi
function kirim_email($tujuan, $nama, $kode)
{
    if (cfg('otp_dev')) {
        $_SESSION['dev_otp'] = $kode;
        error_log("[OTP] $tujuan => $kode");
        return true;
    }

    require_once __DIR__ . '/phpmailer/Exception.php';
    require_once __DIR__ . '/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/SMTP.php';

    $pengirim = cfg('nama_pengirim', 'Nihongo Studio');

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = cfg('smtp_user');
        $mail->Password   = cfg('smtp_pass');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(cfg('smtp_user'), $pengirim);
        $mail->addAddress($tujuan, $nama);
        $mail->Subject = 'Kode verifikasi ' . $pengirim;
        $mail->Body    = "Halo $nama,\n\nKode verifikasi kamu: $kode\n\n"
            . "Kode berlaku 10 menit. Jangan bagikan kode ini ke siapa pun.\n\n"
            . "Kalau kamu tidak merasa meminta kode ini, abaikan saja email ini.";
        $mail->send();
        return true;
    } catch (Exception $ex) {
        error_log('Gagal kirim email: ' . $ex->getMessage());
        return false;
    }
}

// bikin kode baru, simpan hash-nya, kirim ke email.
// kalau lagi ganti email, tujuannya email_baru (bukan email lama)
function kirim_kode_baru($koneksi, $id_user)
{
    $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($kode, PASSWORD_DEFAULT);

    $upd = $koneksi->prepare("UPDATE tb_user
        SET otp_hash = ?, otp_expired = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
            otp_percobaan = 0, otp_dikirim = NOW()
        WHERE id = ?");
    $upd->bind_param('si', $hash, $id_user);
    $upd->execute();

    $q = $koneksi->prepare("SELECT nama, COALESCE(email_baru, email) AS tujuan FROM tb_user WHERE id = ?");
    $q->bind_param('i', $id_user);
    $q->execute();
    $u = $q->get_result()->fetch_assoc();

    return $u ? kirim_email($u['tujuan'], $u['nama'], $kode) : false;
}

// hapus data otp (setelah sukses / dibatalin)
function reset_otp($koneksi, $id_user)
{
    $q = $koneksi->prepare("UPDATE tb_user
        SET otp_hash = NULL, otp_expired = NULL, otp_percobaan = 0 WHERE id = ?");
    $q->bind_param('i', $id_user);
    $q->execute();
}
