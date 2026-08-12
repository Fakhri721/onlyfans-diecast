<?php
session_start();
require 'koneksi.php';

// Pastikan yang akses beneran user login
if (!isset($_SESSION['is_logged_in']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$id_produk = mysqli_real_escape_string($koneksi, $_POST['id_produk']);
$harga_beli = mysqli_real_escape_string($koneksi, $_POST['harga_beli']);
$alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);

// Tangkap pilihan kurir, default JNT kalau error
$kurir = isset($_POST['kurir']) ? mysqli_real_escape_string($koneksi, $_POST['kurir']) : 'JNT';

// Pembayaran otomatis QRIS
$pembayaran = 'QRIS (Gischa Nurlaila)';
$tanggal = date('Y-m-d H:i:s'); 

// Bikin Nomor Invoice Otomatis
$no_invoice = "INV-" . date('Ymd') . "-" . rand(1000, 9999);

// Simpan ke database
$query = mysqli_query($koneksi, "
    INSERT INTO transactions (no_invoice, id_user, id_produk, tanggal_transaksi, harga_beli, status, alamat_pengiriman, kurir, metode_pembayaran) 
    VALUES ('$no_invoice', '$id_user', '$id_produk', '$tanggal', '$harga_beli', 'Menunggu Konfirmasi', '$alamat', '$kurir', '$pembayaran')
");

if ($query) {
    // ==========================================
    // 1. CARI NAMA PRODUK DULU KE DATABASE
    // ==========================================
    $q_produk = mysqli_query($koneksi, "SELECT nama_produk FROM products WHERE id_produk = '$id_produk'");
    $data_produk = mysqli_fetch_assoc($q_produk);
    $nama_produk = $data_produk['nama_produk'] ?? 'Barang Diecast'; // Fallback kalau kosong

    // ==========================================
    // 2. NOTIFIKASI KE WHATSAPP ADMIN (CHECKOUT)
    // ==========================================
    $nomor_wa_admin = '081284684610'; // Nomor lu
    $token_fonnte = 'm4dZqvRqT1VTbCpaot6N'; 
    
    $pesanWA_Checkout = "🚨 *PESANAN BARU MASUK* 🚨\n\n";
    $pesanWA_Checkout .= "Ada orderan baru nih masuk ke Onlyfans Diecast!\n\n";
    $pesanWA_Checkout .= "📦 *Barang:* " . $nama_produk . "\n";
    $pesanWA_Checkout .= "🚦 *Status:* Menunggu Input Ongkir\n\n";
    $pesanWA_Checkout .= "Buruan cek Dashboard Admin buat nge-set nominal ongkirnya biar pembeli bisa bayar cuy!";

    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL => 'https://api.fonnte.com/send',
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 0,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_SSL_VERIFYPEER => false, // Biar lancar di localhost XAMPP
      CURLOPT_POSTFIELDS => array(
        'target' => $nomor_wa_admin,
        'message' => $pesanWA_Checkout
      ),
      CURLOPT_HTTPHEADER => array(
        'Authorization: ' . $token_fonnte
      ),
    ));

    curl_exec($curl);
    curl_close($curl);

    echo "<script>
        alert('Mantap! Pesanan lu masuk antrean. Tunggu Admin ngitung ongkirnya ya!');
        window.location.href = 'riwayat.php';
    </script>";
} else {
    echo "<script>
        alert('Waduh gagal nih: " . mysqli_error($koneksi) . "');
        window.history.back();
    </script>";
}
?>