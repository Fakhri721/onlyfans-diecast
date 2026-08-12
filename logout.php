<?php
// Mulai sesi buat ngebaca KTP/Sesi lu saat ini
session_start();

// Kosongin semua data sesi yang ada (nama, id, role, dll)
session_unset();

// Hancurkan sesinya secara total biar bener-bener log out
session_destroy();

// Otomatis lempar lu balik ke halaman login
header("Location: login.php");
exit;
?>