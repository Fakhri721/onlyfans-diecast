<?php
// Deklarasi variabel untuk koneksi lokal (XAMPP)
$host       = "localhost"; 
$user       = "root";      
$password   = "";          
$db_name    = "onlyfans_diecast"; 

// Tambahin variabel port khusus sesuai yang ada di XAMPP lu
$port       = 3307; 

// Proses pembuatan koneksi menggunakan fungsi mysqli (tambahkan $port di akhir)
$koneksi = mysqli_connect($host, $user, $password, $db_name, $port);

// Cek apakah koneksi berhasil atau gagal
if (!$koneksi) {
    die("Aduh, koneksi ke database gagal bos: " . mysqli_connect_error());
}

// Hapus tanda // di bawah ini buat ngetes koneksi
//echo "Mantap, koneksi database Only Fans Diecast berhasil pakai port 3307!";
?>