<?php
session_start();
require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['is_logged_in'])) {
    
    $id_transaksi = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    
    // Konfigurasi File Upload
    $nama_file   = $_FILES['bukti_tf']['name'];
    $ukuran_file = $_FILES['bukti_tf']['size'];
    $tmp_file    = $_FILES['bukti_tf']['tmp_name'];
    
    // Potong ekstensi file asli (.png / .jpg)
    $ekstensi = pathinfo($nama_file, PATHINFO_EXTENSION);
    
    // Ganti nama file biar acak dan gak duplikat di folder img
    $nama_file_baru = "BUKTI-" . time() . "-" . rand(100, 999) . "." . $ekstensi;
    
    // Folder tujuan pemindahan foto
    $target_folder = "img/" . $nama_file_baru;

    if (move_uploaded_file($tmp_file, $target_folder)) {
        // Jika sukses upload, update status transaksi di database
        $update = mysqli_query($koneksi, "
            UPDATE transactions 
            SET bukti_pembayaran = '$nama_file_baru', 
                status = 'Menunggu Verifikasi' 
            WHERE id_transaksi = '$id_transaksi'
        ");
    
        if ($update) {
            // ==========================================
            // 1. CARI TOTAL TAGIHAN DARI DATABASE DULU
            // ==========================================
            $q_tagihan = mysqli_query($koneksi, "SELECT total_tagihan FROM transactions WHERE id_transaksi = '$id_transaksi'");
            $data_tagihan = mysqli_fetch_assoc($q_tagihan);
            $total_tagihan = $data_tagihan['total_tagihan'] ?? 0;

            // ==========================================
            // 2. NOTIFIKASI KE WHATSAPP ADMIN (BUKTI BAYAR)
            // ==========================================
            $nomor_wa_admin = '081284684610'; // Nomor lu
            $token_fonnte = 'm4dZqvRqT1VTbCpaot6N'; // Typo huruf 'N' di akhir udah gue benerin
            
            // Format nominal ke Rupiah 
            $formatTagihan = "Rp " . number_format($total_tagihan, 0, ',', '.');

            $pesanWA_Bayar = "💸 *PEMBAYARAN DITERIMA* 💸\n\n";
            $pesanWA_Bayar .= "User barusan upload bukti transfer nih!\n\n";
            $pesanWA_Bayar .= "💰 *Nominal:* " . $formatTagihan . "\n";
            $pesanWA_Bayar .= "🚦 *Status:* Menunggu Verifikasi\n\n";
            $pesanWA_Bayar .= "Langsung meluncur ke Dashboard Admin buat ngecek bukti fotonya dan klik ACC pesanan!";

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
                'message' => $pesanWA_Bayar
              ),
              CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $token_fonnte
              ),
            ));

            curl_exec($curl);
            curl_close($curl);

            echo "<script>alert('Bukti transfer berhasil dikirim! Status pesanan kini Menunggu Verifikasi Admin.'); window.location.href='invoice.php?id=$id_transaksi';</script>";
        } else {
            echo "<script>alert('Gagal update data di database.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Waduh, gagal mengunggah gambar bukti transfer.'); window.history.back();</script>";
    }

} else {
    header("Location: index.php");
    exit;
}
?>