<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['is_logged_in'])) {
    echo "<script>alert('Login dulu bos!'); window.location.href='login.php';</script>";
    exit;
}

$id_user = $_SESSION['id_user'];

// Ambil riwayat penawaran harga milik user yang sedang login
$query_bid = mysqli_query($koneksi, "
    SELECT b.*, p.nama_produk, p.gambar, p.harga_lowest_ask 
    FROM bids b
    JOIN products p ON b.id_produk = p.id_produk 
    WHERE b.id_user = '$id_user' 
    ORDER BY b.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tawaran Nego Gue - OnlyFans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; color: #212529; font-family: 'Segoe UI', Tahoma, sans-serif; overflow-x: hidden; }
        .neon-text { background: linear-gradient(90deg, #a855f7, #06b6d4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: bold; }
        .sidebar { height: 100vh; width: 250px; position: fixed; top: 0; left: 0; background-color: #ffffff; border-right: 1px solid #e5e5e5; padding-top: 20px; z-index: 1000; }
        .sidebar-link { display: flex; align-items: center; padding: 12px 24px; color: #6c757d; text-decoration: none; font-weight: 600; transition: 0.2s; }
        .sidebar-link i { width: 25px; font-size: 1.1rem; }
        .sidebar-link:hover { color: #212529; background-color: #f0f0f0; }
        .sidebar-link.active { color: #a855f7; background-color: rgba(168, 85, 247, 0.1); border-right: 3px solid #a855f7; }
        .main-content { margin-left: 250px; }
        .top-header { padding: 15px 30px; background: #fff; border-bottom: 1px solid #e5e5e5; }
        .card-nego { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); background: white; }
        .img-produk { width: 80px; height: 80px; object-fit: contain; background-color: #f8f9fa; border-radius: 10px; border: 1px solid #eee; padding: 5px; }
    </style>
</head>
<body>

    <div class="sidebar overflow-y-auto">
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
        <a href="tawaran_nego.php" class="sidebar-link active"><i class="fa-solid fa-handshake"></i> Tawaran Nego</a>
        <a href="riwayat.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Belanja</a>
    </div>

    <div class="main-content">
        <div class="top-header">
            <h4 class="fw-bold mb-0">Status Tawaran Nego Gue</h4>
        </div>

        <div class="p-4" style="max-width: 950px;">
            <?php if(mysqli_num_rows($query_bid) > 0) : ?>
                <?php while($row = mysqli_fetch_assoc($query_bid)) : ?>
                    <div class="card card-nego mb-3 p-3">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <img src="img/<?= $row['gambar']; ?>" class="img-produk shadow-sm">
                            </div>
                            <div class="col-md-4">
                                <h6 class="fw-bold mb-1"><?= $row['nama_produk']; ?></h6>
                                <small class="text-muted d-block text-decoration-line-through">Harga Normal: Rp <?= number_format($row['harga_lowest_ask'], 0, ',', '.'); ?></small>
                                <small class="text-muted" style="font-size: 0.75rem;">Diajukan: <?= $row['created_at']; ?></small>
                            </div>
                            <div class="col-md-3">
                                <small class="text-muted d-block">Harga Deal Nego:</small>
                                <span class="fw-bold text-primary fs-5">Rp <?= number_format($row['nilai_bid'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="col-md-3 text-md-end mt-3 mt-md-0">
                                <?php if($row['status'] == 'Menunggu') : ?>
                                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">Menunggu Review</span>
                                <?php elseif($row['status'] == 'Disetujui') : ?>
                                    <span class="badge bg-success px-3 py-1 rounded-pill mb-2">Disetujui Admin</span>
                                    <button type="button" 
                                        class="btn btn-dark btn-sm w-100 rounded-pill fw-bold py-2 shadow-sm"
                                        onclick="bukaModalNego(<?= $row['id_produk']; ?>, '<?= htmlspecialchars($row['nama_produk'], ENT_QUOTES); ?>', <?= (int)$row['nilai_bid']; ?>)">
                                        <i class="fa-solid fa-qrcode me-1"></i> Checkout & Bayar
                                    </button>
                                <?php elseif($row['status'] == 'Dicheckout') : ?>
                                    <span class="badge bg-info text-dark px-3 py-2 rounded-pill mb-1">Sudah Dicheckout</span>
                                    <a href="riwayat.php" class="d-block small text-primary fw-bold text-decoration-none">Cek Riwayat Belanja &rarr;</a>
                                <?php else : ?>
                                    <span class="badge bg-danger px-3 py-2 rounded-pill">Ditolak</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else : ?>
                <div class="text-center py-5 mt-5">
                    <i class="fa-solid fa-handshake-slash text-muted mb-3" style="font-size: 60px;"></i>
                    <h5 class="fw-bold text-muted">Belum ada penawaran harga yang lu buat.</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Checkout Khusus Harga Nego -->
    <div class="modal fade" id="modalCheckoutNego" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pb-0 mt-2">
                    <h5 class="modal-title fw-bold">Checkout Harga Nego</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <form action="proses_checkout.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="id_produk" id="negoIdProduk">
                        <input type="hidden" name="harga_beli" id="negoHargaBeli">
                        <input type="hidden" name="kurir" value="JNT">
                        <input type="hidden" name="ongkir" id="negoOngkir" value="0">
                        <input type="hidden" name="is_nego" value="1">

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Unit Diecast</label>
                            <input type="text" id="negoNamaProduk" class="form-control bg-light border-0 fw-bold" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Alamat Lengkap Pengiriman</label>
                            <textarea name="alamat" class="form-control bg-light border-0" rows="2" placeholder="Jalan, RT/RW, Kel, Kec, Kota, Kode Pos" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Ekspedisi Pengiriman</label>
                            <input type="text" class="form-control bg-light border-0 fw-bold text-danger" value="J&T Express (Reguler • Estimasi 2-3 Hari)" readonly>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted">Zona Wilayah Tujuan</label>
                            <select id="negoPilihZona" class="form-select bg-light border-0 fw-semibold" onchange="hitungOngkirNego()" required>
                                <option value="" disabled selected>Pilih zona tujuan pengiriman...</option>
                                <option value="10000">Jabodetabek — Rp 10.000</option>
                                <option value="18000">Pulau Jawa (Luar Jabodetabek) — Rp 18.000</option>
                                <option value="30000">Luar Pulau Jawa — Rp 30.000</option>
                            </select>
                        </div>

                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Harga Deal Nego:</span>
                                <span id="negoLabelHarga" class="fw-semibold text-primary">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2 pb-2 border-bottom">
                                <span class="text-muted">Ongkir J&T Express:</span>
                                <span id="negoLabelOngkir" class="fw-bold text-dark">Pilih zona dulu</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">Total Bayar QRIS:</span>
                                <span id="negoLabelTotal" class="fs-5 fw-bold text-success">Rp 0</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark w-100 rounded-pill py-3 fw-bold">
                            <i class="fa-solid fa-qrcode me-2"></i> Lanjut Bayar QRIS Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function bukaModalNego(idProduk, namaProduk, hargaNego) {
            document.getElementById('negoIdProduk').value = idProduk;
            document.getElementById('negoNamaProduk').value = namaProduk;
            document.getElementById('negoHargaBeli').value = hargaNego;
            document.getElementById('negoPilihZona').value = "";
            document.getElementById('negoOngkir').value = 0;

            document.getElementById('negoLabelHarga').innerText = 'Rp ' + hargaNego.toLocaleString('id-ID');
            document.getElementById('negoLabelOngkir').innerText = 'Pilih zona dulu';
            document.getElementById('negoLabelTotal').innerText = 'Rp ' + hargaNego.toLocaleString('id-ID');

            const modal = new bootstrap.Modal(document.getElementById('modalCheckoutNego'));
            modal.show();
        }

        function hitungOngkirNego() {
            const hargaNego = parseInt(document.getElementById('negoHargaBeli').value) || 0;
            const ongkir = parseInt(document.getElementById('negoPilihZona').value) || 0;
            const total = hargaNego + ongkir;

            document.getElementById('negoOngkir').value = ongkir;
            document.getElementById('negoLabelOngkir').innerText = 'Rp ' + ongkir.toLocaleString('id-ID');
            document.getElementById('negoLabelTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
        }
    </script>
</body>
</html>