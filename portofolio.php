<?php
session_start();
require 'koneksi.php'; // Panggil database

// Proteksi Halaman: Wajib login buat buka portofolio
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Query sakti: Kita sekalian tarik kolom grafik_tahun dan grafik_harga dari tabel products
$query_porto = mysqli_query($koneksi, "
    SELECT t.harga_beli, p.nama_produk, p.gambar, p.kategori, p.harga_lowest_ask AS harga_pasar, p.grafik_tahun, p.grafik_harga 
    FROM transactions t 
    JOIN products p ON t.id_produk = p.id_produk 
    WHERE t.id_user = '$id_user' AND t.status = 'Selesai'
");

// Variabel kalkulasi keuangan Portofolio
$total_modal = 0;
$total_valuasi = 0;
$koleksi = [];

while($row = mysqli_fetch_assoc($query_porto)) {
    $total_modal += $row['harga_beli'];
    $total_valuasi += $row['harga_pasar'];
    $koleksi[] = $row;
}

// Rumus hitung Untung / Rugi (Profit/Loss)
$profit_loss = $total_valuasi - $total_modal;
$persentase = ($total_modal > 0) ? ($profit_loss / $total_modal) * 100 : 0;
$is_profit = $profit_loss >= 0;

// ==================== ALGORITMA AGREGASI GRAFIK PORTOFOLIO DINAMIS ====================
$yearly_totals = [];

foreach ($koleksi as $item) {
    if (!empty($item['grafik_tahun']) && !empty($item['grafik_harga'])) {
        // Ubah single quote (') jadi double quote (") agar format JSON valid untuk di-decode PHP
        $clean_tahun = str_replace("'", '"', $item['grafik_tahun']);
        $clean_harga = str_replace("'", '"', $item['grafik_harga']);
        
        $tahun_arr = json_decode($clean_tahun, true);
        $harga_arr = json_decode($clean_harga, true);
        
        if (is_array($tahun_arr) && is_array($harga_arr)) {
            foreach ($tahun_arr as $index => $thn) {
                if (!isset($yearly_totals[$thn])) {
                    $yearly_totals[$thn] = 0;
                }
                // Akumulasikan harga pasar mobil pada tahun tersebut ke dalam total portofolio
                $yearly_totals[$thn] += $harga_arr[$index];
            }
        }
    }
}

// Urutkan rentang tahun secara kronologis (dari tahun tertua ke terbaru)
ksort($yearly_totals);

// Siapkan datanya dalam format JSON biar bisa langsung dilahap sama JavaScript Chart.js
$chart_labels = !empty($yearly_totals) ? json_encode(array_keys($yearly_totals)) : "['2026']";
$chart_data = !empty($yearly_totals) ? json_encode(array_values($yearly_totals)) : "[0]";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portofolio - Only Fans Diecast</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
        
        /* ===== PORTOFOLIO STYLING ===== */
        .porto-card { border: none; border-radius: 15px; background: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .text-profit { color: #16a34a; }
        .text-loss { color: #dc2626; }
        .bg-profit { background-color: #d1fae5; color: #059669; }
        .bg-loss { background-color: #fee2e2; color: #b91c1c; }
        
        .item-card { transition: transform 0.2s; border: 1px solid #e5e5e5; border-radius: 12px; }
        .item-card:hover { transform: translateY(-5px); border-color: #a855f7; }
        .item-img { height: 120px; object-fit: contain; padding: 10px; background-color: #f8f9fa; border-radius: 10px 10px 0 0; }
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
        <a href="portofolio.php" class="sidebar-link active"><i class="fa-solid fa-chart-pie"></i> Portofolio</a>
        
        <hr class="mx-3 my-4 text-muted">

        <div class="px-4 mb-2 text-muted small fw-bold">AKTIVITAS GUE</div>
        <a href="watchlist.php" class="sidebar-link"><i class="fa-solid fa-heart"></i> Watchlist</a>
        <a href="#" class="sidebar-link"><i class="fa-solid fa-gavel"></i> Tawaran Nego</a>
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
            <h4 class="fw-bold mb-0">Portofolio Koleksi</h4>
            <div class="d-flex align-items-center gap-3">
                <span class="small fw-bold text-muted me-2">Halo, <?= explode(' ', trim($_SESSION['nama_lengkap']))[0]; ?>!</span>
            </div>
        </div>

        <div class="p-4">
            
            <div class="row mb-5">
                <div class="col-md-4">
                    <div class="porto-card p-4 h-100">
                        <h6 class="text-muted fw-bold mb-3">Estimasi Nilai Pasar</h6>
                        <h2 class="fw-bold mb-1">Rp <?= number_format($total_valuasi, 0, ',', '.'); ?></h2>
                        <p class="text-muted small">Total valuasi dari <?= count($koleksi); ?> mobil koleksi lu saat ini.</p>
                        
                        <div class="mt-4 p-3 rounded-3 <?= $is_profit ? 'bg-profit' : 'bg-loss'; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Total Keuntungan</span>
                                <span class="fw-bold fs-5">
                                    <?= $is_profit ? '+' : ''; ?><?= number_format($persentase, 2, ',', '.'); ?>%
                                </span>
                            </div>
                            <div class="small mt-1">
                                <?= $is_profit ? '+' : ''; ?>Rp <?= number_format($profit_loss, 0, ',', '.'); ?> dari modal awal
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="porto-card p-4 h-100">
                        <h6 class="text-muted fw-bold mb-3">Grafik Pertumbuhan Nilai Aset (Tahunan)</h6>
                        <canvas id="portoChart" height="90"></canvas>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-4">Aset Koleksi Lu</h5>
            <div class="row row-cols-1 row-cols-md-4 g-4 mb-5">
                
                <?php if(count($koleksi) > 0) : ?>
                    <?php foreach($koleksi as $item) : 
                        $selisih = $item['harga_pasar'] - $item['harga_beli'];
                        $persen_item = ($item['harga_beli'] > 0) ? ($selisih / $item['harga_beli']) * 100 : 0;
                        $item_profit = $selisih >= 0;
                    ?>
                        <div class="col">
                            <div class="item-card h-100 bg-white">
                                <img src="img/<?= $item['gambar']; ?>" class="item-img w-100" alt="<?= $item['nama_produk']; ?>">
                                <div class="p-3">
                                    <h6 class="fw-bold text-truncate mb-1"><?= $item['nama_produk']; ?></h6>
                                    <small class="text-muted d-block mb-3"><?= $item['kategori']; ?></small>
                                    
                                    <div class="d-flex justify-content-between align-items-end mt-auto">
                                        <div>
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Modal Beli</small>
                                            <span class="fw-bold" style="font-size: 0.9rem;">Rp <?= number_format($item['harga_beli']/1000, 0, ',', '.'); ?>k</span>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Nilai Pasar</small>
                                            <span class="fw-bold <?= $item_profit ? 'text-profit' : 'text-loss'; ?>" style="font-size: 0.9rem;">
                                                Rp <?= number_format($item['harga_pasar']/1000, 0, ',', '.'); ?>k
                                            </span>
                                            <br>
                                            <small class="<?= $item_profit ? 'text-profit' : 'text-loss'; ?> fw-bold" style="font-size: 0.7rem;">
                                                <i class="fa-solid <?= $item_profit ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down'; ?>"></i> 
                                                <?= number_format(abs($persen_item), 1, ',', '.'); ?>%
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="col-12 text-center py-5 w-100">
                        <i class="fa-solid fa-box-open text-muted mb-3" style="font-size: 50px;"></i>
                        <h6 class="fw-bold">Portofolio lu masih kosong</h6>
                        <p class="text-muted small">Belum ada barang yang selesai dibeli nih.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx = document.getElementById('portoChart').getContext('2d');
        new Chart(ctx, { 
            type: 'line', 
            data: { 
                labels: <?= $chart_labels; ?>, // <-- Mengambil array tahun dinamis dari database via PHP
                datasets: [{ 
                    label: 'Nilai Total Portofolio (Rp)', 
                    data: <?= $chart_data; ?>, // <-- Mengambil nilai akumulasi harga pasar ter-update
                    borderColor: '#06b6d4', 
                    backgroundColor: 'rgba(6, 182, 212, 0.1)', 
                    fill: true, 
                    tension: 0.4 
                }] 
            }, 
            options: { 
                plugins: { legend: { display: false } }, 
                scales: { 
                    y: { 
                        ticks: { 
                            callback: function(v) { return 'Rp ' + (v/1000000).toFixed(1) + 'Jt'; } 
                        } 
                    } 
                } 
            } 
        });
    </script>
</body>
</html>