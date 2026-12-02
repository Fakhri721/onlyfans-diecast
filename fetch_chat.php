<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['is_logged_in'])) {
    $user_id = $_SESSION['id_user'];

    if ($_SESSION['role'] == 'admin') {
        if(!isset($_GET['partner_id'])) exit;
        $partner_id = mysqli_real_escape_string($koneksi, $_GET['partner_id']);
    } else {
        // Cari ID admin secara otomatis
        $q_admin = mysqli_query($koneksi, "SELECT id_user FROM users WHERE role = 'admin' LIMIT 1");
        $partner_id = mysqli_fetch_assoc($q_admin)['id_user']; 
    }

    $query = mysqli_query($koneksi, "
        SELECT * FROM chats 
        WHERE (sender_id = '$user_id' AND receiver_id = '$partner_id') 
           OR (sender_id = '$partner_id' AND receiver_id = '$user_id') 
        ORDER BY created_at ASC
    ");

    while($row = mysqli_fetch_assoc($query)) {
        $is_sender = ($row['sender_id'] == $user_id);
        $align = $is_sender ? 'ms-auto text-end' : '';
        $bg = $is_sender ? 'bg-primary text-white' : 'bg-white border text-dark';
        $sender_name = $is_sender ? 'Anda' : ($_SESSION['role'] == 'admin' ? 'Kolektor' : 'Only Fans Diecast');

        echo "<div class='mb-3 w-75 $align'>
                <div class='$bg p-2 rounded-3 shadow-sm d-inline-block text-start' style='font-size: 0.9rem;'>{$row['message']}</div>
                <div class='text-muted mt-1' style='font-size: 0.7rem;'>$sender_name</div>
              </div>";
    }
}
?>