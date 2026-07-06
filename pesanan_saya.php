<?php
include 'config/koneksi.php';
session_start();

$pesanan = [];
$no_hp = '';
$detail_pesanan = null;
$items = [];
$rekening = null;

// Cari pesanan berdasarkan no hp
if (isset($_POST['cari']) || isset($_GET['cari'])) {
    $no_hp = isset($_POST['no_hp']) ? $_POST['no_hp'] : (isset($_GET['no_hp']) ? $_GET['no_hp'] : '');
    $no_hp = mysqli_real_escape_string($koneksi, $no_hp);
    $query = "SELECT p.*, r.nama as nama_bank, r.nomor as nomor_rekening, r.atas_nama as atas_nama_rekening, r.tipe as tipe_rekening 
              FROM pesanan p 
              LEFT JOIN rekening r ON p.id_rekening = r.id_rekening 
              WHERE p.no_hp_pemesan='$no_hp' 
              ORDER BY p.created_at DESC";
    $pesanan = mysqli_query($koneksi, $query);
}

// Lihat detail pesanan
if (isset($_GET['detail'])) {
    $id = (int)$_GET['detail'];
    
    // Ambil detail pesanan utama
    $query_detail = "SELECT p.*, r.nama as nama_bank, r.nomor as nomor_rekening, r.atas_nama as atas_nama_rekening, r.tipe as tipe_rekening 
                     FROM pesanan p 
                     LEFT JOIN rekening r ON p.id_rekening = r.id_rekening 
                     WHERE p.id_pesanan='$id'";
    $result_detail = mysqli_query($koneksi, $query_detail);
    $detail_pesanan = mysqli_fetch_assoc($result_detail);
    
    if ($detail_pesanan) {
        // Ambil item pesanan
        $query_items = "SELECT d.*, m.nama_menu 
                        FROM detail_pesanan d 
                        JOIN menu m ON d.id_menu = m.id_menu 
                        WHERE d.id_pesanan='$id'";
        $items = mysqli_query($koneksi, $query_items);
    }
}

// Batalkan pesanan
if (isset($_GET['batal'])) {
    $id = (int)$_GET['batal'];
    $no_hp = mysqli_real_escape_string($koneksi, $_GET['no_hp']);
    
    // Cek apakah pesanan bisa dibatalkan (hanya yang status pesanan_dalam_antrian)
    $cek = mysqli_query($koneksi, "SELECT status FROM pesanan WHERE id_pesanan='$id' AND status='pesanan_dalam_antrian'");
    if (mysqli_num_rows($cek) > 0) {
        // Ambil status lama
        $data = mysqli_fetch_assoc($cek);
        $status_lama = $data['status'];
        
        // Update status
        mysqli_query($koneksi, "UPDATE pesanan SET status='dibatalkan' WHERE id_pesanan='$id'");
        
        // Catat riwayat
        mysqli_query($koneksi, "INSERT INTO riwayat_status (id_pesanan, status_sebelum, status_sesudah) VALUES ('$id', '$status_lama', 'dibatalkan')");
        
        // Redirect dengan pesan sukses
        header("Location: pesanan_saya.php?cari&no_hp=$no_hp&msg=success_batal");
        exit;
    } else {
        // Redirect dengan pesan error
        header("Location: pesanan_saya.php?cari&no_hp=$no_hp&msg=error_batal");
        exit;
    }
}

// Ambil pesan dari URL jika ada
$success_msg = '';
$error_msg = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'success_batal') {
        $success_msg = "Pesanan berhasil dibatalkan";
    } elseif ($_GET['msg'] == 'error_batal') {
        $error_msg = "Pesanan tidak dapat dibatalkan. Hanya pesanan dalam status 'Dalam Antrian' yang bisa dibatalkan.";
    } elseif ($_GET['msg'] == 'success_edit') {
        $success_msg = "Pesanan berhasil diedit";
    } elseif ($_GET['msg'] == 'success_hapus') {
        $success_msg = "Riwayat pesanan berhasil dihapus";
    } elseif ($_GET['msg'] == 'error_hapus') {
        $error_msg = "Gagal menghapus riwayat pesanan";
    } elseif ($_GET['msg'] == 'error_hapus_status') {
        $error_msg = "Hanya pesanan yang sudah dibatalkan yang dapat dihapus";
    }
}

$checkout_success = false;
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $checkout_success = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Pesanan Saya</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet">
    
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
            --dark: #6c757d;
            --soft-bg: #f0f7ff;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Quicksand', sans-serif;
            padding-bottom: 2rem;
        }

        /* Navbar */
        .navbar {
            background: white !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.05);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
            color: var(--primary) !important;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-brand i {
            font-size: 2rem;
            color: var(--accent);
        }

        .nav-link {
            font-weight: 600;
            color: var(--secondary) !important;
            padding: 0.5rem 1.2rem !important;
            border-radius: 50px;
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .nav-link:hover {
            background: var(--soft-bg);
            color: var(--primary) !important;
        }

        .nav-link i {
            margin-right: 5px;
            color: var(--primary);
        }

        .nav-link.active {
            background: var(--primary);
            color: white !important;
        }

        .nav-link.active i {
            color: white;
        }

        /* Page Header */
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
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

        .btn-back {
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--border);
            background: white;
            color: var(--secondary);
            text-decoration: none;
        }

        .btn-back:hover {
            background: var(--soft-bg);
            color: var(--primary);
            border-color: var(--primary);
        }

        /* Search Box */
        .search-box {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
        }

        .search-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .search-input-group {
            flex: 1;
            min-width: 250px;
        }

        .search-input-group label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .search-input-group label i {
            color: var(--primary);
        }

        .search-input {
            width: 100%;
            padding: 0.8rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 1rem;
            transition: all 0.2s;
            font-family: 'Quicksand', sans-serif;
        }

        .search-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.1);
        }

        .btn-search {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 16px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 51px;
        }

        .btn-search:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.3);
        }

        /* Alert Messages */
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 16px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 16px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #721c24;
        }

        /* Result Header */
        .result-header {
            background: white;
            border-radius: 20px;
            padding: 1.2rem 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .result-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--secondary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .result-header span {
            background: var(--soft-bg);
            color: var(--primary);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .result-header strong {
            color: var(--primary);
        }

        /* Table Card */
        .table-container {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            overflow-x: auto;
            margin-bottom: 2rem;
        }

        .order-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 0.8rem;
        }

        .order-table th {
            text-align: left;
            padding: 0.8rem 1rem;
            color: #8a9bb5;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }

        .order-table td {
            padding: 1rem 1rem;
            vertical-align: middle;
            color: var(--secondary);
            font-weight: 500;
            background: #fcfcfc;
            border-radius: 16px;
        }

        .order-row {
            transition: all 0.2s;
        }

        .order-row:hover td {
            background: var(--soft-bg);
        }

        .order-code {
            font-weight: 700;
            color: var(--primary);
        }

        .order-date {
            color: #8a9bb5;
            font-size: 0.9rem;
        }

        .order-total {
            font-weight: 700;
            color: var(--primary);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 100px;
        }

        .status-pesanan_dalam_antrian { 
            background: #fff3cd; 
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .status-pesanan_diproses { 
            background: #d1ecf1; 
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .status-pesanan_siap_diambil { 
            background: #cce5ff; 
            color: #004085;
            border: 1px solid #b8daff;
        }
        .status-pesanan_diantar { 
            background: #e2e3e5; 
            color: #383d41;
            border: 1px solid #d6d8db;
        }
        .status-selesai { 
            background: #d4edda; 
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status-dibatalkan { 
            background: #f8d7da; 
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .payment-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 100px;
        }

        .payment-belum_bayar { 
            background: #f8d7da; 
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .payment-sudah_bayar { 
            background: #d4edda; 
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.4rem 0.8rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            margin: 2px;
        }

        .btn-detail {
            background: var(--soft-bg);
            color: var(--primary);
            border: 1px solid var(--border);
        }

        .btn-detail:hover {
            background: var(--primary);
            color: white;
        }

        .btn-edit {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .btn-edit:hover {
            background: #ffc107;
            color: #333;
        }

        .btn-cancel {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .btn-cancel:hover {
            background: #dc3545;
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
        }

        .empty-state i {
            font-size: 5rem;
            color: #d0d9e5;
            margin-bottom: 1.5rem;
        }

        .empty-state h4 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #8a9bb5;
            font-size: 1rem;
        }

        /* Detail Box */
        .detail-box {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            margin-top: 2rem;
        }

        .detail-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-title i {
            color: var(--primary);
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
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            padding: 0.8rem;
        }

        .detail-label {
            font-size: 0.9rem;
            color: #8a9bb5;
            margin-bottom: 0.3rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--secondary);
        }

        .rekening-info {
            background: var(--soft-bg);
            border-radius: 16px;
            padding: 1.2rem;
            border-left: 4px solid var(--primary);
            margin: 1rem 0;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th {
            text-align: left;
            padding: 0.8rem;
            background: var(--soft-bg);
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .items-table td {
            padding: 0.8rem;
            border-bottom: 1px solid var(--border);
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        /* Action Footer */
        .action-footer {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px solid var(--border);
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* Footer */
        .footer {
            background: white;
            border-top: 1px solid var(--border);
            padding: 2rem 0;
            margin-top: 3rem;
        }

        .footer-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary);
        }

        .footer-brand span {
            color: var(--primary);
        }

        .copyright {
            color: #8a9bb5;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-search {
                width: 100%;
                justify-content: center;
            }
            
            .order-table td {
                padding: 0.8rem 0.5rem;
            }
            
            .status-badge, .payment-badge {
                min-width: 80px;
                font-size: 0.8rem;
            }
            
            .action-footer {
                flex-direction: column;
            }
            
            .action-footer a {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-egg-fried"></i>
                imay<span style="color: var(--accent)">eats</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door"></i> Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="keranjang.php">
                            <i class="bi bi-cart"></i> Keranjang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="checkout.php">
                            <i class="bi bi-credit-card"></i> Checkout
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="pesanan_saya.php">
                            <i class="bi bi-clipboard"></i> Pesanan
                        </a>
                    </li>
                    <?php if (isset($_SESSION['admin'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin/dashboard.php">
                            <i class="bi bi-speedometer2"></i> Admin
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="bi bi-person"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">

        <!-- Page Header -->
        <div class="page-header">
            <h2>
                <i class="bi bi-clipboard-check"></i>
                Pesanan Saya
            </h2>
            <a href="index.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>

        <!-- Form Pencarian -->
        <div class="search-box">
            <div class="search-title">
                <i class="bi bi-search"></i>
                Cari Pesanan
            </div>
            <form method="POST" class="search-form">
                <div class="search-input-group">
                    <label>
                        <i class="bi bi-phone"></i>
                        Nomor HP
                    </label>
                    <input type="text" name="no_hp" class="search-input" 
                           value="<?php echo htmlspecialchars($no_hp); ?>" 
                           placeholder="Contoh: 081234567890" required>
                </div>
                <button type="submit" name="cari" class="btn-search">
                    <i class="bi bi-search"></i>
                    Cari Pesanan
                </button>
            </form>
        </div>

        <!-- Alert Messages -->
        <?php if ($success_msg): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- Hasil Pencarian -->
        <?php if (isset($_POST['cari']) || isset($_GET['cari'])): 
            $cari_no_hp = $no_hp ?: $_GET['no_hp'];
        ?>
            <div class="result-header">
                <h3>
                    <i class="bi bi-telephone"></i>
                    Hasil Pencarian untuk No. HP: <strong><?php echo htmlspecialchars($cari_no_hp); ?></strong>
                </h3>
                <span><?php echo mysqli_num_rows($pesanan); ?> pesanan ditemukan</span>
            </div>

            <?php if (mysqli_num_rows($pesanan) > 0): ?>
                <div class="table-container">
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Pesanan</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Total</th>
                                <th>Status Pesanan</th>
                                <th>Status Bayar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($pesanan)): 
                            ?>
                            <tr class="order-row">
                                <td>#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                <td><span class="order-code"><?php echo $row['kode_pesanan']; ?></span></td>
                                <td>
                                    <span class="order-date"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    if ($row['jenis_pesanan'] == 'ambil') {
                                        echo '<i class="bi bi-shop"></i> Ambil';
                                    } else {
                                        echo '<i class="bi bi-truck"></i> Antar';
                                    }
                                    ?>
                                </td>
                                <td><span class="order-total">Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></span></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php 
                                        $status_text = [
                                            'pesanan_dalam_antrian' => 'Dalam Antrian',
                                            'pesanan_diproses' => 'Diproses',
                                            'pesanan_siap_diambil' => 'Siap Diambil',
                                            'pesanan_diantar' => 'Diantar',
                                            'selesai' => 'Selesai',
                                            'dibatalkan' => 'Dibatalkan'
                                        ];
                                        echo $status_text[$row['status']] ?? $row['status'];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="payment-badge payment-<?php echo $row['status_pembayaran']; ?>">
                                        <?php echo $row['status_pembayaran'] == 'belum_bayar' ? 'Belum Bayar' : 'Sudah Bayar'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="pesanan_saya.php?detail=<?php echo $row['id_pesanan']; ?>" class="btn-action btn-detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if ($row['status'] == 'pesanan_dalam_antrian'): ?>
                                        <a href="edit_pesanan.php?id=<?php echo $row['id_pesanan']; ?>" class="btn-action btn-edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="pesanan_saya.php?batal=<?php echo $row['id_pesanan']; ?>&no_hp=<?php echo urlencode($cari_no_hp); ?>" 
                                           class="btn-action btn-cancel" 
                                           onclick="return confirm('Yakin ingin membatalkan pesanan?')">
                                            <i class="bi bi-x-circle"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h4>Tidak Ada Pesanan</h4>
                    <p>Tidak ditemukan pesanan dengan nomor HP <strong><?php echo htmlspecialchars($cari_no_hp); ?></strong></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Detail Pesanan -->
        <?php if ($detail_pesanan): ?>
            <div class="detail-box">
                <div class="detail-title">
                    <i class="bi bi-receipt"></i>
                    Detail Pesanan: <?php echo $detail_pesanan['kode_pesanan']; ?>
                </div>

                <!-- Item Pesanan -->
                <div class="detail-section">
                    <h4><i class="bi bi-basket"></i> Item Pesanan</h4>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Menu</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $total = 0;
                            if ($items && mysqli_num_rows($items) > 0) {
                                while ($item = mysqli_fetch_assoc($items)): 
                                $total += $item['subtotal'];
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo $item['nama_menu']; ?></td>
                                <td>Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                                <td><?php echo $item['jumlah']; ?></td>
                                <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                            </tr>
                            <?php 
                                endwhile; 
                            } ?>
                            <tr style="border-top: 2px solid var(--border);">
                                <td colspan="4" align="right"><strong>Total</strong></td>
                                <td><strong>Rp <?php echo number_format($detail_pesanan['total_harga'], 0, ',', '.'); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Informasi Pemesan -->
                <div class="detail-section">
                    <h4><i class="bi bi-person"></i> Informasi Pemesan</h4>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Nama Pemesan</div>
                            <div class="detail-value"><?php echo $detail_pesanan['nama_pemesan']; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">No. HP</div>
                            <div class="detail-value"><?php echo $detail_pesanan['no_hp_pemesan']; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Jenis Pesanan</div>
                            <div class="detail-value">
                                <?php 
                                if ($detail_pesanan['jenis_pesanan'] == 'ambil') {
                                    echo '<i class="bi bi-shop"></i> Ambil di Tempat';
                                } else {
                                    echo '<i class="bi bi-truck"></i> Pesan Antar';
                                }
                                ?>
                            </div>
                        </div>
                        <?php if ($detail_pesanan['alamat_pengiriman']): ?>
                        <div class="detail-item" style="grid-column: span 2;">
                            <div class="detail-label">Alamat Pengiriman</div>
                            <div class="detail-value"><?php echo nl2br(htmlspecialchars($detail_pesanan['alamat_pengiriman'])); ?></div>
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
                                <?php 
                                if ($detail_pesanan['metode_pembayaran'] == 'tunai') {
                                    echo '<i class="bi bi-cash"></i> Tunai (Bayar di Tempat)';
                                } else {
                                    echo '<i class="bi bi-bank"></i> Transfer Bank / E-Wallet';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Status Pesanan</div>
                            <div class="detail-value">
                                <span class="status-badge status-<?php echo $detail_pesanan['status']; ?>">
                                    <?php 
                                    $status_text = [
                                        'pesanan_dalam_antrian' => 'Pesanan Dalam Antrian',
                                        'pesanan_diproses' => 'Sedang Diproses',
                                        'pesanan_siap_diambil' => 'Siap Diambil',
                                        'pesanan_diantar' => 'Sedang Diantar',
                                        'selesai' => 'Selesai',
                                        'dibatalkan' => 'Dibatalkan'
                                    ];
                                    echo $status_text[$detail_pesanan['status']] ?? $detail_pesanan['status'];
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Status Pembayaran</div>
                            <div class="detail-value">
                                <span class="payment-badge payment-<?php echo $detail_pesanan['status_pembayaran']; ?>">
                                    <?php echo $detail_pesanan['status_pembayaran'] == 'belum_bayar' ? 'Belum Dibayar' : 'Sudah Dibayar'; ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Tanggal Pesan</div>
                            <div class="detail-value"><?php echo date('d/m/Y H:i:s', strtotime($detail_pesanan['created_at'])); ?></div>
                        </div>
                    </div>

                    <?php if ($detail_pesanan['metode_pembayaran'] == 'transfer' && $detail_pesanan['nama_bank']): ?>
                        <div class="rekening-info">
                            <strong><i class="bi bi-bank2"></i> Detail Rekening Tujuan:</strong><br>
                            <?php if ($detail_pesanan['tipe_rekening'] == 'bank'): ?>
                                🏦 Bank <?php echo $detail_pesanan['nama_bank']; ?><br>
                            <?php else: ?>
                                📱 <?php echo $detail_pesanan['nama_bank']; ?> (E-Wallet)<br>
                            <?php endif; ?>
                            Nomor: <strong><?php echo $detail_pesanan['nomor_rekening']; ?></strong><br>
                            Atas Nama: <?php echo $detail_pesanan['atas_nama_rekening']; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($detail_pesanan['bukti_transfer']): ?>
                        <div style="margin-top: 1rem;">
                            <a href="uploads/bukti/<?php echo $detail_pesanan['bukti_transfer']; ?>" target="_blank" class="btn-action btn-detail">
                                <i class="bi bi-file-image"></i> Lihat Bukti Transfer
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Catatan -->
                <?php if ($detail_pesanan['catatan_pelanggan']): ?>
                <div class="detail-section">
                    <h4><i class="bi bi-pencil"></i> Catatan</h4>
                    <div class="detail-item">
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($detail_pesanan['catatan_pelanggan'])); ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-footer">
                    <a href="pesanan_saya.php?cari&no_hp=<?php echo urlencode($detail_pesanan['no_hp_pemesan']); ?>" 
                       class="btn-action btn-detail">
                        <i class="bi bi-arrow-left"></i> Kembali ke Daftar
                    </a>
                    
                    <?php if ($detail_pesanan['status'] == 'pesanan_dalam_antrian'): ?>
                        <a href="edit_pesanan.php?id=<?php echo $detail_pesanan['id_pesanan']; ?>" 
                           class="btn-action btn-edit">
                            <i class="bi bi-pencil"></i> Edit Pesanan
                        </a>
                        <a href="pesanan_saya.php?batal=<?php echo $detail_pesanan['id_pesanan']; ?>&no_hp=<?php echo urlencode($detail_pesanan['no_hp_pemesan']); ?>" 
                           class="btn-action btn-cancel" 
                           onclick="return confirm('Yakin ingin membatalkan pesanan?')">
                            <i class="bi bi-x-circle"></i> Batalkan Pesanan
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="footer-brand">
                        imay<span>eats</span>
                    </div>
                    <p class="text-muted mt-2">Nikmati setiap suapan dengan kebahagiaan</p>
                    <hr class="w-25 mx-auto">
                    <p class="copyright">
                        <i class="bi bi-c-circle me-1"></i>
                        2024 Imay Eats. All rights reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Toast Container -->
    <div class="toast-container position-fixed top-50 start-50 translate-middle p-3" style="z-index: 9999;">
        <div id="checkoutToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Pesanan Anda berhasil dibuat! Silahkan cek detail pesanan di bawah.
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Auto scroll ke detail jika ada -->
    <script>
        <?php if ($detail_pesanan): ?>
        window.addEventListener('load', function() {
            document.querySelector('.detail-box').scrollIntoView({ behavior: 'smooth' });
        });
        <?php endif; ?>

        // Tampilkan toast jika checkout berhasil
        <?php if ($checkout_success): ?>
        window.addEventListener('load', function() {
            var toastEl = document.getElementById('checkoutToast');
            if (toastEl && typeof bootstrap !== 'undefined') {
                var toast = new bootstrap.Toast(toastEl, { delay: 3000 });
                toast.show();
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>