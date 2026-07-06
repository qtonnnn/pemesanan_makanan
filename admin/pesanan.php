<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}
include '../config/koneksi.php';

// Fungsi untuk format struk thermal
function generateThermalReceipt($pesanan, $items, $koneksi) {
    $receipt = "";
    
    // Header struk
    $receipt .= str_repeat("=", 42) . "\n";
    $receipt .= "           IMAY EATS\n";
    $receipt .= "      Jl. Kuliner No. 123\n";
    $receipt .= "   Telp: 0812-3456-7890\n";
    $receipt .= str_repeat("=", 42) . "\n";
    
    // Info pesanan
    $receipt .= "No. Nota    : " . $pesanan['kode_pesanan'] . "\n";
    $receipt .= "Tanggal     : " . date('d/m/Y H:i', strtotime($pesanan['created_at'])) . "\n";
    $receipt .= "Kasir       : " . $_SESSION['admin'] . "\n";
    $receipt .= "Pelanggan   : " . $pesanan['nama_pemesan'] . "\n";
    if ($pesanan['jenis_pesanan'] == 'ambil') {
        $receipt .= "Jenis       : Ambil di Tempat\n";
    } else {
        $receipt .= "Jenis       : Pesan Antar\n";
        $receipt .= "Alamat      : " . substr($pesanan['alamat_pengiriman'], 0, 30) . "\n";
    }
    $receipt .= str_repeat("-", 42) . "\n";
    
    // Daftar item
    $receipt .= sprintf(" %-20s %3s %10s\n", "Menu", "Qty", "Subtotal");
    $receipt .= str_repeat("-", 42) . "\n";
    
    $no = 1;
    mysqli_data_seek($items, 0);
    while ($item = mysqli_fetch_assoc($items)) {
        $nama_menu = substr($item['nama_menu'], 0, 18);
        $receipt .= sprintf("%2d. %-18s %3d  Rp%8s\n", 
            $no++, 
            $nama_menu, 
            $item['jumlah'], 
            number_format($item['subtotal'], 0, ',', '.')
        );
    }
    
    $receipt .= str_repeat("-", 42) . "\n";
    
    // Total
    $receipt .= sprintf(" %-27s Rp%10s\n", "Total", number_format($pesanan['total_harga'], 0, ',', '.'));
    
    // Metode pembayaran
    if ($pesanan['metode_pembayaran'] == 'tunai') {
        $uang_tunai_val = !empty($pesanan['uang_tunai']) ? $pesanan['uang_tunai'] : $pesanan['total_harga'];
        $uang_kembalian_val = !empty($pesanan['uang_kembalian']) ? $pesanan['uang_kembalian'] : 0;
        $receipt .= sprintf(" %-27s Rp%10s\n", "Tunai", number_format($uang_tunai_val, 0, ',', '.'));
        $receipt .= sprintf(" %-27s Rp%10s\n", "Kembali", number_format($uang_kembalian_val, 0, ',', '.'));
    } else {
        $receipt .= sprintf(" %-27s %s\n", "Pembayaran", "Transfer");
    }
    
    $receipt .= str_repeat("=", 42) . "\n";
    
    // Status pembayaran
    if ($pesanan['status_pembayaran'] == 'sudah_bayar') {
        $receipt .= "        STATUS: LUNAS\n";
    } else {
        $receipt .= "      STATUS: BELUM LUNAS\n";
    }
    
    $receipt .= str_repeat("=", 42) . "\n";
    
    // Footer
    $receipt .= "\n";
    $receipt .= "   Terima Kasih Atas Kunjungan\n";
    $receipt .= "        Semoga Puas dengan\n";
    $receipt .= "         Pelayanan Kami\n";
    $receipt .= "\n";
    $receipt .= str_repeat("-", 42) . "\n";
    $receipt .= "   Informasi & Kritik:\n";
    $receipt .= "   IG: @imayeats\n";
    $receipt .= str_repeat("=", 42) . "\n";
    $receipt .= "\n\n\n"; // Untuk memotong kertas
    
    return $receipt;
}

// Fungsi untuk generate HTML struk
function generateReceiptHTML($pesanan, $items, $koneksi) {
    $html = '<div class="receipt-paper" id="receipt-to-print" style="font-family: \'Courier New\', monospace; font-size: 11px; line-height: 1.4; color: #000;">';
    
    // Header
    $html .= '<div style="text-align: center;">';
    $html .= '<div style="border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">';
    $html .= '<strong style="font-size: 16px;">IMAY EATS</strong><br>';
    $html .= 'Jl. Kuliner No. 123<br>';
    $html .= 'Telp: 0812-3456-7890';
    $html .= '</div>';
    $html .= '</div>';
    
    // Info pesanan
    $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 11px;">';
    $html .= '<tr><td style="padding: 2px 0;">No. Nota</td><td style="padding: 2px 0;">: ' . $pesanan['kode_pesanan'] . '</td></tr>';
    $html .= '<tr><td style="padding: 2px 0;">Tanggal</td><td style="padding: 2px 0;">: ' . date('d/m/Y H:i', strtotime($pesanan['created_at'])) . '</td></tr>';
    $html .= '<tr><td style="padding: 2px 0;">Kasir</td><td style="padding: 2px 0;">: ' . $_SESSION['admin'] . '</td></tr>';
    $html .= '<tr><td style="padding: 2px 0;">Pelanggan</td><td style="padding: 2px 0;">: ' . $pesanan['nama_pemesan'] . '</td></tr>';
    $html .= '<tr><td style="padding: 2px 0;">Jenis</td><td style="padding: 2px 0;">: ' . ($pesanan['jenis_pesanan'] == 'ambil' ? 'Ambil di Tempat' : 'Pesan Antar') . '</td></tr>';
    if ($pesanan['jenis_pesanan'] == 'pesan_antar' && $pesanan['alamat_pengiriman']) {
        $html .= '<tr><td style="padding: 2px 0;">Alamat</td><td style="padding: 2px 0;">: ' . substr($pesanan['alamat_pengiriman'], 0, 25) . '</td></tr>';
    }
    $html .= '</table>';
    
    $html .= '<div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>';
    
    // Header table items
    $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 11px;">';
    $html .= '<thead>';
    $html .= '<tr style="border-bottom: 1px dashed #000;">';
    $html .= '<th style="text-align: left; padding: 3px 0;">Menu</th>';
    $html .= '<th style="text-align: center; padding: 3px 0;">Qty</th>';
    $html .= '<th style="text-align: right; padding: 3px 0;">Harga</th>';
    $html .= '<th style="text-align: right; padding: 3px 0;">Subtotal</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody style="border-bottom: 1px dashed #000;">';
    
    mysqli_data_seek($items, 0);
    $no = 1;
    while ($item = mysqli_fetch_assoc($items)) {
        $html .= '<tr>';
        $html .= '<td style="padding: 2px 0;">' . $no . '. ' . substr($item['nama_menu'], 0, 15) . '</td>';
        $html .= '<td style="text-align: center; padding: 2px 0;">' . $item['jumlah'] . '</td>';
        $html .= '<td style="text-align: right; padding: 2px 0;">' . number_format($item['harga_satuan'], 0, ',', '.') . '</td>';
        $html .= '<td style="text-align: right; padding: 2px 0;">' . number_format($item['subtotal'], 0, ',', '.') . '</td>';
        $html .= '</tr>';
        $no++;
    }
    
    $html .= '</tbody>';
    $html .= '</table>';
    
    // Total
    $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 4px;">';
    $html .= '<tr>';
    $html .= '<td style="padding: 4px 0; text-align: right;"><strong>TOTAL</strong></td>';
    $html .= '<td style="padding: 4px 0; text-align: right;"><strong>Rp ' . number_format($pesanan['total_harga'], 0, ',', '.') . '</strong></td>';
    $html .= '</tr>';
    $html .= '</table>';
    
    $html .= '<div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>';
    
    // Pembayaran
    $html .= '<div style="text-align: center;">';
    if ($pesanan['metode_pembayaran'] == 'tunai') {
        $uang_tunai = isset($pesanan['uang_tunai']) ? (float)$pesanan['uang_tunai'] : (float)$pesanan['total_harga'];
        $uang_kembalian = isset($pesanan['uang_kembalian']) ? (float)$pesanan['uang_kembalian'] : 0;
        
        $html .= '<p style="margin: 2px 0;">Tunai : Rp ' . number_format($uang_tunai, 0, ',', '.') . '</p>';
        $html .= '<p style="margin: 2px 0;">Kembali: Rp ' . number_format($uang_kembalian, 0, ',', '.') . '</p>';
    } else {
        $html .= '<p style="margin: 2px 0;">Pembayaran: Transfer</p>';
    }
    
    if ($pesanan['status_pembayaran'] == 'sudah_bayar') {
        $html .= '<p style="margin: 4px 0; font-weight: bold; color: #27ae60;">=== LUNAS ===</p>';
    } else {
        $html .= '<p style="margin: 4px 0; font-weight: bold; color: #e74c3c;">=== BELUM LUNAS ===</p>';
    }
    $html .= '</div>';
    
    $html .= '<div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>';
    
    // Footer
    $html .= '<div style="text-align: center; font-size: 10px;">';
    $html .= '<p style="margin: 4px 0;">Terima Kasih Atas Kunjungan Anda</p>';
    $html .= '<p style="margin: 4px 0;">Semoga Puas dengan Pelayanan Kami</p>';
    $html .= '<p style="margin: 8px 0 4px 0; font-size: 9px;">IG: @imayeats</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    
    return $html;
}

// Update status pesanan
if (isset($_POST['update_status'])) {
    $id_pesanan = $_POST['id_pesanan'];
    $status_baru = $_POST['status'];
    
    // Ambil data lengkap pesanan
    $query = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE id_pesanan='$id_pesanan'");
    $data_pesanan = mysqli_fetch_assoc($query);
    $status_lama = $data_pesanan['status'];
    
    // Update status
    mysqli_query($koneksi, "UPDATE pesanan SET status='$status_baru' WHERE id_pesanan='$id_pesanan'");
    
    // Catat riwayat
    mysqli_query($koneksi, "INSERT INTO riwayat_status (id_pesanan, status_sebelum, status_sesudah) VALUES ('$id_pesanan', '$status_lama', '$status_baru')");
    
    // Jika status menjadi SELESAI, generate struk
    if ($status_baru == 'selesai') {
        // Ambil items untuk struk
        $items_for_receipt = mysqli_query($koneksi, "SELECT d.*, m.nama_menu FROM detail_pesanan d JOIN menu m ON d.id_menu=m.id_menu WHERE d.id_pesanan='$id_pesanan'");
        $receipt_text = generateThermalReceipt($data_pesanan, $items_for_receipt, $koneksi);
        $receipt_html = generateReceiptHTML($data_pesanan, $items_for_receipt, $koneksi);
        
        // Simpan struk ke session untuk ditampilkan
        $_SESSION['receipt_text'] = $receipt_text;
        $_SESSION['receipt_html'] = $receipt_html;
        
        // Redirect ke halaman yang sama dengan parameter cetak
        header('Location: pesanan.php?detail=' . $id_pesanan . '&show_receipt=1');
        exit;
    }
    
    header('Location: pesanan.php?detail=' . $id_pesanan);
    exit;
}

// Update pembayaran
if (isset($_POST['update_pembayaran'])) {
    $id_pesanan = $_POST['id_pesanan'];
    $status_pembayaran = $_POST['status_pembayaran'];
    
    // Ambil data pesanan untuk perhitungan
    $query_pesanan = mysqli_query($koneksi, "SELECT total_harga, metode_pembayaran FROM pesanan WHERE id_pesanan='$id_pesanan'");
    $data_pesanan = mysqli_fetch_assoc($query_pesanan);
    $total_harga = (float)$data_pesanan['total_harga'];
    
    // Jika pembayaran Tunai
    if ($data_pesanan['metode_pembayaran'] == 'tunai') {
        // Cek apakah uang_tunai diinput
        if (isset($_POST['uang_tunai']) && !empty($_POST['uang_tunai'])) {
            $uang_tunai = (float)$_POST['uang_tunai'];
            $uang_kembalian = $uang_tunai - $total_harga;
            if ($uang_kembalian < 0) $uang_kembalian = 0;
            
            // Jika uang tunai >= total harga, otomatis ubah status menjadi sudah_bayar
            if ($uang_tunai >= $total_harga) {
                $status_pembayaran = 'sudah_bayar';
            }
            
            // Update status pembayaran dengan jumlah cash
            mysqli_query($koneksi, "UPDATE pesanan SET status_pembayaran='$status_pembayaran', uang_tunai='$uang_tunai', uang_kembalian='$uang_kembalian' WHERE id_pesanan='$id_pesanan'");
        } else {
            // Update status pembayaran biasa (belum_bayar)
            mysqli_query($koneksi, "UPDATE pesanan SET status_pembayaran='$status_pembayaran' WHERE id_pesanan='$id_pesanan'");
        }
    } else {
        // Update status pembayaran biasa (transfer atau belum_bayar)
        mysqli_query($koneksi, "UPDATE pesanan SET status_pembayaran='$status_pembayaran' WHERE id_pesanan='$id_pesanan'");
    }
    
    header('Location: pesanan.php?detail=' . $id_pesanan);
    exit;
}

// Cetak struk jika ada parameter
if (isset($_GET['print_receipt']) && isset($_SESSION['receipt_text'])) {
    $receipt = $_SESSION['receipt_text'];
    echo "<script>
        var printWindow = window.open('', '_blank');
        printWindow.document.write('<html><head><title>Struk Pesanan</title>');
        printWindow.document.write('<style>body { font-family: monospace; font-size: 12px; width: 300px; margin: 0 auto; } pre { white-space: pre-wrap; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write('<pre>" . addslashes($receipt) . "</pre>');
        printWindow.document.write('<script>window.print(); window.onafterprint = function() { window.close(); }</sc' . 'ript>');
        printWindow.document.write('</body></html>');
        printWindow.document.close();
    </script>";
    
    // Hapus session setelah dicetak
    unset($_SESSION['receipt_text']);
}

// Ambil semua pesanan
$pesanan = mysqli_query($koneksi, "SELECT * FROM pesanan ORDER BY created_at DESC");

// Status text mapping
$status_text = [
    'pesanan_dalam_antrian' => 'Dalam Antrian',
    'pesanan_diproses' => 'Diproses',
    'pesanan_siap_diambil' => 'Siap Diambil',
    'pesanan_diantar' => 'Diantar',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Imay Eats - Kelola Pesanan</title>
    
<!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- html2canvas for screenshot -->
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    
    <style>
        :root {
            --primary: #4a90e2;
            --primary-dark: #3a7bd5;
            --secondary: #2c3e50;
            --accent: #f39c12;
            --light: #f8f9fa;
            --border: #e9ecef;
            --danger: #e74c3c;
            --success: #27ae60;
            --warning: #f1c40f;
            --info: #17a2b8;
            --soft-bg: #f0f7ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: #f5f7fa;
            font-family: 'Quicksand', sans-serif;
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            background: white !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 0.8rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary) !important;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-brand i {
            font-size: 1.8rem;
            color: var(--accent);
        }

        .navbar-text {
            color: var(--secondary);
            font-weight: 500;
            margin-right: 1rem;
        }

        .navbar-text i {
            color: var(--primary);
            margin-right: 5px;
        }

        .btn-logout {
            background: #fee9e7;
            color: var(--danger);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: white;
        }

        /* Sidebar */
        .sidebar {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            height: fit-content;
            position: sticky;
            top: 90px;
        }

        .sidebar-title {
            font-size: 1rem;
            font-weight: 600;
            color: #8a9bb5;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-item {
            margin-bottom: 0.5rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.8rem 1rem;
            color: var(--secondary);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.2s;
            font-weight: 500;
        }

        .sidebar-link i {
            font-size: 1.2rem;
            color: var(--primary);
            width: 24px;
        }

        .sidebar-link:hover {
            background: var(--soft-bg);
            color: var(--primary);
        }

        .sidebar-link.active {
            background: var(--primary);
            color: white;
        }

        .sidebar-link.active i {
            color: white;
        }

        /* Main Content */
        .main-content {
            padding: 1rem 0;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--secondary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-header h2 i {
            color: var(--primary);
            font-size: 2rem;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filter-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: var(--secondary);
        }

        .filter-title i {
            color: var(--primary);
        }

        .filter-badge {
            background: var(--soft-bg);
            color: var(--primary);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .btn-filter {
            background: var(--soft-bg);
            color: var(--primary);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }

        .btn-filter:hover {
            background: var(--primary);
            color: white;
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .admin-table th {
            text-align: left;
            padding: 1rem 1rem;
            color: #8a9bb5;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }

        .admin-table td {
            padding: 1rem 1rem;
            vertical-align: middle;
            color: var(--secondary);
            border-bottom: 1px solid var(--border);
        }

        .admin-table tr:last-child td {
            border-bottom: none;
        }

        .admin-table tr:hover td {
            background: #fcfcfc;
        }

        .order-code {
            font-weight: 700;
            color: var(--primary);
        }

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-pesanan_dalam_antrian { 
            background: #fff3cd; 
            color: #856404;
        }
        .status-pesanan_diproses { 
            background: #d1ecf1; 
            color: #0c5460;
        }
        .status-pesanan_siap_diambil { 
            background: #cce5ff; 
            color: #004085;
        }
        .status-pesanan_diantar { 
            background: #e2e3e5; 
            color: #383d41;
        }
        .status-selesai { 
            background: #d4edda; 
            color: #155724;
        }
        .status-dibatalkan { 
            background: #f8d7da; 
            color: #721c24;
        }

        .payment-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .payment-belum_bayar { 
            background: #f8d7da; 
            color: #721c24;
        }
        .payment-sudah_bayar { 
            background: #d4edda; 
            color: #155724;
        }

        .btn-action {
            padding: 0.4rem 1rem;
            border-radius: 8px;
            background: var(--soft-bg);
            color: var(--primary);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            border: 1px solid var(--border);
        }

        .btn-action:hover {
            background: var(--primary);
            color: white;
        }

        /* Print Button */
        .btn-print {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            text-decoration: none;
            margin-left: 0.5rem;
        }

        .btn-print:hover {
            background: #219a52;
        }

        /* Nota Button */
        .btn-nota {
            background: var(--info);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-nota:hover {
            background: #138496;
            color: white;
        }

        /* Receipt Modal */
        .receipt-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .receipt-modal.show {
            display: flex;
        }

        .receipt-container {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            max-width: 450px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .receipt-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
        }

        .btn-close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--secondary);
        }

        .receipt-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .btn-print-receipt {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            flex: 1;
            cursor: pointer;
        }

        .btn-print-receipt:hover {
            background: var(--primary-dark);
        }

        .btn-download-receipt {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            flex: 1;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-download-receipt:hover {
            background: #219a52;
        }

        /* Receipt Paper Style */
        .receipt-paper {
            background: white;
            padding: 1.5rem;
            border: 1px dashed #ccc;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            width: 100%;
            max-width: 320px;
            margin: 0 auto;
        }

        .receipt-paper h2 {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #000;
        }

        .receipt-paper p {
            margin: 2px 0;
            text-align: center;
        }

        .receipt-divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }

        .receipt-info table {
            width: 100%;
            font-size: 12px;
        }

        .receipt-info td {
            padding: 2px 0;
        }

        .receipt-items table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
        }

        .receipt-items th {
            text-align: left;
            padding: 5px 0;
            border-bottom: 1px dashed #000;
        }

        .receipt-items td {
            padding: 3px 0;
        }

        .receipt-items .text-center {
            text-align: center;
        }

        .receipt-items .text-right {
            text-align: right;
        }

        .receipt-items .total-row {
            border-top: 1px dashed #000;
            font-weight: bold;
        }

        .receipt-payment {
            text-align: center;
            margin: 10px 0;
        }

        .receipt-payment .paid-status {
            color: #27ae60;
            font-weight: bold;
            font-size: 14px;
        }

        .receipt-payment .unpaid-status {
            color: #e74c3c;
            font-weight: bold;
            font-size: 14px;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 10px;
        }

        .receipt-footer .small {
            font-size: 10px;
            color: #666;
        }

        /* Detail Page - Responsive */
        .detail-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            margin-top: 2rem;
            width: 100%;
            overflow-x: hidden;
        }

        .detail-header {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }

        .detail-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            word-break: break-word;
        }

        .detail-header h3 i {
            color: var(--primary);
            flex-shrink: 0;
        }

        .detail-section {
            margin-bottom: 2rem;
        }

        .detail-section h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Responsive Grid */
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.8rem;
            background: #fcfcfc;
            border-radius: 12px;
            padding: 1rem;
        }

        @media (min-width: 640px) {
            .detail-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .detail-item {
            padding: 0.5rem;
            border-bottom: 1px dashed var(--border);
        }

        .detail-item:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-size: 0.8rem;
            color: #8a9bb5;
            margin-bottom: 0.2rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--secondary);
            word-break: break-word;
        }

        /* Items Table */
        .items-table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 1rem;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        .items-table th {
            text-align: left;
            padding: 0.8rem;
            background: var(--soft-bg);
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.85rem;
        }

        .items-table td {
            padding: 0.8rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        /* Update Form */
        .update-form {
            background: var(--soft-bg);
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .form-row {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        @media (min-width: 640px) {
            .form-row {
                flex-direction: row;
                align-items: flex-end;
            }
        }

        .form-group {
            flex: 1;
            width: 100%;
        }

        .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
        }

        .form-select {
            width: 100%;
            padding: 0.6rem 1rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-family: 'Quicksand', sans-serif;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: white;
        }

        .form-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .btn-update {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            width: 100%;
            cursor: pointer;
        }

        @media (min-width: 640px) {
            .btn-update {
                width: auto;
                min-width: 150px;
            }
        }

        .btn-update:hover {
            background: var(--primary-dark);
        }

        /* History Table */
        .history-table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 400px;
        }

        .history-table th {
            text-align: left;
            padding: 0.8rem;
            background: var(--soft-bg);
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.85rem;
        }

        .history-table td {
            padding: 0.8rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.9rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 0.7rem 1.5rem;
            border-radius: 8px;
            background: var(--soft-bg);
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            margin-top: 1rem;
            width: 100%;
        }

        @media (min-width: 640px) {
            .btn-back {
                width: auto;
            }
        }

        .btn-back:hover {
            background: var(--primary);
            color: white;
        }

        /* Footer */
        .footer {
            background: white;
            border-top: 1px solid var(--border);
            padding: 1.5rem 0;
            margin-top: 3rem;
            text-align: center;
            color: #8a9bb5;
            font-size: 0.9rem;
        }

        /* Responsive breakpoints */
        @media (max-width: 992px) {
            .sidebar {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .filter-section {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .detail-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .detail-header h3 {
                font-size: 1.1rem;
            }
            
            .detail-container {
                padding: 1rem;
            }
            
            .receipt-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .navbar-brand {
                font-size: 1.2rem;
            }
            
            .navbar-text {
                display: none;
            }
            
            .btn-logout span {
                display: none;
            }
            
            .btn-logout i {
                margin: 0;
            }
            
            .page-header h2 {
                font-size: 1.4rem;
            }
            
            .filter-badge {
                font-size: 0.8rem;
                padding: 0.2rem 0.8rem;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-egg-fried"></i>
                imay<span style="color: var(--accent)">eats</span>
                <span style="font-size: 0.9rem; background: var(--soft-bg); padding: 0.2rem 1rem; border-radius: 50px; color: var(--primary); margin-left: 1rem;">Admin</span>
            </a>
            <div class="d-flex align-items-center">
                <span class="navbar-text">
                    <i class="bi bi-person-circle"></i>
                    <?php echo $_SESSION['admin']; ?>
                </span>
                <a href="logout.php" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="sidebar">
                    <div class="sidebar-title">Menu Admin</div>
                    <ul class="sidebar-menu">
                        <li class="sidebar-item">
                            <a href="dashboard.php" class="sidebar-link">
                                <i class="bi bi-speedometer2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="menu.php" class="sidebar-link">
                                <i class="bi bi-menu-app"></i>
                                Kelola Menu
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="pesanan.php" class="sidebar-link active">
                                <i class="bi bi-clipboard-check"></i>
                                Kelola Pesanan
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="rekening.php" class="sidebar-link">
                                <i class="bi bi-bank"></i>
                                Rekening
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="main-content">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h2>
                            <i class="bi bi-clipboard-check"></i>
                            Kelola Pesanan
                        </h2>
                    </div>

                    <!-- Alert Messages -->
                    <?php if (isset($_GET['msg'])): ?>
                        <?php if ($_GET['msg'] == 'success_hapus'): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px;">
                                <i class="bi bi-check-circle-fill me-2"></i> Riwayat pesanan berhasil dihapus secara permanen.
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php elseif ($_GET['msg'] == 'error_hapus'): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 12px;">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> Gagal menghapus riwayat pesanan.
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php elseif ($_GET['msg'] == 'error_hapus_status'): ?>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert" style="border-radius: 12px;">
                                <i class="bi bi-exclamation-circle-fill me-2"></i> Hanya pesanan yang sudah dibatalkan yang dapat dihapus.
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if (!isset($_GET['detail'])): ?>
                        <!-- Filter Section -->
                        <div class="filter-section">
                            <div class="filter-title">
                                <i class="bi bi-funnel"></i>
                                Semua Pesanan
                            </div>
                            <div class="d-flex gap-2">
                                <span class="filter-badge">
                                    <i class="bi bi-clock-history"></i>
                                    Total: <?php echo mysqli_num_rows($pesanan); ?>
                                </span>
                                <a href="pesanan.php" class="btn-filter">
                                    <i class="bi bi-arrow-repeat"></i>
                                    Refresh
                                </a>
                            </div>
                        </div>

                        <!-- Table Pesanan -->
                        <div class="table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Pemesan</th>
                                        <th>No HP</th>
                                        <th>Tanggal</th>
                                        <th>Jenis</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Pembayaran</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($pesanan)): 
                                    ?>
                                    <tr>
                                        <td>#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                        <td><span class="order-code"><?php echo $row['kode_pesanan']; ?></span></td>
                                        <td><?php echo $row['nama_pemesan']; ?></td>
                                        <td><?php echo $row['no_hp_pemesan']; ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <?php if ($row['jenis_pesanan'] == 'ambil'): ?>
                                                <i class="bi bi-shop"></i> Ambil
                                            <?php else: ?>
                                                <i class="bi bi-truck"></i> Antar
                                            <?php endif; ?>
                                        </td>
                                        <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <?php echo $status_text[$row['status']] ?? $row['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="payment-badge payment-<?php echo $row['status_pembayaran']; ?>">
                                                <?php echo $row['status_pembayaran'] == 'belum_bayar' ? 'Belum Bayar' : 'Sudah Bayar'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="pesanan.php?detail=<?php echo $row['id_pesanan']; ?>" class="btn-action">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($row['status'] == 'selesai'): ?>
                                            <button onclick="showReceipt(<?php echo $row['id_pesanan']; ?>)" class="btn-nota">
                                                <i class="bi bi-receipt"></i>
                                            </button>
                                            <?php endif; ?>
                                            <?php if ($row['status'] == 'dibatalkan'): ?>
                                            <a href="../proses.php?hapus_pesanan=<?php echo $row['id_pesanan']; ?>&no_hp=<?php echo urlencode($row['no_hp_pemesan']); ?>&from=admin" 
                                               class="btn-action" style="background: #fee9e7; color: var(--danger); border-color: #f5c6cb;"
                                               onclick="return confirm('Yakin ingin menghapus riwayat pesanan ini secara permanen?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Detail Pesanan -->
                    <?php if (isset($_GET['detail'])): 
                        $id = $_GET['detail'];
                        $detail = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE id_pesanan='$id'");
                        $pesanan_detail = mysqli_fetch_assoc($detail);
                        
                        $items = mysqli_query($koneksi, "SELECT d.*, m.nama_menu FROM detail_pesanan d JOIN menu m ON d.id_menu=m.id_menu WHERE d.id_pesanan='$id'");
                        
                        $riwayat = mysqli_query($koneksi, "SELECT * FROM riwayat_status WHERE id_pesanan='$id' ORDER BY dibuat_pada DESC");
                    ?>
                        <div class="detail-container">
                            <div class="detail-header">
                                <h3>
                                    <i class="bi bi-receipt"></i>
                                    Detail Pesanan: <?php echo $pesanan_detail['kode_pesanan']; ?>
                                    <?php if ($pesanan_detail['status'] == 'selesai'): ?>
                                        <button onclick="showReceipt(<?php echo $pesanan_detail['id_pesanan']; ?>)" class="btn-print">
                                            <i class="bi bi-receipt"></i> Lihat Nota
                                        </button>
                                    <?php endif; ?>
                                </h3>
                                <span class="filter-badge">
                                    <i class="bi bi-calendar"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($pesanan_detail['created_at'])); ?>
                                </span>
                            </div>

                            <!-- Item Pesanan -->
                            <div class="detail-section">
                                <h4><i class="bi bi-basket"></i> Item Pesanan</h4>
                                <div class="items-table-container">
                                    <table class="items-table">
                                        <thead>
                                            <tr>
                                                <th>Menu</th>
                                                <th>Harga</th>
                                                <th>Jml</th>
                                                <th>Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            mysqli_data_seek($items, 0);
                                            while ($item = mysqli_fetch_assoc($items)): 
                                            ?>
                                            <tr>
                                                <td><?php echo $item['nama_menu']; ?></td>
                                                <td>Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                                                <td><?php echo $item['jumlah']; ?></td>
                                                <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <tr style="border-top: 2px solid var(--border); font-weight: 700;">
                                                <td colspan="3" align="right">Total</td>
                                                <td>Rp <?php echo number_format($pesanan_detail['total_harga'], 0, ',', '.'); ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Informasi Pemesan -->
                            <div class="detail-section">
                                <h4><i class="bi bi-person"></i> Informasi Pemesan</h4>
                                <div class="detail-grid">
                                    <div class="detail-item">
                                        <div class="detail-label">Nama</div>
                                        <div class="detail-value"><?php echo $pesanan_detail['nama_pemesan']; ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">No HP</div>
                                        <div class="detail-value"><?php echo $pesanan_detail['no_hp_pemesan']; ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Jenis</div>
                                        <div class="detail-value">
                                            <?php if ($pesanan_detail['jenis_pesanan'] == 'ambil'): ?>
                                                <i class="bi bi-shop"></i> Ambil di Tempat
                                            <?php else: ?>
                                                <i class="bi bi-truck"></i> Pesan Antar
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($pesanan_detail['alamat_pengiriman']): ?>
                                    <div class="detail-item" style="grid-column: span 2;">
                                        <div class="detail-label">Alamat</div>
                                        <div class="detail-value"><?php echo nl2br($pesanan_detail['alamat_pengiriman']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($pesanan_detail['catatan_pelanggan']): ?>
                                    <div class="detail-item" style="grid-column: span 2;">
                                        <div class="detail-label">Catatan</div>
                                        <div class="detail-value"><?php echo nl2br($pesanan_detail['catatan_pelanggan']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Informasi Pembayaran -->
                            <div class="detail-section">
                                <h4><i class="bi bi-credit-card"></i> Informasi Pembayaran</h4>
                                <div class="detail-grid">
                                    <div class="detail-item">
                                        <div class="detail-label">Metode Pembayaran</div>
                                        <div class="detail-value">
                                            <?php if ($pesanan_detail['metode_pembayaran'] == 'tunai'): ?>
                                                <i class="bi bi-cash"></i> Tunai
                                            <?php else: ?>
                                                <i class="bi bi-bank"></i> Transfer
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="detail-item">
                                        <div class="detail-label">Status Pembayaran</div>
                                        <div class="detail-value">
                                            <?php if ($pesanan_detail['status_pembayaran'] == 'sudah_bayar'): ?>
                                                <span class="badge bg-success">Sudah Bayar</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Belum Bayar</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($pesanan_detail['metode_pembayaran'] == 'transfer'): ?>
                                    <?php 
                                        // Ambil info rekening
                                        if ($pesanan_detail['id_rekening']) {
                                            $rekening = mysqli_query($koneksi, "SELECT * FROM rekening WHERE id_rekening=" . $pesanan_detail['id_rekening']);
                                            $data_rekening = mysqli_fetch_assoc($rekening);
                                        }
                                    ?>
                                    <div class="detail-item" style="grid-column: span 2;">
                                        <div class="detail-label">Rekening Tujuan</div>
                                        <div class="detail-value">
                                            <?php if ($data_rekening): ?>
                                                <strong><?php echo $data_rekening['nama']; ?></strong><br>
                                                <?php echo $data_rekening['nomor']; ?><br>
                                                a.n <?php echo $data_rekening['atas_nama']; ?>
                                            <?php else: ?>
                                                <em>Rekening tidak ditemukan</em>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($pesanan_detail['bukti_transfer']): ?>
                                    <div class="detail-item" style="grid-column: span 2;">
                                        <div class="detail-label">Bukti Transfer</div>
                                        <div class="detail-value">
                                            <a href="../uploads/bukti/<?php echo $pesanan_detail['bukti_transfer']; ?>" target="_blank" class="btn btn-sm btn-info">
                                                <i class="bi bi-image"></i> Lihat Bukti
                                            </a>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Update Status -->
                            <div class="update-form">
                                <h4 style="margin-bottom: 1rem; font-size: 1rem;">Update Status</h4>
                                <form method="POST" class="form-row">
                                    <input type="hidden" name="id_pesanan" value="<?php echo $pesanan_detail['id_pesanan']; ?>">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="bi bi-arrow-repeat"></i>
                                            Status Pesanan
                                        </label>
                                        <select name="status" class="form-select">
                                            <option value="pesanan_dalam_antrian" <?php echo $pesanan_detail['status']=='pesanan_dalam_antrian'?'selected':''; ?>>Dalam Antrian</option>
                                            <option value="pesanan_diproses" <?php echo $pesanan_detail['status']=='pesanan_diproses'?'selected':''; ?>>Diproses</option>
                                            <option value="pesanan_siap_diambil" <?php echo $pesanan_detail['status']=='pesanan_siap_diambil'?'selected':''; ?>>Siap Diambil</option>
                                            <option value="pesanan_diantar" <?php echo $pesanan_detail['status']=='pesanan_diantar'?'selected':''; ?>>Diantar</option>
                                            <option value="selesai" <?php echo $pesanan_detail['status']=='selesai'?'selected':''; ?>>Selesai</option>
                                            <option value="dibatalkan" <?php echo $pesanan_detail['status']=='dibatalkan'?'selected':''; ?>>Dibatalkan</option>
                                        </select>
                                        <?php if ($pesanan_detail['status'] != 'selesai'): ?>
                                        <small class="text-muted mt-1 d-block">
                                            <i class="bi bi-info-circle"></i> Jika status diubah menjadi "Selesai", struk akan otomatis tercetak
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                    <button type="submit" name="update_status" class="btn-update">
                                        <i class="bi bi-check-circle"></i>
                                        Update
                                    </button>
                                </form>
                            </div>

                            <!-- Update Pembayaran -->
                            <div class="update-form">
                                <h4 style="margin-bottom: 1rem; font-size: 1rem;">Update Pembayaran</h4>
                                <form method="POST" class="form-row" id="pembayaranForm">
                                    <input type="hidden" name="id_pesanan" value="<?php echo $pesanan_detail['id_pesanan']; ?>">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="bi bi-cash"></i>
                                            Status Pembayaran
                                        </label>
                                        <select name="status_pembayaran" id="statusPembayaran" class="form-select" onchange="toggleCashInput()">
                                            <option value="belum_bayar" <?php echo $pesanan_detail['status_pembayaran']=='belum_bayar'?'selected':''; ?>>Belum Bayar</option>
                                            <option value="sudah_bayar" <?php echo $pesanan_detail['status_pembayaran']=='sudah_bayar'?'selected':''; ?>>Sudah Bayar</option>
                                        </select>
                                    </div>
                                    
                                    <!-- Cash Input - Shown when status is "belum_bayar" AND metode is "tunai" -->
                                    <div class="form-group" id="cashInputGroup" style="display: none;">
                                        <label class="form-label">
                                            <i class="bi bi-cash-stack"></i>
                                            Jumlah Tunai
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="uang_tunai" id="uangTunai" class="form-control" placeholder="Masukkan jumlah uang" oninput="calculateKembalian()" value="<?php echo $pesanan_detail['uang_tunai'] > 0 ? $pesanan_detail['uang_tunai'] : ''; ?>">
                                        </div>
                                        <small class="text-muted">Total Tagihan: <strong>Rp <?php echo number_format($pesanan_detail['total_harga'], 0, ',', '.'); ?></strong></small>
                                    </div>
                                    
                                    <!-- Kembalian Display -->
                                    <div class="form-group" id="kembalianGroup" style="display: none;">
                                        <label class="form-label">
                                            <i class="bi bi-arrow-return-left"></i>
                                            Kembalian
                                        </label>
                                        <div class="form-control" style="background: #d4edda; font-weight: bold; color: #155724;">
                                            Rp <span id="kembalianDisplay">0</span>
                                        </div>
                                    </div>
                                    
                                    <button type="submit" name="update_pembayaran" class="btn-update" id="btnUpdatePembayaran">
                                        <i class="bi bi-check-circle"></i>
                                        Update
                                    </button>
                                </form>
                            </div>

                            <!-- Riwayat Status -->
                            <div class="detail-section">
                                <h4><i class="bi bi-clock-history"></i> Riwayat Status</h4>
                                <div class="history-table-container">
                                    <table class="history-table">
                                        <thead>
                                            <tr>
                                                <th>Waktu</th>
                                                <th>Sebelum</th>
                                                <th>Sesudah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($row['dibuat_pada'])); ?></td>
                                                <td>
                                                    <?php if ($row['status_sebelum']): ?>
                                                        <span class="status-badge status-<?php echo $row['status_sebelum']; ?>">
                                                            <?php echo $status_text[$row['status_sebelum']] ?? $row['status_sebelum']; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $row['status_sesudah']; ?>">
                                                        <?php echo $status_text[$row['status_sesudah']] ?? $row['status_sesudah']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tombol Kembali -->
                            <a href="pesanan.php" class="btn-back">
                                <i class="bi bi-arrow-left"></i>
                                Kembali ke Daftar
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nota -->
    <div class="receipt-modal" id="receiptModal">
        <div class="receipt-container">
            <div class="receipt-header">
                <h3>Nota Pesanan</h3>
                <button class="btn-close-modal" onclick="hideReceipt()">&times;</button>
            </div>
            <div id="receipt-content"></div>
            <div class="receipt-actions">
                <button class="btn-print-receipt" onclick="printReceipt()">
                    <i class="bi bi-printer"></i> Cetak
                </button>
                <button class="btn-download-receipt" onclick="downloadReceipt()">
                    <i class="bi bi-download"></i> Download
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>
                <i class="bi bi-c-circle me-1"></i>
                2024 Imay Eats Admin Panel. All rights reserved.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Data pesanan untuk struk (disimpan dari PHP)
    var receiptData = {};
    
    <?php if (isset($_SESSION['receipt_html'])): ?>
    // Tampilkan struk jika ada di session
    document.addEventListener('DOMContentLoaded', function() {
        showReceiptFromData(<?php echo json_encode($_SESSION['receipt_html']); ?>);
    });
    <?php unset($_SESSION['receipt_html']); ?>
    <?php endif; ?>
    
    function showReceipt(orderId) {
        // Ambil data struk via AJAX
        fetch('get_receipt.php?id=' + orderId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('receipt-content').innerHTML = data.html;
                    receiptData = data;
                    document.getElementById('receiptModal').classList.add('show');
                } else {
                    alert('Gagal mengambil data struk');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan');
            });
    }
    
    function showReceiptFromData(html) {
        document.getElementById('receipt-content').innerHTML = html;
        document.getElementById('receiptModal').classList.add('show');
    }
    
    function hideReceipt() {
        document.getElementById('receiptModal').classList.remove('show');
    }
    
    function printReceipt() {
        var printWindow = window.open('', '_blank');
        printWindow.document.write('<html><head><title>Struk Pesanan</title>');
        printWindow.document.write('<style>body { font-family: monospace; font-size: 12px; width: 300px; margin: 0 auto; } .receipt-paper { padding: 1.5rem; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(document.getElementById('receipt-content').innerHTML);
        printWindow.document.write('<script>window.print(); window.onafterprint = function() { window.close(); }</sc' + 'ript>');
        printWindow.document.write('</body></html>');
        printWindow.document.close();
    }
    
function downloadReceipt() {
        var receiptContent = document.getElementById('receipt-content');
        
        // Use html2canvas to convert to image
        html2canvas(receiptContent, {
            scale: 2,
            backgroundColor: '#ffffff',
            useCORS: true
        }).then(function(canvas) {
            // Convert to JPG blob
            var dataUrl = canvas.toDataURL('image/jpeg', 0.9);
            var link = document.createElement('a');
            link.download = 'struk_' + receiptData.kode + '.jpg';
            link.href = dataUrl;
            link.click();
        }).catch(function(error) {
            console.error('Error:', error);
            alert('Gagal mengunduh struk');
        });
    }
    
    // Tutup modal jika klik di luar
    document.getElementById('receiptModal').addEventListener('click', function(e) {
        if (e.target === this) {
            hideReceipt();
        }
    });
    
// Fungsi untuk menampilkan/sembunyikan input uang tunai
    function toggleCashInput() {
        var statusPembayaran = document.getElementById('statusPembayaran').value;
        var metodePembayaran = '<?php echo $pesanan_detail["metode_pembayaran"]; ?>';
        var cashInputGroup = document.getElementById('cashInputGroup');
        var kembalianGroup = document.getElementById('kembalianGroup');
        
        // Tampilkan input uang tunai jika metode pembayaran adalah "tunai" DAN status belum "sudah_bayar"
        if (metodePembayaran === 'tunai' && statusPembayaran !== 'sudah_bayar') {
            cashInputGroup.style.display = 'block';
            kembalianGroup.style.display = 'block';
        } else {
            cashInputGroup.style.display = 'none';
            kembalianGroup.style.display = 'none';
        }
    }
    
// Fungsi untuk menghitung kembalian dan otomatis ubah status jika cash cukup
    function calculateKembalian() {
        var totalTagihan = <?php echo (float)$pesanan_detail['total_harga']; ?>;
        var uangTunai = parseFloat(document.getElementById('uangTunai').value) || 0;
        var kembalian = uangTunai - totalTagihan;
        
        // Format angka dengan titik
        var kembalianFormatted = Math.max(0, kembalian).toLocaleString('id-ID');
        document.getElementById('kembalianDisplay').textContent = kembalianFormatted;
        
        // Jika uang tunai >= total tagihan, otomatis ubah status menjadi "sudah_bayar"
        if (uangTunai >= totalTagihan) {
            document.getElementById('statusPembayaran').value = 'sudah_bayar';
        }
    }
    
    // Inisialisasi saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        toggleCashInput();
    });
    </script>
</body>
</html>

