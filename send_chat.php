<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['is_logged_in']) && isset($_POST['message'])) {
    $sender_id = $_SESSION['id_user'];
    $message = mysqli_real_escape_string($koneksi, $_POST['message']);

    if ($_SESSION['role'] == 'admin') {
        $receiver_id = mysqli_real_escape_string($koneksi, $_POST['receiver_id']);
    } else {
        // Cari ID admin secara otomatis di database
        $q_admin = mysqli_query($koneksi, "SELECT id_user FROM users WHERE role = 'admin' LIMIT 1");
        $receiver_id = mysqli_fetch_assoc($q_admin)['id_user']; 
    }

    mysqli_query($koneksi, "INSERT INTO chats (sender_id, receiver_id, message) VALUES ('$sender_id', '$receiver_id', '$message')");
}
?>