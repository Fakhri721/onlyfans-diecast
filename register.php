<?php
require 'koneksi.php'; // Pastikan file koneksi.php sudah benar

// LOGIKA PROSES PENDAFTARAN
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi_password'];

    // Cek apakah password cocok
    if ($password !== $konfirmasi) {
        echo "<script>alert('Password tidak cocok!');</script>";
    } else {
        // Enkripsi password biar aman
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Simpan ke database (Default role: 'member')
        $query = "INSERT INTO users (nama_lengkap, email, password, role) VALUES ('$nama', '$email', '$password_hash', 'member')";
        
        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Daftar Berhasil! Silakan Login.'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Gagal daftar: " . mysqli_error($koneksi) . "');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Only Fans Diecast - Daftar Akun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, sans-serif; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .neon-text { background: linear-gradient(90deg, #a855f7, #06b6d4); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: bold; }
        .login-card { background: #fff; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.05); overflow: hidden; width: 100%; max-width: 900px; display: flex; min-height: 550px; }
        .login-left { background: #111827; color: white; padding: 50px; width: 45%; display: flex; flex-direction: column; justify-content: center; }
        .login-right { padding: 40px 60px; width: 55%; display: flex; flex-direction: column; justify-content: center; }
        .form-control { border-radius: 12px; padding: 12px 20px; background-color: #f8f9fa; border: 1px solid #e5e5e5; }
        .btn-login { background: #111827; color: white; border-radius: 50px; padding: 14px; font-weight: bold; border: none; transition: 0.3s; }
        .btn-login:hover { background: #000; transform: translateY(-2px); }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-left">
            <h2 class="neon-text mb-1">ONLY FANS</h2>
            <h3 class="fw-bold mb-4">DIECAST</h3>
            <h5 class="fw-bold text-white mb-2">Mulai Koleksi Hari Ini.</h5>
            <p class="text-light opacity-75">Daftar sekarang untuk dapatkan akses penuh ke market Hot Wheels eksklusif.</p>
        </div>

        <div class="login-right">
            <h4 class="fw-bold mb-1">Buat Akun Baru</h4>
            <p class="text-muted small mb-4">Isi data diri lu dengan benar di bawah ini.</p>

            <form action="register.php" method="POST">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Ketik nama lu..." required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ulangi Password</label>
                        <input type="password" name="konfirmasi_password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="btn-login w-100">Daftar Sekarang <i class="fa-solid fa-user-plus"></i></button>
            </form>

            <div class="text-center mt-4">
                <span class="text-muted small">Udah punya akun? <a href="login.php" class="text-dark fw-bold text-decoration-none">Login di sini</a></span>
            </div>
        </div>
    </div>
</body>
</html>