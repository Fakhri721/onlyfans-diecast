<?php
require 'koneksi.php';

// Ini password baru yang bakal dipakai buat Admin & Gudang
$password_baru = 'admin123'; 

// Sistem PHP ngebungkus passwordnya pakai enkripsi Bcrypt
$password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

// Eksekusi update ke database khusus buat role admin dan gudang
$update = mysqli_query($koneksi, "UPDATE users SET password = '$password_hash' WHERE role IN ('admin', 'gudang')");

if ($update) {
    echo "<h1>MANTAP CUY!</h1>";
    echo "Password akun Admin dan Gudang lu udah berhasil di-reset dan di-enkripsi.<br>";
    echo "Sekarang lu coba login pakai email admin/gudang dan password: <b>" . $password_baru . "</b>";
} else {
    echo "Waduh, gagal nih: " . mysqli_error($koneksi);
}
?>