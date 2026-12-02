<?php
// Wajib ditaruh paling atas buat ngecek sesi login
session_start();
require 'koneksi.php';

// Tangkap ID produk dari URL (dikirim dari index.php)
// Kalau ID kosong, default nampilin mobil ID 1
$id_produk = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : 1;

// Tarik data spesifik mobil ini dari database
$query_produk = mysqli_query($koneksi, "SELECT * FROM products WHERE id_produk = '$id_produk'");
$produk = mysqli_fetch_assoc($query_produk);

// Cek apakah barang ini udah masuk watchlist user yang lagi login
$udah_di_watchlist = false;
if (isset($_SESSION['id_user'])) {
    $id_user = $_SESSION['id_user'];
    $cek_wl = mysqli_query($koneksi, "SELECT * FROM watchlists WHERE id_user = '$id_user' AND id_produk = '$id_produk'");
    if (mysqli_num_rows($cek_wl) > 0) {
        $udah_di_watchlist = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $produk['nama_produk']; ?> - Detail Produk</title>
    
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
        .ticker { background-color: #ffffff; border-bottom: 1px solid #e5e5e5; padding: 8px 30px; font-size: 14px; font-weight: 500; }
        .top-header { padding: 15px 30px; background: #fff; border-bottom: 1px solid #e5e5e5; }
        .price-up { color: #16a34a; }
        .price-down { color: #dc2626; }

        /* ===== CHAT WIDGET ===== */
        .chat-btn { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; border-radius: 50%; background: #212529; color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; cursor: pointer; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: 0.3s; z-index: 1050; border: none; }
        .chat-btn:hover { transform: scale(1.1); background: #000; }
        .chat-box { position: fixed; bottom: 100px; right: 30px; width: 350px; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); z-index: 1050; display: none; overflow: hidden; border: 1px solid #e5e5e5; flex-direction: column; }
        .chat-box.show { display: flex; }
        .chat-header { background: #212529; color: white; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
        .chat-body { height: 350px; padding: 15px; overflow-y: auto; background-color: #f8f9fa; }
        .chat-footer { padding: 10px; border-top: 1px solid #e5e5e5; background: #fff; display: flex; gap: 10px; }
    </style>
</head>
<body>

    <div class="sidebar overflow-y-auto" style="padding-bottom: 80px;">
        <div class="text-center mb-5 px-3">
            <h5 class="neon-text mb-0">ONLY FANS</h5>
            <h6 class="fw-bold text-dark">DIECAST</h6>
        </div>
        
        <div class="px-4 mb-2 text-muted small fw-bold">MENU UTAMA</div>
        <a href="index.php" class="sidebar-link active"><i class="fa-solid fa-store"></i> Market</a>
        <a href="portofolio.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Portofolio</a>
        
        <hr class="mx-3 my-4 text-muted">

        <div class="px-4 mb-2 text-muted small fw-bold">AKTIVITAS GUE</div>
<a href="watchlist.php" class="sidebar-link"><i class="fa-solid fa-heart"></i> Watchlist</a>
<a href="tawaran_nego.php" class="sidebar-link"><i class="fa-solid fa-handshake"></i> Tawaran Nego</a>
<a href="riwayat.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Belanja</a>
        
        <div class="position-fixed bottom-0 p-3 border-top bg-light" style="width: 249px; z-index: 1001;">
            <div class="d-flex align-items-center">
                <?php if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) : ?>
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
                <?php else : ?>
                    <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px;">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">Guest User</div>
                        <a href="login.php" class="text-decoration-none" style="font-size: 0.75rem; color: #a855f7; font-weight: bold;">Login ke Akun</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="ticker">
            <marquee scrollamount="5">
                🔥 RLC Skyline R34: <span class="price-up">IDR 3.500.000 (+5%)</span> &nbsp;&nbsp; | &nbsp;&nbsp; 
                ⚡ STH Porsche 911 GT3: <span class="price-down">IDR 1.200.000 (-2%)</span>
            </marquee>
        </div>

        <div class="top-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <a href="index.php" class="btn btn-sm btn-outline-dark rounded-circle"><i class="fa-solid fa-arrow-left"></i></a>
                <h5 class="fw-bold mb-0">Detail Produk</h5>
            </div>
        </div>

        <div class="p-4">
            <div class="row">
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4">
                        <img src="img/<?= $produk['gambar']; ?>" class="card-img-top rounded-4" style="height: 350px; object-fit: contain; padding: 20px;" alt="<?= $produk['nama_produk']; ?>">
                    </div>
                </div>

                <div class="col-md-7">
                    <h3 class="fw-bold" id="namaProduk"><?= $produk['nama_produk']; ?></h3>
                    <p class="text-muted mb-4">Kondisi: <?= $produk['kondisi']; ?> | Skala: <?= $produk['skala']; ?> | Kategori: <?= $produk['kategori']; ?></p>

                    <div class="d-flex gap-3 mb-4">
                        <div class="p-3 bg-white border rounded-3 flex-fill text-center shadow-sm">
                            <small class="text-muted d-block">Lowest Ask (Harga Pasar)</small>
                            <span class="fs-4 fw-bold text-success">IDR <?= number_format($produk['harga_lowest_ask'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="p-3 bg-white border rounded-3 flex-fill text-center shadow-sm">
                            <small class="text-muted d-block">Highest Bid (Penawaran Tertinggi)</small>
                            <span class="fs-4 fw-bold">IDR <?= number_format($produk['harga_highest_bid'], 0, ',', '.'); ?></span>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mb-5">
                        <?php if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) : ?>
                            
                            <button class="btn btn-dark btn-lg flex-fill rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                                <i class="fa-solid fa-cart-shopping me-2"></i> BUY NOW
                            </button>
                            <button class="btn btn-outline-dark btn-lg flex-fill rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#bidModal">
                                <i class="fa-solid fa-handshake me-2"></i> PLACE BID
                            </button>

                            <?php if ($udah_di_watchlist) : ?>
                                <button class="btn btn-secondary btn-lg rounded-pill fw-bold" disabled title="Udah ada di Watchlist lu">
                                    <i class="fa-solid fa-heart"></i>
                                </button>
                            <?php else : ?>
                                <a href="tambah_watchlist.php?id=<?= $produk['id_produk']; ?>" class="btn btn-danger btn-lg rounded-pill fw-bold shadow-sm" title="Tambahin ke Watchlist">
                                    <i class="fa-regular fa-heart"></i>
                                </a>
                            <?php endif; ?>

                        <?php else : ?>
                            <button class="btn btn-dark btn-lg flex-fill rounded-pill fw-bold" onclick="alertGuest()"><i class="fa-solid fa-lock me-2"></i> BUY NOW</button>
                            <button class="btn btn-outline-dark btn-lg flex-fill rounded-pill fw-bold" onclick="alertGuest()"><i class="fa-solid fa-lock me-2"></i> PLACE BID</button>
                            <button class="btn btn-outline-danger btn-lg rounded-pill fw-bold" onclick="alertGuest()"><i class="fa-solid fa-heart"></i></button>
                            <script>function alertGuest() { alert('Eits, harus Login dulu bos!'); window.location.href = 'login.php'; }</script>
                        <?php endif; ?>
                    </div>

                    <h5 class="fw-bold mb-3">Price History (12 Bulan Terakhir)</h5>
                    <div class="card border-0 shadow-sm p-3 rounded-4">
                        <div style="height: 200px; width: 100%;">
                            <canvas id="priceChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pb-0 mt-2">
                    <h5 class="modal-title fw-bold">Checkout Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <form action="proses_checkout.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="id_produk" value="<?= $produk['id_produk']; ?>">
                        <input type="hidden" name="harga_beli" id="inputHargaBeli" value="<?= $produk['harga_lowest_ask']; ?>">
                        <input type="hidden" name="kurir" value="JNT">
                        <input type="hidden" name="ongkir" id="inputOngkir" value="0">
                        <input type="hidden" name="total_tagihan" id="inputTotalTagihan" value="<?= $produk['harga_lowest_ask']; ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Barang yang dibeli</label>
                            <input type="text" class="form-control bg-light border-0 fw-bold" value="<?= $produk['nama_produk']; ?>" readonly>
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
                            <label class="form-label fw-bold small text-muted">Zona Wilayah Tujuan (Hitung Ongkir Otomatis)</label>
                            <select id="pilihZona" class="form-select bg-light border-0 fw-semibold" onchange="hitungTotalCheckout()" required>
                                <option value="" disabled selected>Pilih zona tujuan pengiriman...</option>
                                <option value="10000">Jabodetabek — Rp 10.000</option>
                                <option value="18000">Pulau Jawa (Luar Jabodetabek) — Rp 18.000</option>
                                <option value="30000">Luar Pulau Jawa — Rp 30.000</option>
                            </select>
                        </div>

                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Harga Diecast:</span>
                                <span class="fw-semibold">Rp <?= number_format($produk['harga_lowest_ask'], 0, ',', '.'); ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2 pb-2 border-bottom">
                                <span class="text-muted">Ongkir J&T Express:</span>
                                <span id="labelOngkir" class="fw-bold text-primary">Pilih zona dulu</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">Total Bayar:</span>
                                <span id="labelTotal" class="fs-5 fw-bold text-success">Rp <?= number_format($produk['harga_lowest_ask'], 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark w-100 rounded-pill py-3 fw-bold">
                            <i class="fa-solid fa-qrcode me-2"></i> Checkout & Bayar QRIS Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bidModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header border-bottom-0 pb-0">
            <h5 class="modal-title fw-bold">Buat Penawaran (Make Offer)</h5>
            <button type="button" class="btn-close" id="closeBidModal" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            <p class="text-muted small">Tawaran lu bakal langsung dikirim ke admin lewat Live Chat. Pastiin angka nego lu wajar biar langsung di-acc!</p>
            
            <div class="mb-4">
                <label class="form-label fw-bold">Nominal Tawaran (IDR)</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-light border-end-0 fw-bold">Rp</span>
                    <input type="number" class="form-control bg-light border-start-0" id="angkaNego" placeholder="Contoh: 1150000">
                </div>
            </div>
            
            <button class="btn btn-dark w-100 rounded-pill py-2 fw-bold" onclick="kirimTawaran()">Kirim Penawaran ke Admin</button>
          </div>
        </div>
      </div>
    </div>

    <button class="chat-btn" onclick="toggleChat()"><i class="fa-solid fa-comment-dots"></i></button>

    <div class="chat-box" id="chatBox">
        <div class="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div class="bg-success rounded-circle" style="width: 10px; height: 10px;"></div>
                <h6 class="mb-0 fw-bold">Admin System</h6>
            </div>
            <button class="btn-close btn-close-white" style="font-size: 0.8rem;" onclick="toggleChat()"></button>
        </div>
        <div class="chat-body" id="chatBody"></div>
        <div class="chat-footer">
            <input type="text" id="chatInput" class="form-control rounded-pill bg-light border-0" placeholder="Ketik pesan..." onkeypress="cekEnter(event)">
            <button class="btn btn-dark rounded-circle px-3" onclick="kirimPesanSingkat()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx = document.getElementById('priceChart').getContext('2d');
        new Chart(ctx, { 
            type: '<?= $produk['tipe_grafik']; ?>', 
            data: { 
                labels: <?= $produk['grafik_tahun'] ?? "['2026']"; ?>, 
                datasets: [{ 
                    label: 'Harga (Rp)', 
                    data: <?= $produk['grafik_harga'] ?? "[0]"; ?>, 
                    borderColor: '#a855f7', 
                    backgroundColor: 'rgba(168, 85, 247, 0.4)', 
                    fill: true, 
                    tension: 0.4,
                    borderRadius: 4
                }] 
            }, 
            options: { 
                maintainAspectRatio: false, 
                responsive: true,
                plugins: { legend: { display: false } }, 
                scales: { 
                    y: { 
                        ticks: { 
                            callback: function(v) { return 'Rp ' + (v/1000) + 'k'; } 
                        } 
                    } 
                } 
            }
        });

        function toggleChat() { 
            document.getElementById('chatBox').classList.toggle('show'); 
            loadChat(); // Panggil chat pas box dibuka
        }

        // ==========================================
        // FITUR CHAT REAL-TIME KE DATABASE
        // ==========================================

        // Auto-load chat setiap 2 detik
        setInterval(loadChat, 2000);

        function loadChat() {
            // Narik data dari fetch_chat.php
            fetch('fetch_chat.php')
            .then(response => response.text())
            .then(data => {
                const chatBody = document.getElementById('chatBody');
                // Cek kalau ada chat baru aja kita scroll ke bawah
                if(chatBody.innerHTML !== data && data.trim() !== '') {
                    chatBody.innerHTML = data;
                    chatBody.scrollTop = chatBody.scrollHeight;
                }
            })
            .catch(error => console.error('Error fetching chat:', error));
        }

        function kirimPesanSingkat() {
            const input = document.getElementById('chatInput');
            if(input.value.trim() === '') return;

            const formData = new FormData();
            formData.append('message', input.value);

            // Nembak data ke send_chat.php
            fetch('send_chat.php', { method: 'POST', body: formData })
            .then(() => {
                input.value = '';
                loadChat(); // Refresh chat langsung setelah kirim
            });
        }
        
        function cekEnter(e) { if (e.key === "Enter") kirimPesanSingkat(); }

        function kirimTawaran() {
            const angkaInput = document.getElementById('angkaNego').value;
            const namaProduk = document.getElementById('namaProduk').innerText;
            const idProduk = "<?= $produk['id_produk']; ?>";
            
            if(!angkaInput) { alert("Masukin harga penawaran lu dulu bos!"); return; }

            const formData = new FormData();
            formData.append('id_produk', idProduk);
            formData.append('nilai_bid', angkaInput);
            formData.append('nama_produk', namaProduk);

            // Nembak data nego ke proses_bid.php via API Fetch
            fetch('proses_bid.php', { method: 'POST', body: formData })
            .then(response => response.text())
            .then(res => {
                if(res.trim() === "success") {
                    document.getElementById('closeBidModal').click();
                    document.getElementById('chatBox').classList.add('show');
                    document.getElementById('angkaNego').value = '';
                    loadChat(); // Refresh chat biar teks tawarannya langsung nongol
                } else {
                    alert("Sistem Error: " + res);
                }
            });
        }

    function hitungTotalCheckout() {
            const hargaBeli = parseInt(document.getElementById('inputHargaBeli').value) || 0;
            const ongkir = parseInt(document.getElementById('pilihZona').value) || 0;
            const total = hargaBeli + ongkir;

            document.getElementById('inputOngkir').value = ongkir;
            document.getElementById('inputTotalTagihan').value = total;

            document.getElementById('labelOngkir').innerText = 'Rp ' + ongkir.toLocaleString('id-ID');
            document.getElementById('labelTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
        }    
    </script>
</body>
</html>