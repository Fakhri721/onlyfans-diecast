<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['is_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Tangkap ID Transaksi dari URL
$id_transaksi = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : 0;

// Tarik data detail transaksi gabung dengan tabel produk
$query = mysqli_query($koneksi, "
    SELECT t.*, p.nama_produk, p.gambar 
    FROM transactions t 
    JOIN products p ON t.id_produk = p.id_produk 
    WHERE t.id_transaksi = '$id_transaksi'
");
$transaksi = mysqli_fetch_assoc($query);

// Jika data tidak ketemu, balikin ke riwayat
if (!$transaksi) {
    header("Location: riwayat.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= $transaksi['no_invoice']; ?> - Onlyfans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .invoice-card { border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 15px 35px rgba(0,0,0,0.1); background: #fff; }
        .invoice-header { background: #0f172a; padding: 40px 30px; position: relative; color: white; }
        .neon-brand { background: linear-gradient(90deg, #a855f7, #06b6d4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 900; letter-spacing: 1px; }
        .invoice-body { padding: 40px 30px; }
        .dashed-divider { border-top: 2px dashed #cbd5e1; margin: 30px 0; }
        .table-invoice th { background-color: transparent; color: #64748b; font-weight: 600; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; }
        .table-invoice td { padding: 15px 0; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .total-row td { font-size: 1.25rem; font-weight: 800; border-bottom: none; border-top: 2px solid #1e293b; padding-top: 20px; }
        
        @media print {
            body { background: white; }
            .invoice-card { box-shadow: none; border: 1px solid #e2e8f0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="py-5">

    <div class="container" style="max-width: 800px;">
        
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="riwayat.php" class="btn btn-outline-dark rounded-pill fw-bold px-4"><i class="fa-solid fa-arrow-left me-2"></i> Kembali</a>
            <button onclick="window.print()" class="btn btn-dark rounded-pill fw-bold px-4"><i class="fa-solid fa-print me-2"></i> Cetak Invoice</button>
        </div>

        <div class="invoice-card">
            
            <div class="invoice-header d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-0 neon-brand">ONLYFANS DIECAST</h3>
                    <small class="text-white-50">Digital Payment Receipt</small>
                </div>
                <div class="text-end">
                    <h4 class="mb-1 fw-bold">INVOICE</h4>
                    <span class="text-info font-monospace"><?= $transaksi['no_invoice']; ?></span>
                </div>
            </div>

            <div class="invoice-body">
                
                <div class="row mb-4">
                    <div class="col-sm-6 mb-3 mb-sm-0">
                        <p class="text-muted small fw-bold mb-1 text-uppercase">Dikirim Kepada:</p>
                        <h6 class="fw-bold text-dark mb-1"><?= $_SESSION['nama_lengkap']; ?></h6>
                        <p class="text-muted small mb-0" style="max-width: 250px;"><?= $transaksi['alamat_pengiriman']; ?></p>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <p class="text-muted small fw-bold mb-1 text-uppercase">Status Pesanan:</p>
                        
                        <?php if($transaksi['status'] == 'Menunggu Pembayaran'): ?>
                            <span class="badge bg-danger px-3 py-2 fs-6 mb-2">Belum Dibayar</span>
                        <?php elseif($transaksi['status'] == 'Menunggu Verifikasi'): ?>
                            <span class="badge bg-info text-dark px-3 py-2 fs-6 mb-2">Sedang Diverifikasi</span>
                        <?php elseif($transaksi['status'] == 'Diproses Gudang'): ?>
                            <span class="badge bg-secondary px-3 py-2 fs-6 mb-2">Diproses Gudang</span>
                        <?php elseif($transaksi['status'] == 'Dikirim'): ?>
                            <span class="badge bg-primary px-3 py-2 fs-6 mb-2"><i class="fa-solid fa-truck me-1"></i> Sedang Dikirim</span>
                        <?php else: ?>
                            <span class="badge bg-success px-3 py-2 fs-6 mb-2"><i class="fa-solid fa-check-double me-1"></i> Selesai</span>
                        <?php endif; ?>

                        <div class="mt-2">
                            <span class="text-muted small">Kurir: <strong><?= $transaksi['kurir']; ?></strong></span>
                            <?php if(!empty($transaksi['no_resi'])) : ?>
                                <br><span class="text-muted small">No. Resi: <strong class="text-dark font-monospace"><?= $transaksi['no_resi']; ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-invoice mb-0">
                        <thead>
                            <tr>
                                <th>Deskripsi Barang</th>
                                <th class="text-center">Kuantitas</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-light p-2 rounded border" style="width: 60px; height: 60px;">
                                            <img src="img/<?= $transaksi['gambar']; ?>" class="img-fluid" style="object-fit: contain; width:100%; height:100%;">
                                        </div>
                                        <span class="fw-bold text-dark"><?= $transaksi['nama_produk']; ?></span>
                                    </div>
                                </td>
                                <td class="text-center fw-bold text-muted">1x</td>
                                <td class="text-end fw-bold">Rp <?= number_format($transaksi['harga_beli'], 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="text-muted text-end pt-4">Biaya Ongkos Kirim (<?= $transaksi['kurir']; ?>)</td>
                                <td class="text-end fw-bold text-dark pt-4">Rp <?= number_format($transaksi['ongkir'], 0, ',', '.'); ?></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2" class="text-end text-dark">Total Tagihan</td>
                                <td class="text-end text-success">Rp <?= number_format($transaksi['total_tagihan'], 0, ',', '.'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="dashed-divider"></div>

                <?php if ($transaksi['status'] == 'Menunggu Pembayaran') : ?>
                    <div class="row align-items-center no-print">
                        <div class="col-md-5 text-center mb-4 mb-md-0">
                            <div class="p-3 border rounded-4 bg-light shadow-sm">
                                <h6 class="fw-bold mb-3 text-muted">Scan QRIS Untuk Bayar</h6>
                                <img src="img/qris_pembayaran.png" alt="QRIS" class="img-fluid rounded border p-2 mb-2 bg-white" style="max-width: 200px;">
                                <div class="badge bg-dark d-block mx-auto" style="width: fit-content;">a.n. Gischa Nurlaila</div>
                            </div>
                        </div>
                        
                        <div class="col-md-7 ps-md-4">
                            <h5 class="fw-bold mb-3">Upload Bukti Transfer</h5>
                            <p class="text-muted small mb-3">Pastiin nominal transfer sesuai dengan <strong>Total Tagihan</strong> di atas biar langsung di-ACC sama admin.</p>
                            
                            <form action="proses_bayar.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="id_transaksi" value="<?= $transaksi['id_transaksi']; ?>">
                                
                                <div class="mb-3">
                                    <input type="file" name="bukti_tf" class="form-control form-control-lg bg-light" required accept="image/*">
                                </div>
                                
                                <button type="submit" class="btn btn-success w-100 fw-bold rounded-pill py-3 shadow-sm">
                                    <i class="fa-solid fa-cloud-arrow-up me-2"></i> Kirim Bukti Pembayaran
                                </button>
                            </form>
                        </div>
                    </div>
                <?php elseif ($transaksi['status'] == 'Menunggu Verifikasi') : ?>
                    <div class="alert alert-warning text-center rounded-4 mb-0 border-0 p-4 shadow-sm">
                        <i class="fa-solid fa-hourglass-half fs-1 text-warning mb-3 d-block"></i>
                        <h5 class="fw-bold mb-1">Bukti Sedang Dicek!</h5>
                        <p class="mb-0 text-muted">Bukti pembayaran lu udah terkirim. Admin lagi ngecek mutasi rekening, sabar ya boss!</p>
                    </div>
                <?php elseif ($transaksi['status'] == 'Diproses Gudang' || $transaksi['status'] == 'Dikirim' || $transaksi['status'] == 'Selesai') : ?>
                    <div class="alert alert-success text-center rounded-4 mb-0 border-0 p-4 shadow-sm">
                        <i class="fa-solid fa-circle-check fs-1 text-success mb-3 d-block"></i>
                        <h5 class="fw-bold mb-1">LUNAS / PAID</h5>
                        <p class="mb-0 text-muted">Transaksi ini udah diverifikasi penuh. Terima kasih udah belanja di Onlyfans Diecast!</p>
                    </div>
                <?php endif; ?>

            </div>
            
            <div class="bg-light text-center py-3 text-muted small border-top">
                Dicetak otomatis oleh Sistem Onlyfans Diecast pada <?= date('d M Y H:i'); ?>
            </div>
        </div>

    </div>

</body>
</html>