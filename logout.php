<?php
// keluar: bersihin sesi (keranjang ikut hilang)
require 'koneksi.php';
session_unset();
session_destroy();
ke('login.php');
