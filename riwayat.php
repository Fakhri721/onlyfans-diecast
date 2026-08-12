<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['is_logged_in'])) {
    echo "<script>alert('Login dulu bos!'); window.location.href='login.php';</script>";
    exit;
}

$id_user = $_SESSION['id_user'];

// Tarik semua riwayat belanja user yang lagi login
$query_riwayat = mysqli_query($koneksi, "
    SELECT t.*, p.nama_produk, p.gambar 
    FROM transactions t 
    JOIN products p ON t.id_produk = p.id_produk 
    WHERE t.id_user = '$id_user' 
    ORDER BY t.tanggal_transaksi DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Belanja Gue - Only Fans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; color: #212529; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; overflow-x: hidden; }
        .neon-text { background: linear-gradient(90deg, #a855f7, #06b6d4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: bold; }
        
        /* ===== SIDEBAR ===== */
        .sidebar { height: 100vh; width: 250px; position: fixed; top: 0; left: 0; background-color: #ffffff; border-right: 1px solid #e5e5e5; padding-top: 20px; z-index: 1000; }
        .sidebar-link { display: flex; align-items: center; padding: 12px 24px; color: #6c757d; text-decoration: none; font-weight: 600; transition: 0.2s; }
        .sidebar-link i { width: 25px; font-size: 1.1rem; }
        .sidebar-link:hover { color: #212529; background-color: #f0f0f0; }
        .sidebar-link.active { color: #a855f7; background-color: rgba(168, 85, 247, 0.1); border-right: 3px solid #a855f7; }
        .sidebar::-webkit-scrollbar { display: none; }
        
        /* ===== KONTEN UTAMA ===== */
        .main-content { margin-left: 250px; }
        .top-header { padding: 15px 30px; background: #fff; border-bottom: 1px solid #e5e5e5; }
        
        /* ===== CARD RIWAYAT ===== */
        .card-riwayat { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .card-riwayat:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); border-color: #06b6d4; }
        .img-produk { width: 100px; height: 100px; object-fit: contain; background-color: #f8f9fa; border-radius: 10px; border: 1px solid #eee; padding: 10px; }
    </style>
</head>
<body>

    <div class="sidebar overflow-y-auto" style="padding-bottom: 80px;">
        <div class="text-center mb-5 px-3">
            <h5 class="neon-text mb-0">ONLYFANS</h5>
            <h6 class="fw-bold text-dark">DIECAST</h6>
        </div>
        
        <div class="px-4 mb-2 text-muted small fw-bold">MENU UTAMA</div>
        <a href="index.php" class="sidebar-link"><i class="fa-solid fa-store"></i> Market</a>
        <a href="portofolio.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Portofolio</a>
        
        <hr class="mx-3 my-4 text-muted">

        <div class="px-4 mb-2 text-muted small fw-bold">AKTIVITAS GUE</div>
        <a href="watchlist.php" class="sidebar-link"><i class="fa-solid fa-heart"></i> Watchlist</a>
        <!-- Ini menu Tawaran Nego yang tadi ilang -->
        <a href="tawaran_nego.php" class="sidebar-link"><i class="fa-solid fa-handshake"></i> Tawaran Nego</a>
        <a href="riwayat.php" class="sidebar-link active"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Belanja</a>
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
            <hr class="mx-3 my-2 text-muted">
            <div class="px-4 mb-2 mt-3 text-info small fw-bold">ADMIN AREA</div>
            <a href="admin_transaksi.php" class="sidebar-link text-info">
                <i class="fa-solid fa-user-shield"></i> Dashboard Admin
            </a>
        <?php endif; ?>
        
        <div class="position-fixed bottom-0 p-3 border-top bg-light" style="width: 249px; z-index: 1001;">
            <div class="d-flex align-items-center">
                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px; font-weight: bold;">
                    <?= substr($_SESSION['nama_lengkap'], 0, 1); ?>
                </div>
                <div>
                    <div class="fw-bold text-dark" style="font-size: 0.85rem;"><?= $_SESSION['nama_lengkap']; ?></div>
                    <div class="text-muted text-capitalize" style="font-size: 0.75rem;"><?= $_SESSION['role']; ?></div>
                </div>
                <a href="logout.php" class="btn btn-sm text-danger ms-auto border-0" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="top-header d-flex justify-content-between align-items-center">
            <h4 class="fw-bold mb-0">Riwayat Belanja Gue</h4>
        </div>

        <div class="p-4" style="max-width: 900px;">

            <?php if(mysqli_num_rows($query_riwayat) > 0) : ?>
                <?php while($row = mysqli_fetch_assoc($query_riwayat)) : ?>
                    <div class="card card-riwayat mb-4 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <small class="text-muted fw-bold"><i class="fa-solid fa-receipt me-1"></i> <?= $row['no_invoice']; ?> &nbsp;•&nbsp; <?= $row['tanggal_transaksi']; ?></small>
                            
                            <?php if($row['status'] == 'Menunggu Konfirmasi'): ?>
                                <span class="badge bg-warning text-dark px-3 py-2">Menunggu Ongkir Admin</span>
                            <?php elseif($row['status'] == 'Menunggu Pembayaran'): ?>
                                <span class="badge bg-danger px-3 py-2">Belum Dibayar</span>
                            <?php elseif($row['status'] == 'Menunggu Verifikasi'): ?>
                                <span class="badge bg-info text-dark px-3 py-2">Menunggu Validasi Admin</span>
                            <?php elseif($row['status'] == 'Diproses Gudang'): ?>
                                <span class="badge bg-secondary px-3 py-2">Sedang Packing di Gudang</span>
                            <?php elseif($row['status'] == 'Dikirim'): ?>
                                <span class="badge bg-primary px-3 py-2"><i class="fa-solid fa-truck me-1"></i> Paket Dikirim</span>
                            <?php else: ?>
                                <span class="badge bg-success px-3 py-2"><i class="fa-solid fa-check-double me-1"></i> Selesai</span>
                            <?php endif; ?>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <img src="img/<?= $row['gambar']; ?>" alt="Produk" class="img-produk shadow-sm">
                            </div>
                            <div class="col-md-6">
                                <h5 class="fw-bold mb-1"><?= $row['nama_produk']; ?></h5>
                                <p class="text-muted small mb-1">Kurir: <strong><?= $row['kurir'] ?? '-'; ?></strong></p>
                                
                                <?php if(!empty($row['no_resi'])) : ?>
                                    <p class="text-dark small mb-2">
                                        No. Resi: <span class="badge bg-dark font-monospace fs-6"><?= $row['no_resi']; ?></span>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if($row['status'] != 'Menunggu Konfirmasi') : ?>
                                    <p class="text-success fw-bold mb-0 fs-5">Total: Rp <?= number_format($row['total_tagihan'], 0, ',', '.'); ?></p>
                                <?php else : ?>
                                    <p class="text-muted fw-bold mb-0 fs-5">Harga: Rp <?= number_format($row['harga_beli'], 0, ',', '.'); ?> <small class="fw-normal fs-6 text-warning">(Belum ongkir)</small></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4 text-end border-start">
                                <?php if($row['status'] == 'Menunggu Pembayaran'): ?>
                                    <p class="small text-danger fw-bold mb-2">Admin udah ngasih harga total!</p>
                                    <a href="invoice.php?id=<?= $row['id_transaksi']; ?>" class="btn btn-dark w-100 fw-bold rounded-pill shadow-sm">
                                        <i class="fa-solid fa-qrcode me-2"></i> Bayar Sekarang
                                    </a>
                                <?php elseif($row['status'] == 'Menunggu Verifikasi'): ?>
                                    <button class="btn btn-outline-secondary w-100 fw-bold rounded-pill" disabled>
                                        <i class="fa-solid fa-hourglass-half me-2"></i> Sedang Dicek Admin
                                    </button>
                                    <a href="invoice.php?id=<?= $row['id_transaksi']; ?>" class="d-block mt-2 small text-info text-decoration-none text-center fw-bold">Lihat Invoice & Bukti</a>
                                <?php elseif($row['status'] == 'Menunggu Konfirmasi'): ?>
                                    <button class="btn btn-outline-warning w-100 fw-bold rounded-pill text-dark border-2" disabled>
                                        Nunggu Ongkir...
                                    </button>
                                <?php elseif($row['status'] == 'Diproses Gudang'): ?>
                                    <button class="btn btn-warning w-100 fw-bold rounded-pill text-dark border-0 shadow-sm" disabled>
                                        <i class="fa-solid fa-boxes-packing me-2"></i> Sedang Dipacking
                                    </button>
                                <?php elseif($row['status'] == 'Dikirim'): ?>
                                    <p class="small text-success fw-bold mb-2">Paket udah jalan nih!</p>
                                    <a href="pesanan_diterima.php?id_trx=<?= $row['id_transaksi']; ?>" class="btn btn-success w-100 fw-bold rounded-pill shadow-sm" onclick="return confirm('Paket beneran udah sampai dengan aman di tangan lu kan cuy?')">
                                        <i class="fa-solid fa-box-open me-2"></i> Pesanan Diterima
                                    </a>
                                    <a href="invoice.php?id=<?= $row['id_transaksi']; ?>" class="d-block mt-2 small text-success text-decoration-none text-center fw-bold">Lihat Invoice</a>
                                <?php else: ?>
                                    <button class="btn btn-outline-success w-100 fw-bold rounded-pill border-2" disabled>
                                        <i class="fa-solid fa-box-open me-2"></i> Barang Diterima
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="text-center py-5 mt-5">
                    <i class="fa-solid fa-bag-shopping text-muted mb-3" style="font-size: 60px;"></i>
                    <h4 class="fw-bold">Belum ada belanjaan nih!</h4>
                    <p class="text-muted">Yuk, cari diecast inceran lu di Market sekarang.</p>
                    <a href="index.php" class="btn btn-dark rounded-pill px-4 mt-2 fw-bold shadow-sm">Mulai Belanja</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>