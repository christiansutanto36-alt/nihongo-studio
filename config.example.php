<?php
// Salin file ini jadi config.php, lalu isi sesuai punyamu. config.php JANGAN di-upload.
return [
    // database
    'db_host' => 'localhost',
    'db_user' => 'root',
    'db_pass' => '',
    'db_name' => 'nihongo_studio',

    // otp email. true = kode tampil di halaman (dev), false = kirim email beneran
    'otp_dev'       => true,
    'smtp_user'     => '',
    'smtp_pass'     => '',
    'nama_pengirim' => 'Nihongo Studio',

    // kontak & pembayaran (tampil di website)
    'no_wa'         => '62812xxxxxxxx', // format 62..., tanpa + dan tanpa 0 di depan
    'no_bayar'      => '0812xxxxxxxx',  // no rekening / e-wallet
    'nama_bank'     => '',              // contoh: SeaBank (boleh kosong)
    'nama_pemilik'  => 'Nihongo Studio',
    'alamat'        => '',              // boleh kosong
];
