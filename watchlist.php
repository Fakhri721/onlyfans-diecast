<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman: Kalau belum login, nggak bisa punya Watchlist
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// 1. Tangkap parameter 'urutkan' dari URL, kalau kosong set default ke 'terbaru'
$urutkan = isset($_GET['urutkan']) ? $_GET['urutkan'] : 'terbaru';

// 2. Terjemahin pilihan urutan jadi perintah SQL (ORDER BY)
$order_sql = "w.ditambahkan_pada DESC"; // Default: Terbaru

if ($urutkan == 'terlama') {
    $order_sql = "w.ditambahkan_pada ASC";
} elseif ($urutkan == 'termurah') {
    $order_sql = "p.harga_lowest_ask ASC";
} elseif ($urutkan == 'termahal') {
    $order_sql = "p.harga_lowest_ask DESC";
} elseif ($urutkan == 'abjad') {
    $order_sql = "p.nama_produk ASC";
}

// 3. Tarik data dari database pakai JOIN tabel watchlists dan products
$query_watchlist = mysqli_query($koneksi, "
    SELECT w.*, p.nama_produk, p.gambar, p.kategori, p.harga_lowest_ask 
    FROM watchlists w 
    JOIN products p ON w.id_produk = p.id_produk 
    WHERE w.id_user = '$id_user' 
    ORDER BY $order_sql
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watchlist - Only Fans Diecast</title>
    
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
        
        /* ===== KONTEN UTAMA ===== */
        .main-content { margin-left: 250px; }
        .top-header { padding: 15px 30px; background: #fff; border-bottom: 1px solid #e5e5e5; }
        
        /* ===== PRODUCT CARD STYLING ===== */
        .product-card { transition: transform 0.2s ease, box-shadow 0.2s ease; text-decoration: none; color: inherit; display: block; position: relative; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; border-color: #06b6d4 !important; }
        .card-img-top { height: 160px; object-fit: contain; padding: 10px; background-color: #f8f9fa; border-radius: 8px; }
        
        .btn-remove { position: absolute; top: 10px; right: 10px; background: rgba(255,255,255,0.9); border: none; border-radius: 50%; width: 35px; height: 35px; color: #dc2626; box-shadow: 0 2px 5px rgba(0,0,0,0.1); z-index: 10; display: flex; justify-content: center; align-items: center; transition: 0.2s; }
        .btn-remove:hover { background: #dc2626; color: white; transform: scale(1.1); }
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
        <a href="tawaran_nego.php" class="sidebar-link"><i class="fa-solid fa-handshake"></i> Tawaran Nego</a>
        <a href="riwayat.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Belanja</a>
        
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
            <h4 class="fw-bold mb-0">Watchlist Koleksi</h4>
            <div class="d-flex align-items-center gap-3">
                <span class="small fw-bold text-muted me-2">Halo, <?= explode(' ', trim($_SESSION['nama_lengkap']))[0]; ?>!</span>
            </div>
        </div>

        <div class="p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h6 class="fw-bold mb-0">Barang yang lagi lu pantau (<?= mysqli_num_rows($query_watchlist); ?>)</h6>
                
                <form action="watchlist.php" method="GET" class="d-flex align-items-center">
                    <label class="me-2 fw-bold text-muted small text-nowrap">Urutkan:</label>
                    <select name="urutkan" class="form-select form-select-sm rounded-pill px-3 fw-bold bg-light border-0 shadow-sm" onchange="this.form.submit()" style="cursor: pointer;">
                        <option value="terbaru" <?= ($urutkan == 'terbaru') ? 'selected' : ''; ?>>Paling Baru Ditambahkan</option>
                        <option value="terlama" <?= ($urutkan == 'terlama') ? 'selected' : ''; ?>>Paling Lama Ditambahkan</option>
                        <option value="termurah" <?= ($urutkan == 'termurah') ? 'selected' : ''; ?>>Harga Termurah</option>
                        <option value="termahal" <?= ($urutkan == 'termahal') ? 'selected' : ''; ?>>Harga Termahal</option>
                        <option value="abjad" <?= ($urutkan == 'abjad') ? 'selected' : ''; ?>>Abjad (A - Z)</option>
                    </select>
                </form>
            </div>

            <div class="row row-cols-2 row-cols-md-4 g-4 mb-5">
                
                <?php if(mysqli_num_rows($query_watchlist) > 0) : ?>
                    <?php while($row = mysqli_fetch_assoc($query_watchlist)) : ?>
                        <div class="col">
                            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative">
                                
                                <button class="btn-remove" title="Hapus dari Watchlist">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>

                                <a href="detail.php?id=<?= $row['id_produk']; ?>" class="product-card h-100 p-3 text-decoration-none">
                                    <img src="img/<?= $row['gambar']; ?>" class="card-img-top rounded-3 mb-3" alt="<?= $row['nama_produk']; ?>">
                                    <div class="card-body p-0">
                                        <h6 class="fw-bold text-truncate text-dark"><?= $row['nama_produk']; ?></h6>
                                        <small class="text-muted d-block mb-2"><?= $row['kategori']; ?></small>
                                        <div class="mt-auto">
                                            <span class="d-block text-muted" style="font-size: 0.75rem;">Lowest Ask</span>
                                            <span class="fw-bold fs-5 text-dark">IDR <?= number_format($row['harga_lowest_ask'], 0, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else : ?>
                    <div class="col-12 text-center py-5 w-100">
                        <i class="fa-solid fa-heart-crack text-muted mb-3" style="font-size: 50px;"></i>
                        <h5 class="fw-bold">Watchlist lu masih kosong bos!</h5>
                        <p class="text-muted">Kalau ada mobil yang lu taksir tapi belum mau beli, masukin ke sini dulu biar nggak hilang.</p>
                        <a href="index.php" class="btn btn-dark rounded-pill px-4 mt-2">Cari Mobil Incaran</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>