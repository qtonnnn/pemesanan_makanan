<?php
session_start();
include 'config/koneksi.php';

// Cek apakah ID pesanan diberikan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID pesanan tidak valid!'); window.location='index.php';</script>";
    exit;
}

$id_pesanan = (int)$_GET['id'];

// Ambil data pesanan
$query = "SELECT p.*, r.nama as nama_bank, r.nomor as nomor_rekening, r.atas_nama as atas_nama_rekening 
          FROM pesanan p 
          LEFT JOIN rekening r ON p.id_rekening = r.id_rekening 
          WHERE p.id_pesanan='$id_pesanan'";
$result = mysqli_query($koneksi, $query);
$pesanan = mysqli_fetch_assoc($result);

if (!$pesanan) {
    echo "<script>alert('Pesanan tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// Cek apakah pesanan bisa diedit (hanya status pesanan_dalam_antrian)
if ($pesanan['status'] != 'pesanan_dalam_antrian') {
    echo "<script>alert('Pesanan tidak dapat diedit. Hanya pesanan dalam status Dalam Antrian yang bisa diedit.'); window.location='pesanan_saya.php?cari&no_hp=" . urlencode($pesanan['no_hp_pemesan']) . "';</script>";
    exit;
}

// Ambil detail pesanan (item pesanan)
$query_items = "SELECT d.*, m.nama_menu, m.harga as harga_menu 
                FROM detail_pesanan d 
                JOIN menu m ON d.id_menu = m.id_menu 
                WHERE d.id_pesanan='$id_pesanan'";
$items = mysqli_query($koneksi, $query_items);

// Ambil semua menu yang tersedia untuk tambah item
$menu_all = mysqli_query($koneksi, "SELECT * FROM menu WHERE ketersediaan=1 ORDER BY nama_menu ASC");

// Ambil semua rekening
$rekening = mysqli_query($koneksi, "SELECT * FROM rekening WHERE aktif=1");

// Proses update pesanan
if (isset($_POST['update_pesanan'])) {
    $nama_pemesan = mysqli_real_escape_string($koneksi, $_POST['nama_pemesan']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $jenis_pesanan = $_POST['jenis_pesanan'];
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($koneksi, $_POST['catatan']) : null;
    
    // Alamat hanya untuk pesan antar
    $alamat = null;
    if ($jenis_pesanan == 'pesan_antar') {
        $alamat = isset($_POST['alamat']) ? mysqli_real_escape_string($koneksi, $_POST['alamat']) : null;
        if (empty($alamat)) {
            $error = "Alamat pengiriman harus diisi untuk pesan antar!";
        }
    }
    
    // Validasi rekening jika transfer
    $id_rekening = null;
    if ($metode_pembayaran == 'transfer') {
        if (!isset($_POST['id_rekening']) || empty($_POST['id_rekening'])) {
            $error = "Silakan pilih metode transfer!";
        } else {
            $id_rekening = (int)$_POST['id_rekening'];
        }
    }
    
    if (!isset($error)) {
        // Mulai transaksi
        mysqli_begin_transaction($koneksi);
        
        try {
            // Update data pesanan utama
            $query_update = "UPDATE pesanan SET 
                            nama_pemesan='$nama_pemesan', 
                            no_hp_pemesan='$no_hp',
                            jenis_pesanan='$jenis_pesanan', 
                            alamat_pengiriman=" . ($alamat ? "'$alamat'" : "NULL") . ",
                            metode_pembayaran='$metode_pembayaran', 
                            id_rekening=" . ($id_rekening ? "'$id_rekening'" : "NULL") . ",
                            catatan_pelanggan=" . ($catatan ? "'$catatan'" : "NULL") . "
                            WHERE id_pesanan='$id_pesanan'";
            
            if (!mysqli_query($koneksi, $query_update)) {
                throw new Exception("Gagal update pesanan: " . mysqli_error($koneksi));
            }
            
            // Proses item yang diupdate (jumlah)
            if (isset($_POST['item_jumlah'])) {
                foreach ($_POST['item_jumlah'] as $id_detail => $jumlah_baru) {
                    $id_detail = (int)$id_detail;
                    $jumlah_baru = (int)$jumlah_baru;
                    
                    if ($jumlah_baru <= 0) {
                        // Hapus item
                        mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_detail='$id_detail'");
                    } else {
                        // Ambil harga menu
                        $harga = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT harga FROM menu JOIN detail_pesanan ON menu.id_menu = detail_pesanan.id_menu WHERE detail_pesanan.id_detail='$id_detail'"));
                        $harga_satuan = $harga['harga'];
                        $subtotal_baru = $harga_satuan * $jumlah_baru;
                        
                        mysqli_query($koneksi, "UPDATE detail_pesanan SET jumlah='$jumlah_baru', subtotal='$subtotal_baru' WHERE id_detail='$id_detail'");
                    }
                }
            }
            
            // Proses item baru yang ditambahkan
            if (isset($_POST['item_baru']) && is_array($_POST['item_baru'])) {
                foreach ($_POST['item_baru'] as $id_menu => $jumlah_baru) {
                    $jumlah_baru = (int)$jumlah_baru;
                    if ($jumlah_baru > 0) {
                        $id_menu = (int)$id_menu;
                        
                        // Ambil harga menu
                        $harga = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT harga FROM menu WHERE id_menu='$id_menu'"));
                        $harga_satuan = $harga['harga'];
                        $subtotal_baru = $harga_satuan * $jumlah_baru;
                        
                        // Cek apakah menu sudah ada di pesanan
                        $cek_exist = mysqli_query($koneksi, "SELECT id_detail, jumlah FROM detail_pesanan WHERE id_pesanan='$id_pesanan' AND id_menu='$id_menu'");
                        if (mysqli_num_rows($cek_exist) > 0) {
                            // Update jumlah
                            $exist = mysqli_fetch_assoc($cek_exist);
                            $jumlah_total = $exist['jumlah'] + $jumlah_baru;
                            $subtotal_total = $harga_satuan * $jumlah_total;
                            mysqli_query($koneksi, "UPDATE detail_pesanan SET jumlah='$jumlah_total', subtotal='$subtotal_total' WHERE id_detail='{$exist['id_detail']}'");
                        } else {
                            // Insert baru
                            mysqli_query($koneksi, "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, harga_satuan, subtotal) VALUES ('$id_pesanan', '$id_menu', '$jumlah_baru', '$harga_satuan', '$subtotal_baru')");
                        }
                    }
                }
            }
            
            // Hitung ulang total harga
            $total_baru = 0;
            $items_baru = mysqli_query($koneksi, "SELECT subtotal FROM detail_pesanan WHERE id_pesanan='$id_pesanan'");
            while ($item = mysqli_fetch_assoc($items_baru)) {
                $total_baru += $item['subtotal'];
            }
            
            // Update total harga
            mysqli_query($koneksi, "UPDATE pesanan SET total_harga='$total_baru' WHERE id_pesanan='$id_pesanan'");
            
            // Commit transaksi
            mysqli_commit($koneksi);
            
            // Redirect dengan pesan sukses
            header("Location: pesanan_saya.php?cari&no_hp=" . urlencode($no_hp) . "&msg=success_edit");
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = $e->getMessage();
        }
    }
}

// Proses hapus item dari pesanan
if (isset($_GET['hapus_item'])) {
    $id_detail = (int)$_GET['hapus_item'];
    
    // Ambil info item dulu
    $item_info = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM detail_pesanan WHERE id_detail='$id_detail'"));
    
    if ($item_info) {
        // Hapus item
        mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_detail='$id_detail'");
        
        // Hitung ulang total
        $total_baru = 0;
        $items_baru = mysqli_query($koneksi, "SELECT subtotal FROM detail_pesanan WHERE id_pesanan='$id_pesanan'");
        while ($item = mysqli_fetch_assoc($items_baru)) {
            $total_baru += $item['subtotal'];
        }
        mysqli_query($koneksi, "UPDATE pesanan SET total_harga='$total_baru' WHERE id_pesanan='$id_pesanan'");
        
        // Refresh halaman
        header("Location: edit_pesanan.php?id=$id_pesanan");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Edit Pesanan</title>
    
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
            --soft-bg: #f0f7ff;
        }

        body {
            background-color: #f5f7fa;
            font-family: 'Quicksand', sans-serif;
            padding-bottom: 2rem;
        }

        /* Navbar */
        .navbar {
            background: white !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 0.8rem 0;
            margin-bottom: 2rem;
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

        .page-header .order-code {
            color: var(--primary);
            background: var(--soft-bg);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 1rem;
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

        /* Alert */
        .alert-custom {
            border-radius: 16px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-custom.error {
            background: #fee9e7;
            border: 1px solid var(--danger);
            color: var(--danger);
        }

        .alert-custom i {
            font-size: 1.2rem;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            margin-bottom: 2rem;
        }

        .form-section {
            margin-bottom: 2.5rem;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border);
        }

        .section-title i {
            color: var(--primary);
        }

        /* Form Styles */
        .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .form-label i {
            color: var(--primary);
        }

        .form-control, .form-select {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 0.7rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s;
            font-family: 'Quicksand', sans-serif;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.1);
        }

        textarea.form-control {
            min-height: 80px;
        }

        /* Items Table */
        .items-container {
            background: var(--soft-bg);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }

        .items-table th {
            text-align: left;
            padding: 1rem 1rem;
            background: var(--soft-bg);
            color: var(--secondary);
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid var(--border);
        }

        .items-table td {
            padding: 1rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--border);
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .item-name {
            font-weight: 600;
            color: var(--secondary);
        }

        .item-price {
            color: var(--primary);
            font-weight: 600;
        }

        .item-subtotal {
            font-weight: 700;
            color: var(--primary);
        }

        .jumlah-input {
            width: 70px;
            text-align: center;
            border: 2px solid var(--border);
            border-radius: 8px;
            padding: 0.4rem;
            font-weight: 600;
        }

        .jumlah-input:focus {
            border-color: var(--primary);
            outline: none;
        }

        .btn-delete-item {
            color: var(--danger);
            background: #fee9e7;
            border: none;
            border-radius: 8px;
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete-item:hover {
            background: var(--danger);
            color: white;
        }

        .total-row {
            background: var(--soft-bg);
            font-weight: 700;
        }

        .total-row td {
            padding: 1rem;
        }

        .note-info {
            color: #8a9bb5;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        /* Add Menu Section */
        .add-menu-container {
            background: white;
            border: 2px dashed var(--border);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .add-menu-row {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .add-menu-group {
            flex: 2;
            min-width: 250px;
        }

        .add-menu-group.small {
            flex: 1;
            min-width: 100px;
        }

        .btn-add-menu {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 46px;
        }

        .btn-add-menu:hover {
            background: #219a52;
            transform: translateY(-2px);
        }

        .new-items-list {
            margin-top: 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .new-item-badge {
            background: #d4edda;
            color: #155724;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .new-item-badge .remove-item {
            color: #721c24;
            cursor: pointer;
            font-size: 1.2rem;
            line-height: 1;
            padding: 0 0.2rem;
        }

        .new-item-badge .remove-item:hover {
            color: var(--danger);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .btn-save {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            justify-content: center;
        }

        .btn-save:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: var(--soft-bg);
            color: var(--secondary);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            flex: 1;
            justify-content: center;
        }

        .btn-cancel:hover {
            background: var(--border);
            color: var(--secondary);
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

        /* Responsive */
        @media (max-width: 768px) {
            .form-container {
                padding: 1.5rem;
            }
            
            .items-table {
                font-size: 0.9rem;
            }
            
            .items-table th, .items-table td {
                padding: 0.8rem 0.5rem;
            }
            
            .jumlah-input {
                width: 50px;
            }
            
            .add-menu-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-add-menu {
                width: 100%;
                justify-content: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-egg-fried"></i>
                imay<span style="color: var(--accent)">eats</span>
            </a>
            <div class="ms-auto">
                <ul class="navbar-nav d-flex flex-row">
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
                        <a class="nav-link active" href="pesanan_saya.php">
                            <i class="bi bi-clipboard"></i> Pesanan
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
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h2>
                    <i class="bi bi-pencil-square"></i>
                    Edit Pesanan
                    <span class="order-code"><?php echo $pesanan['kode_pesanan']; ?></span>
                </h2>
                <a href="pesanan_saya.php?cari&no_hp=<?php echo urlencode($pesanan['no_hp_pemesan']); ?>" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert-custom error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <!-- Data Pemesan -->
            <div class="form-container">
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-person"></i>
                        Data Pemesan
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-person-badge"></i>
                                Nama Lengkap
                            </label>
                            <input type="text" name="nama_pemesan" class="form-control" value="<?php echo htmlspecialchars($pesanan['nama_pemesan']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-phone"></i>
                                No. HP
                            </label>
                            <input type="text" name="no_hp" class="form-control" value="<?php echo htmlspecialchars($pesanan['no_hp_pemesan']); ?>" required>
                        </div>
                    </div>
                </div>

                <!-- Detail Pesanan -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-truck"></i>
                        Detail Pesanan
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-shop"></i>
                                Jenis Pesanan
                            </label>
                            <select name="jenis_pesanan" id="jenis_pesanan" class="form-select" onchange="toggleAlamat()" required>
                                <option value="ambil" <?php echo $pesanan['jenis_pesanan'] == 'ambil' ? 'selected' : ''; ?>>Ambil di Tempat</option>
                                <option value="pesan_antar" <?php echo $pesanan['jenis_pesanan'] == 'pesan_antar' ? 'selected' : ''; ?>>Pesan Antar</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="alamat_container" style="<?php echo $pesanan['jenis_pesanan'] == 'pesan_antar' ? '' : 'display:none;'; ?>">
                            <label class="form-label">
                                <i class="bi bi-geo-alt"></i>
                                Alamat Pengiriman
                            </label>
                            <textarea name="alamat" class="form-control" rows="2"><?php echo htmlspecialchars($pesanan['alamat_pengiriman'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-credit-card"></i>
                        Metode Pembayaran
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-cash"></i>
                                Metode
                            </label>
                            <select name="metode_pembayaran" id="metode_pembayaran" class="form-select" onchange="toggleRekening()" required>
                                <option value="tunai" <?php echo $pesanan['metode_pembayaran'] == 'tunai' ? 'selected' : ''; ?>>Tunai (Bayar di Tempat)</option>
                                <option value="transfer" <?php echo $pesanan['metode_pembayaran'] == 'transfer' ? 'selected' : ''; ?>>Transfer Bank / E-Wallet</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="rekening_container" style="<?php echo $pesanan['metode_pembayaran'] == 'transfer' ? '' : 'display:none;'; ?>">
                            <label class="form-label">
                                <i class="bi bi-bank"></i>
                                Pilih Rekening
                            </label>
                            <select name="id_rekening" class="form-select">
                                <option value="">-- Pilih Rekening --</option>
                                <?php 
                                mysqli_data_seek($rekening, 0);
                                while ($r = mysqli_fetch_assoc($rekening)): 
                                ?>
                                    <option value="<?php echo $r['id_rekening']; ?>" <?php echo $pesanan['id_rekening'] == $r['id_rekening'] ? 'selected' : ''; ?>>
                                        <?php echo $r['nama']; ?> - <?php echo $r['nomor']; ?> (<?php echo $r['atas_nama']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Catatan -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-pencil"></i>
                        Catatan
                    </div>
                    <textarea name="catatan" class="form-control" rows="2"><?php echo htmlspecialchars($pesanan['catatan_pelanggan'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Item Pesanan -->
            <div class="form-container">
                <div class="section-title">
                    <i class="bi bi-basket"></i>
                    Item Pesanan
                </div>

                <div class="items-container">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Menu</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($items, 0);
                            $no = 1;
                            $total = 0;
                            while ($item = mysqli_fetch_assoc($items)): 
                                $total += $item['subtotal'];
                            ?>
                            <tr>
                                <td><?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                <td><span class="item-name"><?php echo $item['nama_menu']; ?></span></td>
                                <td><span class="item-price">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></span></td>
                                <td>
                                    <input type="number" name="item_jumlah[<?php echo $item['id_detail']; ?>]" value="<?php echo $item['jumlah']; ?>" min="0" class="jumlah-input" required>
                                </td>
                                <td><span class="item-subtotal">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span></td>
                                <td>
                                    <a href="edit_pesanan.php?id=<?php echo $id_pesanan; ?>&hapus_item=<?php echo $item['id_detail']; ?>" class="btn-delete-item" onclick="return confirm('Hapus item ini dari pesanan?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <tr class="total-row">
                                <td colspan="4" align="right"><strong>Total</strong></td>
                                <td colspan="2"><strong>Rp <?php echo number_format($total, 0, ',', '.'); ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="note-info mt-2">
                        <i class="bi bi-info-circle"></i> Isi jumlah 0 untuk menghapus item. Total akan dihitung ulang saat disimpan.
                    </div>
                </div>

                <!-- Tambah Menu Baru -->
                <div class="add-menu-container">
                    <h5 class="mb-3">
                        <i class="bi bi-plus-circle text-success"></i>
                        Tambah Menu Baru
                    </h5>
                    <div class="add-menu-row">
                        <div class="add-menu-group">
                            <label class="form-label">
                                <i class="bi bi-menu-app"></i>
                                Pilih Menu
                            </label>
                            <select id="menu_pilihan" class="form-select">
                                <option value="">-- Pilih Menu --</option>
                                <?php 
                                mysqli_data_seek($menu_all, 0);
                                while ($m = mysqli_fetch_assoc($menu_all)): 
                                ?>
                                    <option value="<?php echo $m['id_menu']; ?>" data-harga="<?php echo $m['harga']; ?>">
                                        <?php echo $m['nama_menu']; ?> - Rp <?php echo number_format($m['harga'], 0, ',', '.'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="add-menu-group small">
                            <label class="form-label">
                                <i class="bi bi-sort-numeric-up"></i>
                                Jumlah
                            </label>
                            <input type="number" id="jumlah_baru" value="1" min="1" class="form-control">
                        </div>
                        <button type="button" onclick="tambahMenu()" class="btn-add-menu">
                            <i class="bi bi-plus-lg"></i>
                            Tambah
                        </button>
                    </div>
                    <div id="menu_baru_container" class="new-items-list"></div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button type="submit" name="update_pesanan" class="btn-save">
                        <i class="bi bi-check-circle"></i>
                        Simpan Perubahan
                    </button>
                    <a href="pesanan_saya.php?cari&no_hp=<?php echo urlencode($pesanan['no_hp_pemesan']); ?>" class="btn-cancel">
                        <i class="bi bi-x-circle"></i>
                        Batal
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>
                <i class="bi bi-c-circle me-1"></i>
                2024 Imay Eats. All rights reserved.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function toggleAlamat() {
            var jenis = document.getElementById('jenis_pesanan').value;
            var alamatContainer = document.getElementById('alamat_container');
            if (jenis == 'pesan_antar') {
                alamatContainer.style.display = 'block';
            } else {
                alamatContainer.style.display = 'none';
            }
        }
        
        function toggleRekening() {
            var metode = document.getElementById('metode_pembayaran').value;
            var rekeningContainer = document.getElementById('rekening_container');
            if (metode == 'transfer') {
                rekeningContainer.style.display = 'block';
            } else {
                rekeningContainer.style.display = 'none';
            }
        }
        
        function tambahMenu() {
            var select = document.getElementById('menu_pilihan');
            var id_menu = select.value;
            var jumlah = document.getElementById('jumlah_baru').value;
            
            if (!id_menu) {
                alert('Pilih menu terlebih dahulu!');
                return;
            }
            
            if (jumlah < 1) {
                alert('Jumlah minimal 1!');
                return;
            }
            
            var option = select.options[select.selectedIndex];
            var nama_menu = option.text.split(' - ')[0];
            
            // Cek apakah menu sudah ada di container
            var existing = document.querySelector('input[name="item_baru[' + id_menu + ']"]');
            if (existing) {
                alert('Menu ini sudah ada! Silakan edit jumlah di tabel item pesanan.');
                return;
            }
            
            // Tambah ke container
            var container = document.getElementById('menu_baru_container');
            var div = document.createElement('div');
            div.className = 'new-item-badge';
            div.innerHTML = '<input type="hidden" name="item_baru[' + id_menu + ']" value="' + jumlah + '">' +
                            '<span>' + nama_menu + ' x' + jumlah + '</span>' +
                            '<span class="remove-item" onclick="this.parentElement.remove()">×</span>';
            container.appendChild(div);
            
            // Reset select
            select.value = '';
            document.getElementById('jumlah_baru').value = 1;
        }
    </script>
</body>
</html>