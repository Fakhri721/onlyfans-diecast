<?php
session_start();
require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['is_logged_in'])) {
    $id_user = $_SESSION['id_user'];
    $id_produk = mysqli_real_escape_string($koneksi, $_POST['id_produk']);
    $nilai_bid = mysqli_real_escape_string($koneksi, $_POST['nilai_bid']);
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    
    // 1. Simpan ke tabel structured bids
    $query_bid = "INSERT INTO bids (id_user, id_produk, nilai_bid, status) VALUES ('$id_user', '$id_produk', '$nilai_bid', 'Menunggu')";
    mysqli_query($koneksi, $query_bid);

    // 2. Kirim pesan otomatis ke live chat WEB admin
    $formatRupiah = "Rp " . number_format($nilai_bid, 0, ',', '.');
    $pesanChatWeb = "Halo min, gue mau nawar **" . $nama_produk . "** di harga **" . $formatRupiah . "** nih, bisa lepas gak? (Sistem Nego Masuk)";
    
    $q_admin = mysqli_query($koneksi, "SELECT id_user FROM users WHERE role = 'admin' LIMIT 1");
    $admin_id = mysqli_fetch_assoc($q_admin)['id_user'];

    $query_chat = "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$id_user', '$admin_id', '$pesanChatWeb')";
    mysqli_query($koneksi, $query_chat);

    // ==========================================
    // 3. KIRIM NOTIFIKASI KE WHATSAPP ADMIN
    // ==========================================
    
    $nomor_wa_admin = '081284684610'; // GANTI DENGAN NOMOR WA LU (Awalan 08 atau 62)
    $token_fonnte = 'm4dZqvRqT1VTbCpaot6N'; // PASTE TOKEN DARI WEB FONNTE
    
    // Bikin format pesan yang rapi buat di WA
    $pesanWA = "🚨 *NOTIFIKASI NEGO BARU* 🚨\n\n";
    $pesanWA .= "Ada tawaran nego masuk dari web *Onlyfans Diecast*!\n\n";
    $pesanWA .= "📦 *Barang:* " . $nama_produk . "\n";
    $pesanWA .= "💰 *Tawaran:* " . $formatRupiah . "\n\n";
    $pesanWA .= "Buruan cek Dashboard Admin buat ACC atau Tolak tawarannya cuy!";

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
      CURLOPT_POSTFIELDS => array(
        'target' => $nomor_wa_admin,
        'message' => $pesanWA
      ),
      CURLOPT_HTTPHEADER => array(
        'Authorization: ' . $token_fonnte
      ),
    ));

    // Eksekusi pengiriman WA secara gaib di background
    $response = curl_exec($curl);
    curl_close($curl);

    // Kasih sinyal sukses ke Javascript di layar user
    echo "success";
}
?>