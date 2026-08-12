<?php
session_start();
require 'koneksi.php';

// Pastikan yang nge-post ini beneran admin
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    
    // Tangkap data dari form tabel admin
    $id_transaksi = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $ongkir = mysqli_real_escape_string($koneksi, $_POST['ongkir']);

    // 1. Ambil harga_beli awal barang dari database
    $query_harga = mysqli_query($koneksi, "SELECT harga_beli FROM transactions WHERE id_transaksi = '$id_transaksi'");
    $data_transaksi = mysqli_fetch_assoc($query_harga);
    
    $harga_barang = $data_transaksi['harga_beli'];

    // 2. Kalkulasi Total Tagihan (Harga Barang + Ongkir)
    $total_tagihan = $harga_barang + $ongkir;

    // 3. Update database: masukin ongkir, total tagihan, dan ubah statusnya!
    $update = mysqli_query($koneksi, "
        UPDATE transactions 
        SET ongkir = '$ongkir', 
            total_tagihan = '$total_tagihan', 
            status = 'Menunggu Pembayaran' 
        WHERE id_transaksi = '$id_transaksi'
    ");

    if ($update) {
        echo "<script>
            alert('Mantap! Ongkir berhasil diset. Status berubah jadi Menunggu Pembayaran.');
            window.location.href = 'admin_transaksi.php';
        </script>";
    } else {
        echo "<script>
            alert('Waduh error database: " . mysqli_error($koneksi) . "');
            window.location.href = 'admin_transaksi.php';
        </script>";
    }

} else {
    // Kalau ada user iseng mau akses file ini langsung
    header("Location: index.php");
    exit;
}
?>