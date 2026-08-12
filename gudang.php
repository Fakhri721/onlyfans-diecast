<?php
session_start();
require 'koneksi.php';

// Cek apakah yang login punya role 'gudang' (sementara admin juga bisa akses buat ngetes)
if (!isset($_SESSION['is_logged_in']) || ($_SESSION['role'] !== 'gudang' && $_SESSION['role'] !== 'admin')) {
    echo "<script>alert('Akses Ditolak! Khusus Staf Gudang.'); window.location.href='index.php';</script>";
    exit;
}

// 1. LOGIKA INPUT RESI PENGIRIMAN
if (isset($_POST['simpan_resi'])) {
    $id_trx = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $no_resi = mysqli_real_escape_string($koneksi, $_POST['no_resi']);
    
    $update_resi = mysqli_query($koneksi, "UPDATE transactions SET no_resi = '$no_resi', status = 'Dikirim' WHERE id_transaksi = '$id_trx'");
    
    if($update_resi) {
        echo "<script>alert('Resi berhasil diinput! Status barang kini Dikirim.'); window.location.href='gudang.php';</script>";
    }
}

// 2. LOGIKA UPDATE STOK BARANG MASUK
if (isset($_POST['update_stok'])) {
    $id_prod = mysqli_real_escape_string($koneksi, $_POST['id_produk']);
    $stok_baru = mysqli_real_escape_string($koneksi, $_POST['stok']);
    
    mysqli_query($koneksi, "UPDATE products SET stok = '$stok_baru' WHERE id_produk = '$id_prod'");
    echo "<script>alert('Stok barang berhasil diperbarui!'); window.location.href='gudang.php';</script>";
}

// Hitung rekap cepat buat Gudang
$q_packing = mysqli_query($koneksi, "SELECT COUNT(*) as jumlah FROM transactions WHERE status = 'Diproses Gudang'");
$perlu_packing = mysqli_fetch_assoc($q_packing)['jumlah'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouse Operations - Onlyfans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f1f5f9; color: #1e293b; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .gudang-header { background: linear-gradient(90deg, #ca8a04, #eab308); padding: 25px 30px; border-radius: 15px; margin-bottom: 30px; color: #fff; box-shadow: 0 10px 20px rgba(234, 179, 8, 0.2); }
        .nav-tabs .nav-link { color: #64748b; font-weight: bold; border: none; padding: 15px 30px; }
        .nav-tabs .nav-link.active { color: #ca8a04; border-bottom: 3px solid #ca8a04; background: transparent; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); overflow: hidden; }
        .table-custom th { background-color: #f8fafc; color: #64748b; text-transform: uppercase; font-size: 0.85rem; padding: 15px; }
        .table-custom td { padding: 15px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
    </style>
</head>
<body class="p-4">

    <div class="container-fluid">
        <div class="gudang-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0"><i class="fa-solid fa-boxes-packing me-2"></i> Warehouse Operations</h3>
                <small class="text-white-50">Sistem Manajemen Inventori & Logistik Pengiriman</small>
            </div>
            <div class="text-end">
                <span class="badge bg-dark px-3 py-2 fs-6 mb-2">Perlu Dipacking: <?= $perlu_packing; ?> Order</span>
                <br>
                <a href="logout.php" class="btn btn-sm btn-outline-light rounded-pill fw-bold px-3">Logout</a>
            </div>
            <a href="#" class="btn btn-dark rounded-pill fw-bold px-4" data-bs-toggle="modal" data-bs-target="#tambahBarangModal">
            <i class="fa-solid fa-plus me-2"></i> Tambah Barang Baru
            </a>
        </div>

        <ul class="nav nav-tabs mb-4" id="gudangTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pengiriman-tab" data-bs-toggle="tab" data-bs-target="#pengiriman" type="button" role="tab"><i class="fa-solid fa-truck-fast me-2"></i> Antrean Pengiriman</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="stok-tab" data-bs-toggle="tab" data-bs-target="#stok" type="button" role="tab"><i class="fa-solid fa-warehouse me-2"></i> Master Stok Barang</button>
            </li>
        </ul>

        <div class="tab-content" id="gudangTabsContent">
            
            <div class="tab-pane fade show active" id="pengiriman" role="tabpanel">
                <div class="card card-custom bg-white">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>Data Pembeli</th>
                                    <th>Barang Dipacking</th>
                                    <th>Alamat Tujuan</th>
                                    <th>Kurir Ekspedisi</th>
                                    <th>Aksi / Input Resi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                // Tarik hanya data yang siap kirim atau sudah dikirim
                                $q_kirim = mysqli_query($koneksi, "
                                    SELECT t.*, u.nama_lengkap, p.nama_produk 
                                    FROM transactions t 
                                    JOIN users u ON t.id_user = u.id_user 
                                    JOIN products p ON t.id_produk = p.id_produk
                                    WHERE t.status IN ('Diproses Gudang', 'Dikirim', 'Selesai')
                                    ORDER BY CASE WHEN t.status = 'Diproses Gudang' THEN 1 ELSE 2 END, t.tanggal_transaksi DESC
                                ");

                                while($row = mysqli_fetch_assoc($q_kirim)) : 
                                ?>
                                <tr>
                                    <td class="fw-bold"><?= $row['nama_lengkap']; ?><br><small class="text-muted fw-normal"><?= $row['no_invoice']; ?></small></td>
                                    <td class="text-primary fw-bold"><?= $row['nama_produk']; ?></td>
                                    <td><small style="max-width: 250px; display: block;"><?= $row['alamat_pengiriman']; ?></small></td>
                                    <td><span class="badge bg-secondary"><?= $row['kurir'] ?? 'JNT'; ?></span></td>
                                    <td>
                                        <?php if($row['status'] == 'Diproses Gudang') : ?>
                                            <form action="gudang.php" method="POST" class="d-flex gap-2">
                                                <input type="hidden" name="id_transaksi" value="<?= $row['id_transaksi']; ?>">
                                                <input type="text" name="no_resi" class="form-control form-control-sm border-warning" placeholder="Ketik No. Resi" required style="width: 150px;">
                                                <button type="submit" name="simpan_resi" class="btn btn-sm btn-warning fw-bold text-dark">Kirim Paket</button>
                                            </form>
                                        <?php else: ?>
                                            <div class="text-muted small">
                                                Status: <span class="text-success fw-bold"><?= $row['status']; ?></span><br>
                                                Resi: <strong class="text-dark"><?= $row['no_resi']; ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="stok" role="tabpanel">
                <div class="card card-custom bg-white">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>ID Barang</th>
                                    <th>Nama Diecast</th>
                                    <th>Kategori</th>
                                    <th>Sisa Stok Fisik</th>
                                    <th>Update Stok Masuk/Keluar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $q_produk = mysqli_query($koneksi, "SELECT * FROM products ORDER BY id_produk DESC");
                                while($p = mysqli_fetch_assoc($q_produk)) : 
                                ?>
                                <tr>
                                    <td class="text-muted">#<?= $p['id_produk']; ?></td>
                                    <td class="fw-bold"><?= $p['nama_produk']; ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= $p['kategori']; ?></span></td>
                                    <td>
                                        <span class="fs-5 fw-bold <?= ($p['stok'] > 0) ? 'text-success' : 'text-danger'; ?>">
                                            <?= $p['stok']; ?> <small class="fs-6 text-muted fw-normal">Pcs</small>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="gudang.php" method="POST" class="d-flex gap-2 align-items-center">
                                            <input type="hidden" name="id_produk" value="<?= $p['id_produk']; ?>">
                                            <input type="number" name="stok" class="form-control form-control-sm text-center" value="<?= $p['stok']; ?>" style="width: 80px;" min="0">
                                            <button type="submit" name="update_stok" class="btn btn-sm btn-dark fw-bold">Simpan Stok</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <div class="modal fade" id="tambahBarangModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="proses_tambah_produk.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-warning border-0 rounded-top-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="fa-solid fa-plus-circle me-2"></i> Input Barang Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Diecast</label>
                            <input type="text" name="nama_produk" class="form-control" required placeholder="Contoh: Hotwheels RLC Skyline R34">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Skala</label>
                            <input type="text" name="skala" class="form-control" placeholder="1:64" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Kondisi</label>
                            <select name="kondisi" class="form-control">
                                <option value="Carded (Mint)">Carded (Mint)</option>
                                <option value="Loose">Loose</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Harga Awal</label>
                            <input type="number" name="harga" class="form-control" required placeholder="Contoh: 150000">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stok Awal</label>
                            <input type="number" name="stok" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Foto Barang</label>
                        <input type="file" name="gambar" class="form-control" required accept="image/*">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold">Simpan ke Katalog</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>