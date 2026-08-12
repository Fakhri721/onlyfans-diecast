<?php
session_start();
require 'koneksi.php';

// Pastikan yang akses udah login dan bawa ID Transaksi
if (!isset($_SESSION['is_logged_in']) || !isset($_GET['id_trx'])) {
    header("Location: riwayat.php");
    exit;
}

$id_trx = mysqli_real_escape_string($koneksi, $_GET['id_trx']);
$id_user = $_SESSION['id_user']; // Keamanan ekstra biar user cuma bisa nyelesaiin pesanannya sendiri

// Eksekusi update status ke 'Selesai'
$query = "UPDATE transactions SET status = 'Selesai' WHERE id_transaksi = '$id_trx' AND id_user = '$id_user'";

if (mysqli_query($koneksi, $query)) {
    echo "<script>alert('Mantap! Pesanan udah selesai. Terima kasih udah belanja di Onlyfans Diecast cuy!'); window.location.href='riwayat.php';</script>";
} else {
    echo "<script>alert('Waduh, gagal update status nih!'); window.history.back();</script>";
}
?>