<?php
session_start();
require 'koneksi.php'; // Panggil database

// 1. Tangkap kata kunci pencarian & kategori dari URL (Kalau ada)
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';

// 2. Siapkan pondasi Query SQL-nya
$sql = "SELECT * FROM products WHERE 1=1";

// 3. Modifikasi Query kalau user lagi nyari nama mobil
if ($search != '') {
    $sql .= " AND nama_produk LIKE '%$search%'";
}

// 4. Modifikasi Query kalau user ngeklik pil kategori
if ($kategori != '') {
    $sql .= " AND kategori = '$kategori'";
}

// Eksekusi Query ke Database
$query_products = mysqli_query($koneksi, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Only Fans Diecast - Market</title>
    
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
        .ticker { background-color: #ffffff; border-bottom: 1px solid #e5e5e5; padding: 8px 30px; font-size: 14px; font-weight: 500; }
        .top-header { padding: 15px 30px; background: #fff; border-bottom: 1px solid #e5e5e5; }
        .price-up { color: #16a34a; }
        .price-down { color: #dc2626; }
        
        /* ===== PRODUCT CARD STYLING ===== */
        .product-card { transition: transform 0.2s ease, box-shadow 0.2s ease; text-decoration: none; color: inherit; display: block; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; border-color: #06b6d4 !important; }
        .card-img-top { height: 160px; object-fit: contain; padding: 10px; background-color: #f8f9fa; border-radius: 8px; }

        .category-pill { display: inline-block; background: #ffffff; border: 1px solid #e5e5e5; border-radius: 50px; padding: 8px 20px; font-weight: 600; text-decoration: none; color: #212529; cursor: pointer; transition: 0.3s; white-space: nowrap; }
        .category-pill:hover { background: #f0f0f0; border-color: #a855f7; }
        .category-pill.active { background: #212529; color: #ffffff; border-color: #212529; }
        
        /* ===== CHAT WIDGET ===== */
        .chat-btn { position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; border-radius: 50%; background: #212529; color: white; display: flex; align-items: center; justify-content: center; font-size: 24px; cursor: pointer; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: 0.3s; z-index: 1050; border: none; }
        .chat-btn:hover { transform: scale(1.1); background: #000; }
        .chat-box { position: fixed; bottom: 100px; right: 30px; width: 350px; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); z-index: 1050; display: none; overflow: hidden; border: 1px solid #e5e5e5; flex-direction: column; }
        .chat-box.show { display: flex; }
        .chat-header { background: #212529; color: white; padding: 15px; display: flex; justify-content: space-between; align-items: center; }
        .chat-body { height: 350px; padding: 15px; overflow-y: auto; background-color: #f8f9fa; }
        .sidebar::-webkit-scrollbar { display: none; }
        .chat-footer { padding: 10px; border-top: 1px solid #e5e5e5; background: #fff; display: flex; gap: 10px; }
    </style>
</head>
<body>

    <div class="sidebar overflow-y-auto" style="padding-bottom: 80px;">
        <div class="text-center mb-5 px-3">
            <h5 class="neon-text mb-0">ONLYFANS</h5>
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
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') : ?>
            <hr class="mx-3 my-2 text-muted">
            <div class="px-4 mb-2 mt-3 text-info small fw-bold">ADMIN AREA</div>
            <a href="admin_transaksi.php" class="sidebar-link text-info">
                <i class="fa-solid fa-user-shield"></i> Dashboard Admin
            </a>
        <?php endif; ?>
        
        <hr class="mx-3 my-4 text-muted">
        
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
                🔥 RLC Skyline R34: <span class="price-up">IDR 3.200.000</span> &nbsp;&nbsp; | &nbsp;&nbsp; 
                ⚡ STH Acura NSX: <span class="price-down">IDR 1.000.000</span> &nbsp;&nbsp; | &nbsp;&nbsp; 
                ⭐ Supra MK4: <span class="price-up">IDR 150.000</span>
            </marquee>
        </div>

        <div class="top-header d-flex justify-content-between align-items-center">
            <h4 class="fw-bold mb-0">Marketplace</h4>
            
            <form action="index.php" method="GET" class="d-flex w-50 mx-4">
                <?php if($kategori != '') : ?>
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori); ?>">
                <?php endif; ?>
                
                <input class="form-control rounded-pill bg-light border-0 px-4" type="search" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Ketik lalu Enter buat cari mobil impian lu...">
                <button type="submit" class="d-none"></button> 
            </form>

            <div class="d-flex gap-2 align-items-center">
                <?php if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) : ?>
                    <span class="small fw-bold text-muted me-2">Halo, <?= explode(' ', trim($_SESSION['nama_lengkap']))[0]; ?>!</span>
                    <div class="bg-light rounded-circle p-2" style="cursor:pointer" title="Notifikasi">
                        <i class="fa-solid fa-bell text-dark"></i>
                    </div>
                <?php else : ?>
                    <a href="login.php" class="btn btn-outline-dark rounded-pill px-4 fw-bold">Login</a>
                    <a href="register.php" class="btn btn-dark rounded-pill px-4 fw-bold">Daftar</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="p-4">
            <div id="promoBanner" class="carousel slide mb-5 shadow-sm rounded-4 overflow-hidden" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <div class="d-flex align-items-center justify-content-center bg-dark text-white" style="height: 200px; background: linear-gradient(45deg, #0b0e11, #1a1a2e);">
                            <div class="text-center">
                                <h2 class="neon-text mb-2">HOTWHEELS CONVENTION EXCLUSIVE</h2>
                                <p class="lead mb-0">Drop terbaru minggu ini. Jangan sampai kehabisan!</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold mb-3">Kategori Populer</h6>
            
            <div class="d-flex gap-3 mb-5 overflow-auto pb-2">
                <a href="index.php" class="category-pill shadow-sm <?= ($kategori == '') ? 'active' : '' ?>">Semua Koleksi</a>
                
                <a href="index.php?kategori=Convention Series" class="category-pill shadow-sm <?= ($kategori == 'Convention Series') ? 'active' : '' ?>">🎉 Convention Series</a>
                
                <a href="index.php?kategori=Red Line Club" class="category-pill shadow-sm <?= ($kategori == 'Red Line Club') ? 'active' : '' ?>">🔥 Red Line Club</a>
                
                <a href="index.php?kategori=Super Treasure Hunt" class="category-pill shadow-sm <?= ($kategori == 'Super Treasure Hunt') ? 'active' : '' ?>">✨ Super Treasure Hunt</a>
                
                <a href="index.php?kategori=Silver Series" class="category-pill shadow-sm <?= ($kategori == 'Silver Series') ? 'active' : '' ?>">🏎️ Silver Series</a>
            </div>

            <div class="d-flex justify-content-between align-items-end mb-3">
                <h5 class="fw-bold mb-0">
                    <?php 
                        if($search != '') echo "Hasil pencarian: '$search'";
                        elseif($kategori != '') echo "Kategori: $kategori";
                        else echo "Trending di Market"; 
                    ?>
                </h5>
            </div>
            
            <div class="row row-cols-2 row-cols-md-4 g-4 mb-5">
                
                <?php if(mysqli_num_rows($query_products) > 0) : ?>
                    <?php while($row = mysqli_fetch_assoc($query_products)) : ?>
                        <div class="col">
                            <a href="detail.php?id=<?= $row['id_produk']; ?>" class="card border-0 shadow-sm rounded-4 product-card h-100 p-3">
                                <img src="img/<?= $row['gambar']; ?>" class="card-img-top rounded-3 mb-3" alt="<?= $row['nama_produk']; ?>">
                                <div class="card-body p-0">
                                    <h6 class="fw-bold text-truncate"><?= $row['nama_produk']; ?></h6>
                                    <small class="text-muted d-block mb-2"><?= $row['kategori']; ?></small>
                                    <div class="mt-auto">
                                        <span class="d-block text-muted" style="font-size: 0.75rem;">Lowest Ask</span>
                                        <span class="fw-bold fs-5 text-dark">IDR <?= number_format($row['harga_lowest_ask'], 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else : ?>
                    <div class="col-12 text-center py-5">
                        <i class="fa-solid fa-car-burst text-muted mb-3" style="font-size: 50px;"></i>
                        <h5 class="fw-bold">Wah, mobilnya nggak ketemu nih bos!</h5>
                        <p class="text-muted">Coba ketik kata kunci lain atau pilih kategori Semua Koleksi.</p>
                        <a href="index.php" class="btn btn-outline-dark rounded-pill px-4 mt-2">Reset Pencarian</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <button class="chat-btn" onclick="toggleChat()"><i class="fa-solid fa-comment-dots"></i></button>

    <div class="chat-box" id="chatBox">
        <div class="chat-header">
            <div class="d-flex align-items-center gap-2">
                <div class="bg-success rounded-circle" style="width: 10px; height: 10px; box-shadow: 0 0 5px #198754;"></div>
                <h6 class="mb-0 fw-bold">Admin System</h6>
            </div>
            <button class="btn-close btn-close-white" style="font-size: 0.8rem;" onclick="toggleChat()"></button>
        </div>
        <div class="chat-body" id="chatBody">
            <div class="mb-3 w-75">
                <div class="bg-white p-2 rounded-3 shadow-sm text-dark" style="font-size: 0.9rem; border: 1px solid #e5e5e5;">
                    Halo! Ada seri Hot Wheels tertentu yang lagi lu cari? Chat gue langsung aja ya 🚗💨
                </div>
                <small class="text-muted" style="font-size: 0.7rem;">System • Online</small>
            </div>
        </div>
        <div class="chat-footer">
            <input type="text" id="chatInput" class="form-control rounded-pill bg-light border-0" placeholder="Ketik pesan..." onkeypress="cekEnter(event)">
            <button class="btn btn-dark rounded-circle px-3" onclick="kirimPesan()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // FITUR CHAT REAL-TIME
        function toggleChat() { 
            document.getElementById('chatBox').classList.toggle('show'); 
            loadChat(); 
        }

        setInterval(loadChat, 2000);

        function loadChat() {
            fetch('fetch_chat.php')
            .then(response => response.text())
            .then(data => {
                const chatBody = document.getElementById('chatBody');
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

            fetch('send_chat.php', { method: 'POST', body: formData })
            .then(() => {
                input.value = '';
                loadChat(); 
            });
        }
        function cekEnter(e) { if (e.key === "Enter") kirimPesanSingkat(); }
    </script>
</body>
</html>