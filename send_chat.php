<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['is_logged_in']) && isset($_POST['message'])) {
    $sender_id = $_SESSION['id_user'];
    $raw_message = trim($_POST['message']);
    $message = mysqli_real_escape_string($koneksi, $raw_message);

    if ($_SESSION['role'] == 'admin') {
        // Jika Admin yang membalas manual, langsung simpan tanpa memicu AI
        $receiver_id = mysqli_real_escape_string($koneksi, $_POST['receiver_id']);
        mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$sender_id', '$receiver_id', '$message')");
    } else {
        // Cari ID admin secara otomatis di database
        $q_admin = mysqli_query($koneksi, "SELECT id_user FROM users WHERE role = 'admin' LIMIT 1");
        $admin_data = mysqli_fetch_assoc($q_admin);
        $receiver_id = $admin_data['id_user'];

        // 1. Simpan pesan dari Member/Buyer terlebih dahulu
        mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$sender_id', '$receiver_id', '$message')");

        // 2. Proses AI Auto-Reply (Intent & Keyword Matching)
        $q = strtolower($raw_message);
        $ai_reply = "";

        if (preg_match('/\b(halo|hai|hi|pagi|siang|sore|malam|permisi|p)\b/', $q)) {
            $ai_reply = "Halo Kolektor! 👋 Selamat datang di <b>Only Fans Diecast</b>. Ada yang bisa AI bantu seputar <i>Smart Bidding</i>, stok diecast, ongkir, atau lacak resi?";
        } elseif (strpos($q, 'bid') !== false || strpos($q, 'lelang') !== false || strpos($q, 'tawar') !== false) {
            $ai_reply = "⚡ <b>Panduan Smart Bidding:</b><br>1. Buka menu <b>Lelang / Bidding</b>.<br>2. Pilih unit diecast incaranmu dan input nominal di atas bid tertinggi saat ini.<br>3. Pemenang otomatis terkunci saat waktu habis dan langsung masuk ke halaman checkout!";
        } elseif (strpos($q, 'stok') !== false || strpos($q, 'ready') !== false || strpos($q, 'katalog') !== false || strpos($q, 'rare') !== false || strpos($q, 'porsche') !== false) {
            $ai_reply = "🏎️ <b>Info Katalog & Stok:</b><br>Semua item yang tampil di halaman <b>Katalog</b> berstatus <i>Real-Time Stock</i> (termasuk koleksi langka & edisi terbatas). Kamu bisa langsung klik beli atau ikuti sesi lelangnya sebelum kehabisan!";
        } elseif (strpos($q, 'ongkir') !== false || strpos($q, 'bayar') !== false || strpos($q, 'qris') !== false || strpos($q, 'ekspedisi') !== false || strpos($q, 'kurir') !== false) {
            $ai_reply = "💳 <b>Info Ongkir & Pembayaran:</b><br>Kamu bebas memilih ekspedisi pengiriman saat checkout. Pembayaran mendukung scan <b>QRIS</b> praktis. Setelah pembayaran terverifikasi, pesanan langsung diteruskan ke tim gudang kami.";
        } elseif (strpos($q, 'resi') !== false || strpos($q, 'lacak') !== false || strpos($q, 'kirim') !== false || strpos($q, 'gudang') !== false || strpos($q, 'packing') !== false) {
            $ai_reply = "📦 <b>Status Packing & Resi:</b><br>Setiap diecast dipacking menggunakan protector & bubble wrap tebal oleh tim gudang. Nomor resi otomatis muncul di menu <b>Riwayat Pesanan</b> setelah paket selesai diproses.";
        } elseif (strpos($q, 'admin') !== false || strpos($q, 'cs') !== false || strpos($q, 'manusia') !== false || strpos($q, 'komplain') !== false) {
            $ai_reply = "👨‍💻 <b>Menghubungkan ke Admin:</b><br>Siap! Pesanmu sudah masuk ke prioritas antrean <i>Admin Command Center</i>. Mohon tunggu sebentar, Admin kami akan segera membalas langsung di ruang chat ini.";
        } else {
            $ai_reply = "Terima kasih telah menghubungi <b>Only Fans Diecast</b>! Pertanyaanmu sudah dicatat oleh sistem AI dan diteruskan ke Admin kami untuk pengecekan lebih lanjut. Kamu juga bisa menanyakan kata kunci seperti: <i>lelang, stok, ongkir,</i> atau <i>resi</i>.";
        }

        // 3. Simpan balasan otomatis AI ke database (pengirim = admin, penerima = member)
        $formatted_ai = mysqli_real_escape_string($koneksi, "<b>🤖 AI Assistant:</b><br>" . $ai_reply);
        mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$receiver_id', '$sender_id', '$formatted_ai')");
    }
}
?>