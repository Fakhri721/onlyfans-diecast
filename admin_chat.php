<?php
session_start();
require 'koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['is_logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Tangkap ID member yang lagi mau di-chat (kalau ada)
$active_user = isset($_GET['user_id']) ? mysqli_real_escape_string($koneksi, $_GET['user_id']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Pesan - Admin Command Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; height: 100vh; overflow: hidden; }
        .chat-container { height: calc(100vh - 100px); background: white; border-radius: 20px; border: 1px solid #e9ecef; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .contact-list { height: 100%; overflow-y: auto; border-right: 1px solid #e9ecef; background: #fdfdfd; }
        .contact-item { padding: 20px; border-bottom: 1px solid #e9ecef; display: block; text-decoration: none; color: #333; transition: 0.2s; }
        .contact-item:hover, .contact-item.active { background: #f1f3f5; }
        .chat-area { height: 100%; display: flex; flex-direction: column; background: #f4f6f9; }
        .chat-history { flex-grow: 1; padding: 20px; overflow-y: auto; }
        .chat-input-area { padding: 20px; background: white; border-top: 1px solid #e9ecef; }
    </style>
</head>
<body class="p-4">

    <div class="container-fluid h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-comments me-2 text-primary"></i> Pusat Pesan Admin</h4>
            <a href="admin_transaksi.php" class="btn btn-outline-dark rounded-pill fw-bold"><i class="fa-solid fa-arrow-left me-2"></i> Balik ke Dashboard</a>
        </div>

        <div class="row chat-container mx-0">
            <div class="col-md-4 px-0 contact-list">
                <div class="p-3 bg-white border-bottom fw-bold text-muted">Daftar Obrolan</div>
                
                <?php
                $admin_id = $_SESSION['id_user']; // Ambil ID Admin yang lagi login
                $q_contacts = mysqli_query($koneksi, "
                    SELECT DISTINCT u.id_user, u.nama_lengkap 
                    FROM users u 
                    JOIN chats c ON (u.id_user = c.sender_id OR u.id_user = c.receiver_id) 
                    WHERE u.id_user != '$admin_id'
                ");

                if(mysqli_num_rows($q_contacts) > 0) {
                    while($c = mysqli_fetch_assoc($q_contacts)) {
                        $is_active = ($active_user == $c['id_user']) ? 'active' : '';
                        echo "<a href='admin_chat.php?user_id={$c['id_user']}' class='contact-item $is_active'>
                                <div class='fw-bold'>{$c['nama_lengkap']}</div>
                                <small class='text-muted'>Klik untuk melihat pesan</small>
                              </a>";
                    }
                } else {
                    echo "<div class='p-4 text-center text-muted small'>Belum ada pesan masuk.</div>";
                }
                ?>
            </div>

            <div class="col-md-8 px-0 chat-area">
                <?php if($active_user) : ?>
                    <div class="p-3 bg-white border-bottom fw-bold">
                        <i class="fa-solid fa-circle text-success me-2" style="font-size: 10px;"></i>
                        Room Chat ID Member: <?= $active_user; ?>
                    </div>
                    
                    <div class="chat-history" id="chatBody">
                        </div>

                    <div class="chat-input-area d-flex gap-2">
                        <input type="hidden" id="receiverId" value="<?= $active_user; ?>">
                        <input type="text" id="chatInput" class="form-control rounded-pill bg-light" placeholder="Ketik balasan buat member ini..." onkeypress="cekEnter(event)">
                        <button class="btn btn-primary rounded-circle px-3" onclick="kirimPesanAdmin()"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>

                <?php else : ?>
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted flex-column">
                        <i class="fa-regular fa-comments mb-3" style="font-size: 50px; opacity: 0.5;"></i>
                        <h5>Pilih obrolan di sebelah kiri untuk mulai membalas</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Kalo ada active_user, jalanin JS live chat-nya
        <?php if($active_user) : ?>
            setInterval(loadChat, 2000); // Tarik chat tiap 2 detik

            function loadChat() {
                const partnerId = document.getElementById('receiverId').value;
                fetch(`fetch_chat.php?partner_id=${partnerId}`)
                .then(response => response.text())
                .then(data => {
                    const chatBody = document.getElementById('chatBody');
                    if(chatBody.innerHTML !== data && data.trim() !== '') {
                        chatBody.innerHTML = data;
                        chatBody.scrollTop = chatBody.scrollHeight;
                    }
                });
            }

            function kirimPesanAdmin() {
                const input = document.getElementById('chatInput');
                const receiverId = document.getElementById('receiverId').value;
                
                if(input.value.trim() === '') return;

                const formData = new FormData();
                formData.append('message', input.value);
                formData.append('receiver_id', receiverId); // Ngasih tau mau kirim ke siapa

                fetch('send_chat.php', { method: 'POST', body: formData })
                .then(() => {
                    input.value = '';
                    loadChat();
                });
            }

            function cekEnter(e) { if (e.key === "Enter") kirimPesanAdmin(); }
            
            // Load pertama kali pas halaman kebuka
            loadChat();
        <?php endif; ?>
    </script>
</body>
</html>