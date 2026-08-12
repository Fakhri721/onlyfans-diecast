<?php
session_start();
require 'koneksi.php';

// 1. Pastikan cuma user login yang bisa nambahin
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// 2. Tangkap ID mobil yang mau dimasukin ke watchlist
if (isset($_GET['id'])) {
    $id_produk = mysqli_real_escape_string($koneksi, $_GET['id']);
    $id_user = $_SESSION['id_user'];

    // 3. Cek dulu, barangnya udah ada di watchlist belum? (Biar datanya nggak dobel)
    $cek_query = mysqli_query($koneksi, "SELECT * FROM watchlists WHERE id_user = '$id_user' AND id_produk = '$id_produk'");
    
    if (mysqli_num_rows($cek_query) == 0) {
        // Kalau belum ada, masukin ke database!
        mysqli_query($koneksi, "INSERT INTO watchlists (id_user, id_produk) VALUES ('$id_user', '$id_produk')");
    }

    // 4. Sukses! Langsung lempar ke halaman Watchlist biar usernya lihat hasilnya
    header("Location: watchlist.php");
    exit;
} else {
    // Kalau ID error/kosong, balikin ke Market
    header("Location: index.php");
    exit;
}
?>