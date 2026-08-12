<?php
session_start();
require 'koneksi.php';

// Proteksi akses khusus admin
if (!isset($_SESSION['is_logged_in']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.close();</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Onlyfans Diecast</title>
    <style>
        /* =========================================
           CSS PREMIUM UNTUK PRINT & PDF
           ========================================= */
        
        /* Reset & Base Setting */
        * { box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; 
            color: #2b2b2b; 
            font-size: 13px; 
            line-height: 1.5; 
            margin: 0; 
            background-color: #fff;
        }

        /* Container Print Margin */
        .print-container {
            max-width: 100%;
            padding: 30px 40px;
        }

        /* Header / Kop Surat Premium */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 3px solid #1a252f;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .company-info h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 900;
            color: #1a252f;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .company-info p { margin: 5px 0 0; color: #555; font-size: 12px; }
        .document-title { text-align: right; }
        .document-title h2 { 
            margin: 0; 
            font-size: 20px; 
            color: #e74c3c; 
            text-transform: uppercase; 
            font-weight: 800;
        }
        .document-title p { margin: 5px 0 0; font-size: 12px; font-weight: bold; color: #7f8c8d; }

        /* Tabel Premium */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 30px; 
        }
        th, td { 
            padding: 12px 15px; 
            border-bottom: 1px solid #e0e6ed; 
        }
        th { 
            background-color: #1a252f; 
            color: #ffffff; 
            font-weight: 600; 
            text-transform: uppercase; 
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        
        /* Efek selang-seling (Zebra) */
        tbody tr:nth-child(even) td { background-color: #f8fafc; }
        
        /* Styling Khusus Baris Rekap */
        .row-month-header td { 
            background-color: #e2e8f0 !important; 
            font-weight: bold; 
            color: #1e293b;
            border-top: 2px solid #cbd5e1;
            font-size: 13px;
        }
        .row-grand-total td { 
            background-color: #1a252f !important; 
            color: #ffffff; 
            font-weight: bold; 
            font-size: 14px; 
            border-top: 3px solid #0f172a;
        }

        /* Alignment Helpers */
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }

        /* Area Tanda Tangan */
        .signature-area {
            float: right;
            width: 250px;
            text-align: center;
            margin-top: 40px;
            font-size: 13px;
        }
        .signature-area .sign-space { height: 80px; }
        .signature-area .sign-name { font-weight: bold; text-decoration: underline; text-transform: uppercase; }

        /* =========================================
           PENGATURAN KHUSUS BROWSER SAAT DI-PRINT
           ========================================= */
        @media print {
            /* Memaksa browser nge-print warna background (merah, hitam, abu-abu) */
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            
            /* Menghilangkan tombol cetak manual */
            .no-print { display: none !important; }
            
            /* Menghilangkan Header (URL) dan Footer (Page Number) bawaan browser */
            @page { margin: 0; size: A4; }
            
            /* Memberikan margin aman untuk konten agar tidak mepet ujung kertas */
            .print-container { padding: 2cm; }
        }
    </style>
</head>
<body>

    <!-- Tombol manual jika dialog print ter-cancel -->
    <div class="no-print" style="background: #f1f5f9; padding: 15px; text-align: right; border-bottom: 1px solid #e2e8f0;">
        <button onclick="window.print()" style="padding: 10px 20px; background-color: #e74c3c; color: white; border: none; font-weight: bold; cursor: pointer; border-radius: 5px; font-family: inherit; font-size: 14px; box-shadow: 0 4px 6px rgba(231, 76, 60, 0.2);">
            <i class="fa-solid fa-print"></i> Simpan ke PDF Sekarang
        </button>
        <p style="margin: 5px 0 0 0; font-size: 12px; color: #64748b;">*Pastikan opsi <b>"Background graphics"</b> atau <b>"Warna Latar"</b> dicentang pada dialog print browser.</p>
    </div>

    <div class="print-container">
        <!-- Kop Surat Premium -->
        <div class="report-header">
            <div class="company-info">
                <h1>ONLYFANS DIECAST</h1>
                <p>Jl. Swatantra 1 No. 42, Jatiasih<br>Kota Bekasi, Jawa Barat</p>
            </div>
            <div class="document-title">
                <h2>Laporan Keuangan</h2>
                <p>DICETAK: <?= date('d M Y, H:i'); ?> WIB</p>
            </div>
        </div>

        <!-- Tabel Laporan -->
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 15%;">Tanggal</th>
                    <th class="text-start" style="width: 45%;">Nama Koleksi Barang</th>
                    <th class="text-center" style="width: 20%;">Pembeli</th>
                    <th class="text-end" style="width: 20%;">Pendapatan Bersih</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Query penarikan data yang sudah di-filter ongkir
                $query_rekap_detail = mysqli_query($koneksi, "
                    SELECT 
                        t.tanggal_transaksi,
                        t.total_tagihan,
                        IFNULL(t.ongkir, 0) as ongkir,
                        u.nama_lengkap,
                        p.nama_produk,
                        DATE_FORMAT(t.tanggal_transaksi, '%Y-%m') as periode,
                        MONTHNAME(t.tanggal_transaksi) as nama_bulan,
                        YEAR(t.tanggal_transaksi) as tahun
                    FROM transactions t 
                    JOIN users u ON t.id_user = u.id_user 
                    JOIN products p ON t.id_produk = p.id_produk
                    WHERE t.status = 'Selesai' 
                    ORDER BY t.tanggal_transaksi ASC
                ");

                $current_month = "";
                $bulan_indo = [
                    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
                    'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli',
                    'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober',
                    'November' => 'November', 'December' => 'Desember'
                ];
                
                $grand_total = 0;

                if(mysqli_num_rows($query_rekap_detail) > 0) {
                    while($rekap = mysqli_fetch_assoc($query_rekap_detail)) :
                        $periode_row = $rekap['nama_bulan'] . ' ' . $rekap['tahun'];
                        $nama_bulan_id = $bulan_indo[$rekap['nama_bulan']];
                        
                        // Header Pemisah Bulan Premium
                        if ($current_month != $periode_row) {
                            $current_month = $periode_row;
                            
                            $periode_kunci = $rekap['periode'];
                            $q_total_bulan = mysqli_query($koneksi, "SELECT SUM(total_tagihan - IFNULL(ongkir, 0)) as total FROM transactions WHERE status = 'Selesai' AND DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$periode_kunci'");
                            $total_bulan = mysqli_fetch_assoc($q_total_bulan)['total'] ?? 0;
                            
                            echo "<tr class='row-month-header'>
                                    <td colspan='3' class='text-start'>PERIODE BULAN: " . strtoupper($nama_bulan_id) . " " . $rekap['tahun'] . "</td>
                                    <td class='text-end fw-bold'>Sub-Total: Rp " . number_format($total_bulan, 0, ',', '.') . "</td>
                                  </tr>";
                        }
                        
                        $harga_murni_barang = $rekap['total_tagihan'] - $rekap['ongkir'];
                        $grand_total += $harga_murni_barang;
                ?>
                <tr>
                    <td class="text-center"><?= date('d/m/Y', strtotime($rekap['tanggal_transaksi'])); ?></td>
                    <td class="text-start fw-bold"><?= $rekap['nama_produk']; ?></td>
                    <td class="text-center"><?= $rekap['nama_lengkap']; ?></td>
                    <td class="text-end">Rp <?= number_format($harga_murni_barang, 0, ',', '.'); ?></td>
                </tr>
                <?php 
                    endwhile; 
                ?>
                <!-- Baris Grand Total Keseluruhan -->
                <tr class="row-grand-total">
                    <td colspan="3" class="text-end text-uppercase">Total Pendapatan Bersih Keseluruhan</td>
                    <td class="text-end">Rp <?= number_format($grand_total, 0, ',', '.'); ?></td>
                </tr>
                <?php
                } else {
                    echo "<tr><td colspan='4' class='text-center py-4 text-muted'>Belum ada data transaksi yang selesai direkap.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Area Tanda Tangan -->
        <div class="signature-area">
            <p>Bekasi, <?= date('d F Y'); ?></p>
            <p>Admin Keuangan Operasional,</p>
            <div class="sign-space"></div>
            <p class="sign-name"><?= $_SESSION['nama_lengkap']; ?></p>
        </div>
        
        <div style="clear: both;"></div>
    </div>

    <!-- Script Print Otomatis -->
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500); // Delay dikit biar font & CSS load sempurna
        };
    </script>
</body>
</html>