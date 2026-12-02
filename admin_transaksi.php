<?php
session_start();
require 'koneksi.php';

// Proteksi akses khusus admin
if (!isset($_SESSION['is_logged_in']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Eits, lu bukan admin! Balik sana.'); window.location.href='index.php';</script>";
    exit;
}

// ==========================================
// 1. REKAP STATISTIK ATAS & NOTIFIKASI
// ==========================================
// Query Pendapatan
$query_pendapatan = mysqli_query($koneksi, "SELECT SUM(total_tagihan - IFNULL(ongkir, 0)) as total FROM transactions WHERE status = 'Selesai'");
$pendapatan = mysqli_fetch_assoc($query_pendapatan)['total'] ?? 0;

$bulan_ini = date('Y-m');
$query_bulan_ini = mysqli_query($koneksi, "SELECT SUM(total_tagihan - IFNULL(ongkir, 0)) as total FROM transactions WHERE status = 'Selesai' AND DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_ini'");
$pendapatan_bulan_ini = mysqli_fetch_assoc($query_bulan_ini)['total'] ?? 0;

$query_masuk = mysqli_query($koneksi, "SELECT COUNT(*) as jumlah FROM transactions WHERE status = 'Menunggu Konfirmasi'");
$pesanan_masuk = mysqli_fetch_assoc($query_masuk)['jumlah'] ?? 0;

// Hitung Notifikasi Admin (Tugas yang perlu diproses)
$q_notif_ongkir = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM transactions WHERE status = 'Menunggu Konfirmasi'");
$notif_ongkir = mysqli_fetch_assoc($q_notif_ongkir)['jml'] ?? 0;

$q_notif_bayar = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM transactions WHERE status = 'Menunggu Verifikasi'");
$notif_bayar = mysqli_fetch_assoc($q_notif_bayar)['jml'] ?? 0;

$q_notif_nego = mysqli_query($koneksi, "SELECT COUNT(*) as jml FROM bids WHERE status = 'Menunggu'");
$notif_nego = mysqli_fetch_assoc($q_notif_nego)['jml'] ?? 0;

// Total semua notifikasi
$total_notif = $notif_ongkir + $notif_bayar + $notif_nego;


// ==========================================
// 2. LOGIKA AKSI ADMIN
// ==========================================
// Logika ACC Pembayaran Logistik
if (isset($_GET['action']) && $_GET['action'] == 'acc' && isset($_GET['id_trx'])) {
    $id_trx = mysqli_real_escape_string($koneksi, $_GET['id_trx']);
    mysqli_query($koneksi, "UPDATE transactions SET status = 'Diproses Gudang' WHERE id_transaksi = '$id_trx'");
    echo "<script>alert('Pesanan diteruskan ke Gudang.'); window.location.href='admin_transaksi.php';</script>";
}

// Logika ACC / Tolak Penawaran Harga (Bid) + NOTIFIKASI WA USER
if (isset($_GET['bid_action']) && isset($_GET['id_bid'])) {
    $id_bid = mysqli_real_escape_string($koneksi, $_GET['id_bid']);
    $status_bid = ($_GET['bid_action'] == 'setuju') ? 'Disetujui' : 'Ditolak';
    
    // Update status di tabel bids
    mysqli_query($koneksi, "UPDATE bids SET status = '$status_bid' WHERE id_bid = '$id_bid'");
    
    // Ambil detail rincian pengajuan nego beserta data email/nama/no_wa pembeli
    $q_bid_info = mysqli_query($koneksi, "
        SELECT b.*, p.nama_produk, u.nama_lengkap, u.no_wa 
        FROM bids b 
        JOIN products p ON b.id_produk = p.id_produk 
        JOIN users u ON b.id_user = u.id_user
        WHERE b.id_bid = '$id_bid'
    ");
    $bid_info = mysqli_fetch_assoc($q_bid_info);
    
    $user_target = $bid_info['id_user'];
    $admin_id = $_SESSION['id_user'];
    $nama_produk = $bid_info['nama_produk'];
    $nama_pembeli = $bid_info['nama_lengkap'];
    $nomor_wa_pembeli = $bid_info['no_wa'];
    $nilai_bid_format = "Rp " . number_format($bid_info['nilai_bid'], 0, ',', '.');
    
    // 1. Kirim feedback otomatis berupa chat dari admin ke room chat member tersebut (Internal Web)
    $pesan_balasan = "Halo, penawaran harga lu buat **" . $nama_produk . "** senilai **" . $nilai_bid_format . "** resmi **" . strtoupper($status_bid) . "** oleh admin! Cek menu Tawaran Nego ya.";
    mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$admin_id', '$user_target', '$pesan_balasan')");
    
    // 2. Kirim Notifikasi WhatsApp Otomatis ke Nomor HP Pembeli jika tawaran DISETUJUI
    if ($status_bid == 'Disetujui' && !empty($nomor_wa_pembeli)) {
        $token_fonnte = 'm4dZqvRqT1VTbCpaot6N'; // Token Fonnte lu
        
        $pesanWA_User = "🎉 *PENGAJUAN NEGO DISETUJUI!* 🎉\n\n";
        $pesanWA_User .= "Halo kak *" . $nama_pembeli . "*,\n";
        $pesanWA_User .= "Tawaran nego lu di *Onlyfans Diecast* barusan aja di-ACC sama Admin lho!\n\n";
        $pesanWA_User .= "📦 *Barang:* " . $nama_produk . "\n";
        $pesanWA_User .= "💰 *Harga Deal:* " . $nilai_bid_format . "\n\n";
        $pesanWA_User .= "Buruan login ke website dan lanjutin proses Checkout / Pembayaran sebelum keduluan dibeli orang lain ya cuy! 🚀";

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
          CURLOPT_SSL_VERIFYPEER => false, // Bypass keamanan SSL Certificate di localhost XAMPP
          CURLOPT_POSTFIELDS => array(
            'target' => $nomor_wa_pembeli,
            'message' => $pesanWA_User
          ),
          CURLOPT_HTTPHEADER => array(
            'Authorization: ' . $token_fonnte
          ),
        ));

        curl_exec($curl);
        curl_close($curl);
    }
    
    echo "<script>alert('Status penawaran berhasil diperbarui!'); window.location.href='admin_transaksi.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center - Light Mode</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f1f5f9; color: #212529; font-family: 'Segoe UI', sans-serif; }
        .admin-header { background: #ffffff; padding: 25px 30px; border-radius: 20px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .card-stat { background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); height: 100%; }
        .table-light-custom { background-color: #ffffff; border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; }
        .table-light-custom th { background-color: #f8fafc; color: #475569; padding: 15px; border: none; font-weight: 600; }
        .table-light-custom td { padding: 15px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #334155; }
        .badge { font-weight: 600; }
    </style>
</head>
<body class="p-4">

    <div class="container-fluid">
        <div class="admin-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-user-shield me-2 text-primary"></i> Admin Command Center</h3>
                <small class="text-muted">Sistem Manajemen Transaksi, Nego & Laporan Eksklusif Barang Keluar</small>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-light rounded-circle position-relative p-2 border shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 45px; height: 45px;">
                        <i class="fa-solid fa-bell text-secondary fs-5 mt-1"></i>
                        <?php if($total_notif > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light">
                            <?= $total_notif; ?>
                        </span>
                        <?php endif; ?>
                    </button>
                    
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-3" style="width: 320px; border-radius: 15px;">
                        <li><h6 class="dropdown-header fw-bold text-dark fs-6 border-bottom pb-2">Notifikasi Tugas</h6></li>
                        
                        <?php if($total_notif == 0): ?>
                            <li><span class="dropdown-item text-muted py-3 text-center">Belum ada aktivitas baru. Santai dulu cuy ☕</span></li>
                        <?php else: ?>
                            
                            <?php if($notif_ongkir > 0): ?>
                            <li><a class="dropdown-item py-3 border-bottom d-flex align-items-start" href="#">
                                <div class="bg-warning text-dark rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fa-solid fa-truck"></i></div>
                                <div>
                                    <span class="d-block fw-bold text-dark">Perlu Input Ongkir</span>
                                    <small class="text-muted">Ada <?= $notif_ongkir; ?> pesanan menunggu biaya ongkir lu.</small>
                                </div>
                            </a></li>
                            <?php endif; ?>

                            <?php if($notif_bayar > 0): ?>
                            <li><a class="dropdown-item py-3 border-bottom d-flex align-items-start" href="#">
                                <div class="bg-info text-dark rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                                <div>
                                    <span class="d-block fw-bold text-dark">Verifikasi Pembayaran</span>
                                    <small class="text-muted">Ada <?= $notif_bayar; ?> bukti transfer perlu di-ACC.</small>
                                </div>
                            </a></li>
                            <?php endif; ?>

                            <?php if($notif_nego > 0): ?>
                            <li><a class="dropdown-item py-3 d-flex align-items-start" href="#">
                                <div class="bg-success text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fa-solid fa-handshake"></i></div>
                                <div>
                                    <span class="d-block fw-bold text-dark">Tawaran Nego Baru</span>
                                    <small class="text-muted">Ada <?= $notif_nego; ?> ajuan harga perlu ditinjau.</small>
                                </div>
                            </a></li>
                            <?php endif; ?>

                        <?php endif; ?>
                    </ul>
                </div>

                <a href="admin_chat.php" class="btn btn-outline-primary rounded-pill fw-bold px-4"><i class="fa-solid fa-comments me-2"></i> Buka Pesan</a>
                <a href="admin_spk.php" class="btn btn-primary rounded-pill fw-bold">
                <i class="fa-solid fa-ranking-star me-2"></i> SPK Prioritas Lelang
                </a>
                <a href="index.php" class="btn btn-dark rounded-pill fw-bold px-4"><i class="fa-solid fa-arrow-left me-2"></i> Kembali</a>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card-stat border-start border-4 border-warning">
                    <h6 class="text-muted fw-bold mb-3">Pesanan Perlu Ongkir</h6>
                    <h1 class="fw-bold text-dark mb-0"><?= $pesanan_masuk; ?> <small class="fs-6 text-muted">Order</small></h1>
                </div>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card-stat border-start border-4 border-success">
                    <h6 class="text-muted fw-bold mb-3">Pendapatan Bulan Ini</h6>
                    <h1 class="fw-bold text-success mb-0"><small class="fs-5 text-muted">Rp</small> <?= number_format($pendapatan_bulan_ini, 0, ',', '.'); ?></h1>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card-stat border-start border-4 border-primary">
                    <h6 class="text-muted fw-bold mb-3">Total Pendapatan Bersih (All Time)</h6>
                    <h1 class="fw-bold text-dark mb-0"><small class="fs-5 text-muted">Rp</small> <?= number_format($pendapatan, 0, ',', '.'); ?></h1>
                </div>
            </div>
        </div>

        <h4 class="fw-bold mb-4 ps-1 text-dark">Antrean Pesanan Masuk (Operasional Logistik)</h4>
        <div class="table-responsive table-light-custom shadow-sm mb-5">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>User Pembeli</th>
                        <th>Barang & Kurir</th>
                        <th>Alamat Kirim</th>
                        <th>Status</th>
                        <th>Aksi / Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $query_pesanan = mysqli_query($koneksi, "
                        SELECT t.*, u.nama_lengkap, p.nama_produk 
                        FROM transactions t 
                        JOIN users u ON t.id_user = u.id_user 
                        JOIN products p ON t.id_produk = p.id_produk
                        WHERE t.status != 'Selesai'
                        ORDER BY t.id_transaksi DESC
                    ");

                    if(mysqli_num_rows($query_pesanan) > 0) {
                        while($row = mysqli_fetch_assoc($query_pesanan)) : 
                    ?>
                    <tr>
                        <td class="fw-bold"><?= $row['nama_lengkap']; ?></td>
                        <td>
                            <span class="d-block text-dark fw-bold"><?= $row['nama_produk']; ?></span>
                            <small class="text-muted">Kurir: <strong><?= $row['kurir'] ?? '-'; ?></strong></small>
                        </td>
                        <td><small class="text-muted" style="max-width: 250px; display: block;"><?= $row['alamat_pengiriman']; ?></small></td>
                        
                        <td>
                            <?php if($row['status'] == 'Menunggu Konfirmasi'): ?>
                                <span class="badge bg-warning text-dark px-3 py-2">Perlu Ongkir</span>
                            <?php elseif($row['status'] == 'Menunggu Pembayaran'): ?>
                                <span class="badge bg-primary px-3 py-2 text-white">Nunggu Bayar</span>
                            <?php elseif($row['status'] == 'Menunggu Verifikasi'): ?>
                                <span class="badge bg-info text-dark px-3 py-2">Verifikasi Bukti</span>
                            <?php elseif($row['status'] == 'Diproses Gudang'): ?>
                                <span class="badge bg-secondary px-3 py-2 text-white">Diproses Gudang</span>
                            <?php else: ?>
                                <span class="badge bg-primary px-3 py-2 text-white"><?= $row['status']; ?></span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if($row['status'] == 'Menunggu Konfirmasi') : ?>
                                <form action="update_ongkir.php" method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="id_transaksi" value="<?= $row['id_transaksi']; ?>">
                                    <input type="number" name="ongkir" class="form-control form-control-sm border-secondary" placeholder="Rp Ongkir" required style="width: 110px;">
                                    <button type="submit" class="btn btn-sm btn-primary fw-bold">Set</button>
                                </form>
                            <?php elseif($row['status'] == 'Menunggu Verifikasi') : ?>
                                <div class="d-flex flex-column gap-2">
                                    <a href="img/<?= $row['bukti_pembayaran']; ?>" target="_blank" class="btn btn-sm btn-outline-dark fw-bold"><i class="fa-solid fa-image me-1"></i> Lihat Bukti</a>
                                    <a href="admin_transaksi.php?action=acc&id_trx=<?= $row['id_transaksi']; ?>" class="btn btn-sm btn-success fw-bold"><i class="fa-solid fa-check me-1"></i> ACC</a>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small">
                                    Total Harga: <span class="text-dark fw-bold">Rp <?= number_format($row['total_tagihan'], 0, ',', '.'); ?></span>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    } else {
                        echo "<tr><td colspan='5' class='text-center text-muted py-4'>Tidak ada pesanan aktif yang diproses.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <h4 class="fw-bold mb-4 ps-1 text-dark">Daftar Tawaran Nego Masuk</h4>
        <div class="table-responsive table-light-custom shadow-sm mb-5">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>User Pembeli</th>
                        <th>Barang Hot Wheels</th>
                        <th>Harga Pasar</th>
                        <th>Harga Tawaran</th>
                        <th>Status</th>
                        <th>Aksi Konfirmasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query_admin_bid = mysqli_query($koneksi, "
                        SELECT b.*, u.nama_lengkap, p.nama_produk, p.harga_lowest_ask 
                        FROM bids b
                        JOIN users u ON b.id_user = u.id_user
                        JOIN products p ON b.id_produk = p.id_produk
                        ORDER BY b.created_at DESC
                    ");
                    if(mysqli_num_rows($query_admin_bid) > 0) {
                        while($rb = mysqli_fetch_assoc($query_admin_bid)) :
                    ?>
                    <tr>
                        <td class="fw-bold"><?= $rb['nama_lengkap']; ?></td>
                        <td><?= $rb['nama_produk']; ?></td>
                        <td>Rp <?= number_format($rb['harga_lowest_ask'], 0, ',', '.'); ?></td>
                        <td class="text-primary fw-bold">Rp <?= number_format($rb['nilai_bid'], 0, ',', '.'); ?></td>
                        <td>
                            <?php if($rb['status'] == 'Menunggu') : ?>
                                <span class="badge bg-warning text-dark px-3 py-2">Menunggu</span>
                            <?php elseif($rb['status'] == 'Disetujui') : ?>
                                <span class="badge bg-success px-3 py-2">Disetujui</span>
                            <?php else : ?>
                                <span class="badge bg-danger px-3 py-2">Ditolak</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($rb['status'] == 'Menunggu') : ?>
                                <a href="admin_transaksi.php?bid_action=setuju&id_bid=<?= $rb['id_bid']; ?>" class="btn btn-sm btn-success fw-bold me-1"><i class="fa-solid fa-check"></i> Setujui</a>
                                <a href="admin_transaksi.php?bid_action=tolak&id_bid=<?= $rb['id_bid']; ?>" class="btn btn-sm btn-danger fw-bold"><i class="fa-solid fa-xmark"></i> Tolak</a>
                            <?php else : ?>
                                <span class="text-muted small">Selesai Ditinjau</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    } else {
                        echo "<tr><td colspan='6' class='text-center text-muted py-4'>Belum ada ajuan penawaran harga masuk.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 ps-1">
            <h4 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i> Laporan Detail Barang Keluar Bulanan</h4>
            <a href="cetak_laporan.php" target="_blank" class="btn btn-danger fw-bold rounded-pill px-4 shadow-sm">
                <i class="fa-solid fa-file-pdf me-2"></i> Export ke PDF
            </a>
        </div>
        <div class="table-responsive table-light-custom shadow-sm mb-5">
            <table class="table table-hover mb-0">
                <thead>
                    <tr class="table-dark">
                        <th class="text-start" style="width: 15%;">Tanggal Keluar</th>
                        <th class="text-start" style="width: 45%;">Nama Koleksi Barang</th>
                        <th class="text-start" style="width: 20%;">Nama Pembeli</th>
                        <th class="text-end" style="width: 20%;">Harga Bersih (Tanpa Ongkir)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Ambil detail rincian barang transaksi yang sudah 'Selesai' (tarik ongkir juga)
                    $query_rekap_detail = mysqli_query($koneksi, "
                        SELECT 
                            t.tanggal_transaksi,
                            t.total_tagihan,
                            IFNULL(t.ongkir, 0) as ongkir,
                            u.nama_lengkap,
                            p.nama_produk,
                            DATE_FORMAT(t.tanggal_transaksi, '%Y-%m') as periode,
                            MONTHNAME(t.tanggal_transaksi) as nama_bulan,
                            YEAR(t.tanggal_transaksi) as tahun
                    FROM transactions t 
                    JOIN users u ON t.id_user = u.id_user 
                    JOIN products p ON t.id_produk = p.id_produk
                    WHERE t.status = 'Selesai' 
                    ORDER BY t.tanggal_transaksi DESC
                    ");

                    $current_month = "";
                    $bulan_indo = [
                        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
                        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli',
                        'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober',
                        'November' => 'November', 'December' => 'Desember'
                    ];

                    if(mysqli_num_rows($query_rekap_detail) > 0) {
                        while($rekap = mysqli_fetch_assoc($query_rekap_detail)) :
                            $periode_row = $rekap['nama_bulan'] . ' ' . $rekap['tahun'];
                            $nama_bulan_id = $bulan_indo[$rekap['nama_bulan']];
                            
                            // Logika mendeteksi pergantian bulan untuk membuat Header Pemisah Bulanan
                            if ($current_month != $periode_row) {
                                $current_month = $periode_row;
                                
                                // Ambil total penghasilan spesifik bulan ini secara dinamis (SUDAH DIKURANGI ONGKIR)
                                $periode_kunci = $rekap['periode'];
                                $q_total_bulan = mysqli_query($koneksi, "SELECT SUM(total_tagihan - IFNULL(ongkir, 0)) as total FROM transactions WHERE status = 'Selesai' AND DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$periode_kunci'");
                                $total_bulan = mysqli_fetch_assoc($q_total_bulan)['total'] ?? 0;
                                
                                echo "<tr class='table-secondary fw-bold text-dark'>
                                        <td colspan='3' class='text-start py-3 fs-5'><i class='fa-solid fa-calendar-check text-primary me-2'></i> KELOMPOK BULAN: " . strtoupper($nama_bulan_id) . " " . $rekap['tahun'] . "</td>
                                        <td class='text-end text-success py-3 fs-5'>Sub-Total: Rp " . number_format($total_bulan, 0, ',', '.') . "</td>
                                      </tr>";
                            }
                            
                            // Hitung harga murni barang per baris
                            $harga_murni_barang = $rekap['total_tagihan'] - $rekap['ongkir'];
                    ?>
                    <tr>
                        <td class="text-start text-muted small"><i class="fa-solid fa-clock me-1"></i> <?= date('d M Y', strtotime($rekap['tanggal_transaksi'])); ?></td>
                        <td class="text-start fw-bold text-dark"><?= $rekap['nama_produk']; ?></td>
                        <td class="text-start"><span class="badge bg-light text-dark border px-2 py-2"><i class="fa-solid fa-user text-muted me-1"></i> <?= $rekap['nama_lengkap']; ?></span></td>
                        <td class="text-end fw-bold text-success">Rp <?= number_format($harga_murni_barang, 0, ',', '.'); ?></td>
                    </tr>
                    <?php 
                        endwhile; 
                    } else {
                        echo "<tr><td colspan='4' class='text-center text-muted py-5'>Belum ada riwayat transaksi barang keluar yang berhasil diselesaikan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>