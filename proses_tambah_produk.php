<?php
require 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $kondisi = mysqli_real_escape_string($koneksi, $_POST['kondisi']);
    $skala = mysqli_real_escape_string($koneksi, $_POST['skala']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);

    // Upload Foto
    $nama_file = $_FILES['gambar']['name'];
    $tmp_file = $_FILES['gambar']['tmp_name'];
    $folder_tujuan = "img/"; // Pastikan folder 'img' ada!

    if (move_uploaded_file($tmp_file, $folder_tujuan . $nama_file)) {
        // Simpan ke database
        $query = "INSERT INTO products (nama_produk, kondisi, skala, kategori, harga_lowest_ask, stok, gambar) 
                  VALUES ('$nama', '$kondisi', '$skala', '$kategori', '$harga', '$stok', '$nama_file')";
        
        if (mysqli_query($koneksi, $query)) {
            echo "<script>alert('Barang berhasil ditambah!'); window.location.href='gudang.php';</script>";
        } else {
            echo "Error: " . mysqli_error($koneksi);
        }
    } else {
        echo "<script>alert('Gagal upload gambar!'); window.history.back();</script>";
    }
}
?>