<?php
session_start();
require 'koneksi.php';

// Proteksi khusus Admin (sama seperti admin_chat.php)
if (!isset($_SESSION['is_logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Tangkap input bobot dari form (jika diubah admin), atau pakai default
$w1_in = isset($_POST['w1']) ? (float)$_POST['w1'] : 30;
$w2_in = isset($_POST['w2']) ? (float)$_POST['w2'] : 35;
$w3_in = isset($_POST['w3']) ? (float)$_POST['w3'] : 20;
$w4_in = isset($_POST['w4']) ? (float)$_POST['w4'] : 15;

// Normalisasi bobot agar total selalu 1 (100%) meskipun admin input angka bebas
$total_w = $w1_in + $w2_in + $w3_in + $w4_in;
if ($total_w <= 0) {
    $w1_in = 30; $w2_in = 35; $w3_in = 20; $w4_in = 15;
    $total_w = 100;
}
$b1 = $w1_in / $total_w;
$b2 = $w2_in / $total_w;
$b3 = $w3_in / $total_w;
$b4 = $w4_in / $total_w;

// Tarik data agregat dari tabel products, watchlists, dan transactions
$query = mysqli_query($koneksi, "
    SELECT 
        p.id_produk,
        p.nama_produk,
        p.gambar,
        p.kategori,
        p.harga_lowest_ask,
        p.harga_highest_bid,
        (SELECT COUNT(*) FROM watchlists w WHERE w.id_produk = p.id_produk) AS jml_watchlist,
        (SELECT COUNT(*) FROM transactions t WHERE t.id_produk = p.id_produk) AS jml_terjual
    FROM products p
");

$alternatif = [];
$arr_c1 = [];
$arr_c2 = [];
$arr_c3 = [];
$arr_c4 = [];

while ($row = mysqli_fetch_assoc($query)) {
    // C1: Jumlah Watchlist
    $c1 = (int)$row['jml_watchlist'];

    // C2: Jumlah Terjual
    $c2 = (int)$row['jml_terjual'];

    // C3: Rasio Highest Bid terhadap Lowest Ask (%)
    $ask = (float)$row['harga_lowest_ask'];
    $bid = (float)$row['harga_highest_bid'];
    $c3 = ($ask > 0) ? round(($bid / $ask) * 100, 2) : 0;

    // C4: Skor Tier / Kelangkaan berdasarkan kolom kategori
    $kat = strtoupper(trim($row['kategori']));
    if (strpos($kat, 'RLC') !== false) {
        $c4 = 5;
    } elseif (strpos($kat, 'STH') !== false || strpos($kat, 'SUPER') !== false) {
        $c4 = 4;
    } elseif (strpos($kat, 'PREMIUM') !== false || strpos($kat, 'MINI GT') !== false || strpos($kat, 'TARMAC') !== false) {
        $c4 = 3;
    } else {
        $c4 = 2;
    }

    $arr_c1[] = $c1;
    $arr_c2[] = $c2;
    $arr_c3[] = $c3;
    $arr_c4[] = $c4;

    $alternatif[] = [
        'id_produk' => $row['id_produk'],
        'nama_produk' => $row['nama_produk'],
        'gambar' => $row['gambar'],
        'kategori' => $row['kategori'],
        'ask' => $ask,
        'bid' => $bid,
        'c1' => $c1,
        'c2' => $c2,
        'c3' => $c3,
        'c4' => $c4
    ];
}

// Cari nilai Max tiap kriteria (Semua kriteria bersifat Benefit)
$max_c1 = !empty($arr_c1) ? max($arr_c1) : 0;
$max_c2 = !empty($arr_c2) ? max($arr_c2) : 0;
$max_c3 = !empty($arr_c3) ? max($arr_c3) : 0;
$max_c4 = !empty($arr_c4) ? max($arr_c4) : 0;

// Hitung Matriks Normalisasi (R) dan Nilai Preferensi Akhir (V)
foreach ($alternatif as $key => $item) {
    $r1 = ($max_c1 > 0) ? ($item['c1'] / $max_c1) : 0;
    $r2 = ($max_c2 > 0) ? ($item['c2'] / $max_c2) : 0;
    $r3 = ($max_c3 > 0) ? ($item['c3'] / $max_c3) : 0;
    $r4 = ($max_c4 > 0) ? ($item['c4'] / $max_c4) : 0;

    $skor_v = ($r1 * $b1) + ($r2 * $b2) + ($r3 * $b3) + ($r4 * $b4);

    $alternatif[$key]['r1'] = round($r1, 3);
    $alternatif[$key]['r2'] = round($r2, 3);
    $alternatif[$key]['r3'] = round($r3, 3);
    $alternatif[$key]['r4'] = round($r4, 3);
    $alternatif[$key]['skor_v'] = round($skor_v, 4);
}

// Urutkan dari skor tertinggi ke terendah
usort($alternatif, function ($a, $b) {
    return $b['skor_v'] <=> $a['skor_v'];
});
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Prioritas Lelang & Restock - Admin Only Fans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .neon-badge { background: linear-gradient(135deg, #7c3aed, #06b6d4); color: #fff; }
        .card-spk { border: none; border-radius: 16px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .img-thumb { width: 55px; height: 55px; object-fit: contain; background: #f8f9fa; border-radius: 10px; padding: 4px; border: 1px solid #eee; }
        .rank-1 { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; }
        .rank-2 { background: #64748b; color: #fff; }
        .rank-3 { background: #b45309; color: #fff; }
    </style>
</head>
<body class="p-4">

<div class="container-fluid" style="max-width: 1250px;">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <span class="badge neon-badge px-3 py-2 rounded-pill mb-2">
                <i class="fa-solid fa-brain me-1"></i> Decision Support System (Metode SAW)
            </span>
            <h3 class="fw-bold mb-0 text-dark">SPK Prioritas Lelang & Restock Diecast</h3>
            <p class="text-muted small mb-0">Rekomendasi otomatis berdasarkan data real-time Watchlist, Penjualan, Rasio Bid, dan Kelangkaan.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary rounded-pill fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMatriks">
                <i class="fa-solid fa-table-cells me-1"></i> Lihat Matriks SAW
            </button>
            <a href="admin_transaksi.php" class="btn btn-outline-dark rounded-pill fw-bold">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard Admin
            </a>
        </div>
    </div>

    <!-- Form Pengaturan Bobot Kriteria -->
    <div class="card card-spk bg-white p-4 mb-4">
        <form method="POST" class="row g-3 align-items-end">
            <div class="col-12">
                <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-sliders me-2 text-primary"></i>Pengaturan Bobot Kriteria (Benefit)</h6>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small fw-bold text-muted">C1: Watchlist (%)</label>
                <input type="number" step="1" min="0" name="w1" class="form-control bg-light border-0 fw-bold" value="<?= $w1_in; ?>" required>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small fw-bold text-muted">C2: Terjual (%)</label>
                <input type="number" step="1" min="0" name="w2" class="form-control bg-light border-0 fw-bold" value="<?= $w2_in; ?>" required>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small fw-bold text-muted">C3: Rasio Bid (%)</label>
                <input type="number" step="1" min="0" name="w3" class="form-control bg-light border-0 fw-bold" value="<?= $w3_in; ?>" required>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label small fw-bold text-muted">C4: Kelangkaan (%)</label>
                <input type="number" step="1" min="0" name="w4" class="form-control bg-light border-0 fw-bold" value="<?= $w4_in; ?>" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-dark w-100 rounded-pill fw-bold py-2">
                    <i class="fa-solid fa-calculator me-2"></i> Hitung Ulang Ranking SAW
                </button>
            </div>
        </form>
    </div>

    <!-- Detail Matriks Normalisasi (Collapsible untuk Presentasi / Laporan) -->
    <div class="collapse mb-4" id="collapseMatriks">
        <div class="card card-spk bg-white p-4">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-square-root-variable me-2 text-info"></i>Detail Matriks Keputusan (X) & Matriks Normalisasi (R)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle text-center small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start">Alternatif Produk</th>
                            <th>X1 (Watchlist)</th>
                            <th>X2 (Terjual)</th>
                            <th>X3 (Rasio Bid)</th>
                            <th>X4 (Tier)</th>
                            <th class="bg-primary bg-opacity-10">R1 (<?= round($b1*100); ?>%)</th>
                            <th class="bg-primary bg-opacity-10">R2 (<?= round($b2*100); ?>%)</th>
                            <th class="bg-primary bg-opacity-10">R3 (<?= round($b3*100); ?>%)</th>
                            <th class="bg-primary bg-opacity-10">R4 (<?= round($b4*100); ?>%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alternatif as $alt) : ?>
                        <tr>
                            <td class="text-start fw-semibold"><?= $alt['nama_produk']; ?></td>
                            <td><?= $alt['c1']; ?></td>
                            <td><?= $alt['c2']; ?></td>
                            <td><?= $alt['c3']; ?>%</td>
                            <td><?= $alt['c4']; ?></td>
                            <td class="fw-bold text-primary"><?= $alt['r1']; ?></td>
                            <td class="fw-bold text-primary"><?= $alt['r2']; ?></td>
                            <td class="fw-bold text-primary"><?= $alt['r3']; ?></td>
                            <td class="fw-bold text-primary"><?= $alt['r4']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tabel Hasil Perangkingan Akhir -->
    <div class="card card-spk bg-white p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-trophy text-warning me-2"></i>Hasil Perangkingan Prioritas</h5>
            <span class="text-muted small">Total Alternatif: <strong><?= count($alternatif); ?> Unit Diecast</strong></span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="80" class="text-center">Rank</th>
                        <th>Produk Diecast</th>
                        <th class="text-center">Watchlist (C1)</th>
                        <th class="text-center">Terjual (C2)</th>
                        <th class="text-center">Rasio Bid (C3)</th>
                        <th class="text-center">Skor SAW (V)</th>
                        <th>Rekomendasi Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($alternatif)) : ?>
                        <?php foreach ($alternatif as $index => $row) : 
                            $rank = $index + 1;
                            $badge_rank = 'bg-light text-dark border';
                            if ($rank == 1) $badge_rank = 'rank-1';
                            elseif ($rank == 2) $badge_rank = 'rank-2';
                            elseif ($rank == 3) $badge_rank = 'rank-3';
                        ?>
                        <tr>
                            <td class="text-center">
                                <span class="badge <?= $badge_rank; ?> rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.9rem;">
                                    #<?= $rank; ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="img/<?= $row['gambar']; ?>" alt="Diecast" class="img-thumb">
                                    <div>
                                        <div class="fw-bold text-dark"><?= $row['nama_produk']; ?></div>
                                        <small class="text-muted">Kategori: <span class="fw-semibold"><?= $row['kategori']; ?></span> • Ask: Rp <?= number_format($row['ask'], 0, ',', '.'); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center fw-bold"><?= $row['c1']; ?> user</td>
                            <td class="text-center fw-bold"><?= $row['c2']; ?>x</td>
                            <td class="text-center">
                                <span class="badge bg-info bg-opacity-10 text-info border border-info px-2 py-1">
                                    <?= $row['c3']; ?>%
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fs-6 fw-bold text-primary"><?= number_format($row['skor_v'], 4); ?></span>
                            </td>
                            <td>
                                <?php if ($row['skor_v'] >= 0.70 || $rank <= 2) : ?>
                                    <span class="badge bg-danger px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-fire me-1"></i> Prioritas Utama Lelang & Restock
                                    </span>
                                <?php elseif ($row['skor_v'] >= 0.45) : ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-bolt me-1"></i> Layak Promosi Etalase
                                    </span>
                                <?php else : ?>
                                    <span class="badge bg-secondary px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-box me-1"></i> Stok Reguler / Pertahankan
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data produk di database.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>