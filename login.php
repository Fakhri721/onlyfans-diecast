<?php
// Wajib ditaruh paling atas buat memulai sesi
session_start();

// Panggil jembatan database
require 'koneksi.php'; 

// Kalau user udah login, ngapain ke halaman login lagi? Langsung lempar ke index
if (isset($_SESSION['is_logged_in'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_transaksi.php");
    } elseif ($_SESSION['role'] == 'gudang') {
        header("Location: gudang.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$error_msg = '';

// Eksekusi ketika tombol "Login" ditekan
if (isset($_POST['btn_login'])) {
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];

    // Cari data user di database berdasarkan email
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");

    // Kalau emailnya ketemu
    if (mysqli_num_rows($query) === 1) {
        $data_user = mysqli_fetch_assoc($query);
        
        // Verifikasi password (ENKRIPSI AMAN)
        if (password_verify($password, $data_user['password'])) {
            
            // Password BENAR! Buat kartu identitas sementara (Session)
            $_SESSION['is_logged_in'] = true;
            $_SESSION['id_user']      = $data_user['id_user'];
            $_SESSION['nama_lengkap'] = $data_user['nama_lengkap'];
            $_SESSION['role']         = $data_user['role'];

            // LOGIKA REDIRECT OTOMATIS BERDASARKAN ROLE
            if ($_SESSION['role'] == 'admin') {
                header("Location: admin_transaksi.php");
            } elseif ($_SESSION['role'] == 'gudang') {
                header("Location: gudang.php");
            } else {
                header("Location: index.php");
            }
            exit;
            
        } else {
            $error_msg = 'Password yang lu masukin salah, bos!';
        }
    } else {
        $error_msg = 'Email belum terdaftar di sistem kita nih!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Only Fans Diecast</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Premium Split Screen & Carousel */
        body {
            background-color: #ffffff;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        .login-container {
            min-height: 100vh;
        }
        
        /* Area Kanan: Form Login */
        .login-form-area {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        .form-wrapper {
            width: 100%;
            max-width: 420px;
        }
        
        /* Typography Brand */
        .brand-text {
            font-weight: 900;
            color: #1a252f;
            letter-spacing: -0.5px;
        }
        .brand-text span {
            background: linear-gradient(90deg, #a855f7, #06b6d4);
            -webkit-background-clip: text; 
            -webkit-text-fill-color: transparent;
        }
        
        /* Styling Input Form */
        .input-group-text {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-right: none;
            color: #94a3b8;
        }
        .form-control {
            padding: 14px 15px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: none;
            font-size: 14px;
        }
        .form-control:focus {
            background-color: #ffffff;
            border-color: #a855f7;
            box-shadow: none;
        }
        .form-control:focus + .input-group-text, 
        .input-group:focus-within .input-group-text {
            background-color: #ffffff;
            border-color: #a855f7;
            color: #a855f7;
        }

        /* Styling Tombol */
        .btn-login {
            background-color: #1a252f;
            color: white;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background-color: #a855f7;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(168, 85, 247, 0.25);
        }
        
        .text-accent {
            color: #a855f7;
            text-decoration: none;
            font-weight: 600;
        }
        .text-accent:hover {
            color: #9333ea;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0 login-container">
        
        <!-- Sisi Kiri: Carousel Visual Interaktif (Slide Otomatis) -->
        <div class="col-lg-6 d-none d-lg-block p-0 position-relative">
            
            <!-- Teks Statis di Atas Carousel (Biar nggak ikut geser) -->
            <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-center text-white p-5" style="z-index: 10; pointer-events: none;">
                <h1 class="display-4 fw-bold mb-3">Koleksi Diecast Impian Lu Ada di Sini.</h1>
                <p class="lead fw-normal" style="opacity: 0.9; max-width: 450px;">
                    Masuk sekarang buat hunting barang langka, ajuin penawaran harga terbaik, dan pantau terus garasi koleksi dari OnlyFans Diecast.
                </p>
            </div>

            <!-- Komponen Carousel Bootstrap -->
            <!-- interval 4000 = gambar ganti tiap 4 detik -->
            <div id="loginCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel" data-bs-pause="false">
                <div class="carousel-inner h-100">
                    
                    <!-- Gambar 1: Tema Biru/Indigo -->
                    <div class="carousel-item active h-100" data-bs-interval="4000">
                        <div class="h-100 w-100" style="background-image: url('https://images.unsplash.com/photo-1581235720704-06d3acfcb36f?q=80&w=1000&auto=format&fit=crop'); background-size: cover; background-position: center;">
                            <!-- Overlay Gradien Biru Gelap -->
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(26,37,47,0.95) 0%, rgba(99,102,241,0.4) 100%);"></div>
                        </div>
                    </div>

                    <!-- Gambar 2: Tema Merah/Racing -->
                    <div class="carousel-item h-100" data-bs-interval="4000">
                        <div class="h-100 w-100" style="background-image: url('https://images.unsplash.com/photo-1583121274602-3e2820c69888?q=80&w=1000&auto=format&fit=crop'); background-size: cover; background-position: center;">
                            <!-- Overlay Gradien Merah Gelap -->
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(30,15,15,0.95) 0%, rgba(220,38,38,0.4) 100%);"></div>
                        </div>
                    </div>

                    <!-- Gambar 3: Tema Emas/Eksklusif -->
                    <div class="carousel-item h-100" data-bs-interval="4000">
                        <div class="h-100 w-100" style="background-image: url('https://images.unsplash.com/photo-1566008885218-90abf9200ddb?q=80&w=1000&auto=format&fit=crop'); background-size: cover; background-position: center;">
                            <!-- Overlay Gradien Hitam ke Emas -->
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(135deg, rgba(20,20,20,0.95) 0%, rgba(217,119,6,0.4) 100%);"></div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- Sisi Kanan: Form Login -->
        <div class="col-lg-6 login-form-area">
            <div class="form-wrapper">
                
                <div class="text-center mb-5">
                    <h2 class="brand-text h1 mb-1">ONLYFANS <span>DIECAST</span></h2>
                    <p class="text-muted">Masuk ke akun lu buat mulai hunting dan nego!</p>
                </div>

                <!-- Alert kalau password/email salah -->
                <?php if($error_msg != '') : ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center" style="font-size: 0.9rem; font-weight: 600;">
                        <i class="fa-solid fa-triangle-exclamation fs-5 me-3"></i> 
                        <div><?= $error_msg; ?></div>
                    </div>
                <?php endif; ?>

                <!-- Form Login -->
                <form action="login.php" method="POST">
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark small">Alamat Email</label>
                        <div class="input-group rounded-3 overflow-hidden">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control shadow-none" placeholder="Masukkan email lu" required>
                        </div>
                    </div>

                    <div class="mb-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark small mb-0">Password</label>
                            <a href="#" class="text-accent small">Lupa Password?</a>
                        </div>
                        <div class="input-group rounded-3 overflow-hidden">
                            <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" name="password" class="form-control shadow-none" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" name="btn_login" class="btn btn-login w-100 mb-4">MASUK SEKARANG</button>

                    <div class="text-center">
                        <p class="text-muted small mb-3">Belum punya akun? <a href="register.php" class="text-accent">Daftar di sini</a></p>
                        <a href="index.php" class="text-muted small text-decoration-none">
                            <i class="fa-solid fa-arrow-left me-1"></i> Lanjut ke Market
                        </a>
                    </div>
                    
                </form>
            </div>
        </div>
        
    </div>
</div>

<!-- Script Bootstrap buat Carousel -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>