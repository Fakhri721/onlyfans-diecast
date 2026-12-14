<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['is_logged_in']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$id_produk = mysqli_real_escape_string($koneksi, $_POST['id_produk']);
$harga_beli = (int) $_POST['harga_beli'];
$ongkir = isset($_POST['ongkir']) ? (int) $_POST['ongkir'] : 10000;
$total_tagihan = $harga_beli + $ongkir;

$alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
$kurir = 'JNT';
$pembayaran = 'QRIS (OF Diecast)';
$tanggal = date('Y-m-d H:i:s'); 
$no_invoice = "INV-" . date('Ymd') . "-" . rand(1000, 9999);

// Simpan transaksi langsung dengan status 'Menunggu Pembayaran'
$query = mysqli_query($koneksi, "
    INSERT INTO transactions (no_invoice, id_user, id_produk, tanggal_transaksi, harga_beli, total_tagihan, status, alamat_pengiriman, kurir, metode_pembayaran) 
    VALUES ('$no_invoice', '$id_user', '$id_produk', '$tanggal', '$harga_beli', '$total_tagihan', 'Menunggu Pembayaran', '$alamat', '$kurir', '$pembayaran')
");

if ($query) {
    $id_transaksi_baru = mysqli_insert_id($koneksi);

    // Jika checkout berasal dari tawaran nego yang disetujui, tandai bid sudah dicheckout
    if (isset($_POST['is_nego']) && $_POST['is_nego'] == '1') {
        mysqli_query($koneksi, "
            UPDATE bids 
            SET status = 'Dicheckout' 
            WHERE id_user = '$id_user' AND id_produk = '$id_produk' AND status = 'Disetujui'
        ");
    }

    // Ambil nama produk buat notifikasi WA
    $q_produk = mysqli_query($koneksi, "SELECT nama_produk FROM products WHERE id_produk = '$id_produk'");
    $data_produk = mysqli_fetch_assoc($q_produk);
    $nama_produk = $data_produk['nama_produk'] ?? 'Barang Diecast';

    // Notifikasi WhatsApp ke Admin
    $nomor_wa_admin = '081284684610';
    $token_fonnte = 'm4dZqvRqT1VTbCpaot6N';
    $formatTotal = "Rp " . number_format($total_tagihan, 0, ',', '.');
    $labelJenis = (isset($_POST['is_nego']) && $_POST['is_nego'] == '1') ? " (DEAL NEGO)" : "";
    
    $pesanWA_Checkout = "🚨 *CHECKOUT BARU" . $labelJenis . "* 🚨\n\n";
    $pesanWA_Checkout .= "📦 *Barang:* " . $nama_produk . "\n";
    $pesanWA_Checkout .= "🚚 *Kurir:* J&T Express\n";
    $pesanWA_Checkout .= "💰 *Total Tagihan:* " . $formatTotal . "\n";
    $pesanWA_Checkout .= "🚦 *Status:* Menunggu Pembayaran QRIS";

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
      CURLOPT_SSL_VERIFYPEER => false,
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
        alert('Checkout berhasil! Silakan scan QRIS dan upload bukti pembayaran.');
        window.location.href = 'invoice.php?id=$id_transaksi_baru';
    </script>";
} else {
    echo "<script>
        alert('Waduh gagal nih: " . mysqli_error($koneksi) . "');
        window.history.back();
    </script>";
}
?>