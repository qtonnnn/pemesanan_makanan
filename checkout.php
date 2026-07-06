<?php
include 'config/koneksi.php';
session_start();

if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

// Cek apakah keranjang kosong
$cek_keranjang = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM keranjang_sementara WHERE session_id='{$_SESSION['session_id']}'");
$data = mysqli_fetch_assoc($cek_keranjang);

if ($data['total'] == 0) {
    header('Location: keranjang.php');
    exit;
}

// Ambil total keranjang dan detail item
$total = 0;
$items = [];
$keranjang = mysqli_query($koneksi, "SELECT k.*, m.nama_menu, m.harga FROM keranjang_sementara k JOIN menu m ON k.id_menu=m.id_menu WHERE k.session_id='{$_SESSION['session_id']}'");
while ($item = mysqli_fetch_assoc($keranjang)) {
    $subtotal = $item['harga'] * $item['jumlah'];
    $total += $subtotal;
    $items[] = $item;
}

// Ambil data rekening aktif
$rekening = mysqli_query($koneksi, "SELECT * FROM rekening WHERE aktif=1 ORDER BY urutan, nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Checkout</title>
    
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

        /* Total Card */
        .total-card {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 20px;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 10px 25px rgba(74, 144, 226, 0.3);
        }

        .total-label {
            font-size: 1.1rem;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .total-amount {
            font-size: 2.2rem;
            font-weight: 700;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
        }

        /* Order Summary */
        .order-summary {
            background: var(--soft-bg);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(74, 144, 226, 0.1);
        }

        .summary-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px dashed var(--border);
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .item-name {
            font-weight: 500;
            color: var(--secondary);
        }

        .item-qty {
            color: #8a9bb5;
            font-size: 0.9rem;
        }

        .item-subtotal {
            font-weight: 600;
            color: var(--primary);
        }

        /* Form Styles */
        .form-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1.2rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }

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
            border-radius: 16px;
            padding: 0.8rem 1.2rem;
            font-size: 1rem;
            transition: all 0.2s;
            font-family: 'Quicksand', sans-serif;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.1);
        }

        textarea.form-control {
            min-height: 100px;
        }

        /* Radio & Checkbox Styles */
        .payment-option {
            border: 2px solid var(--border);
            border-radius: 16px;
            padding: 1rem;
            margin-bottom: 0.8rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .payment-option:hover {
            border-color: var(--primary);
            background: var(--soft-bg);
        }

        .payment-option.selected {
            border-color: var(--primary);
            background: var(--soft-bg);
        }

        .payment-option input[type="radio"] {
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
        }

        .payment-option label {
            font-weight: 600;
            color: var(--secondary);
            margin: 0;
            cursor: pointer;
            flex: 1;
        }

        .payment-icon {
            font-size: 1.5rem;
        }

        /* Transfer Section */
        .transfer-section {
            background: var(--soft-bg);
            border-radius: 20px;
            padding: 1.5rem;
            margin-top: 1rem;
            border: 2px solid var(--primary);
        }

        .rekening-select {
            width: 100%;
            padding: 0.8rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-family: 'Quicksand', sans-serif;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .rekening-detail {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            margin: 1rem 0;
            border: 1px solid var(--border);
        }

        .rekening-detail table {
            width: 100%;
        }

        .rekening-detail td {
            padding: 0.5rem;
            color: var(--secondary);
        }

        .rekening-detail td:first-child {
            color: #8a9bb5;
            width: 120px;
        }

        .rekening-detail strong {
            color: var(--primary);
        }

        .file-upload {
            border: 2px dashed var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            background: white;
            cursor: pointer;
            transition: all 0.2s;
        }

        .file-upload:hover {
            border-color: var(--primary);
            background: var(--soft-bg);
        }

        .file-upload i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .file-upload small {
            color: #8a9bb5;
            display: block;
            margin-top: 0.5rem;
        }

        /* Submit Button */
        .submit-btn {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 1.2rem 3rem;
            font-weight: 700;
            font-size: 1.2rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            margin-top: 1rem;
        }

        .submit-btn:hover {
            background: #219a52;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.3);
        }

        /* Alert No Rekening */
        .alert-no-rekening {
            background: #fee9e7;
            border: 1px solid var(--danger);
            border-radius: 16px;
            padding: 1.2rem;
            color: var(--danger);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 1rem 0;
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
            .total-card {
                flex-direction: column;
                text-align: center;
            }
            
            .form-container {
                padding: 1.5rem;
            }
            
            .rekening-detail td {
                display: block;
                padding: 0.3rem 0;
            }
            
            .rekening-detail td:first-child {
                width: auto;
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
                        <a class="nav-link active" href="checkout.php">
                            <i class="bi bi-credit-card"></i> Checkout
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pesanan_saya.php">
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
                <i class="bi bi-credit-card"></i>
                Checkout
            </h2>
            <a href="keranjang.php" class="btn-back">
                <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
            </a>
        </div>

        <!-- Total Card -->
        <div class="total-card">
            <div class="total-label">
                <i class="bi bi-bag"></i>
                Total Belanja
            </div>
            <div class="total-amount">
                Rp <?php echo number_format($total, 0, ',', '.'); ?>
            </div>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <form action="proses.php" method="POST" enctype="multipart/form-data">

                <!-- Order Summary -->
                <div class="order-summary">
                    <div class="summary-title">
                        <i class="bi bi-receipt"></i>
                        Ringkasan Pesanan
                    </div>
                    <?php foreach ($items as $item): ?>
                    <div class="summary-item">
                        <div>
                            <span class="item-name"><?php echo htmlspecialchars($item['nama_menu']); ?></span>
                            <span class="item-qty"> x<?php echo $item['jumlah']; ?></span>
                        </div>
                        <span class="item-subtotal">Rp <?php echo number_format($item['harga'] * $item['jumlah'], 0, ',', '.'); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Informasi Pemesan -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-person"></i>
                        Informasi Pemesan
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-person-badge"></i>
                                Nama Lengkap
                            </label>
                            <input type="text" name="nama_pemesan" class="form-control" placeholder="Masukkan nama lengkap" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-phone"></i>
                                No. HP
                            </label>
                            <input type="text" name="no_hp" class="form-control" placeholder="Contoh: 081234567890" required>
                        </div>
                    </div>
                </div>

                <!-- Jenis Pesanan -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-truck"></i>
                        Jenis Pesanan
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <select name="jenis_pesanan" id="jenis_pesanan" class="form-select" onchange="toggleAlamat()" required>
                                <option value="ambil">Ambil di Tempat</option>
                                <option value="pesan_antar">Pesan Antar</option>
                            </select>
                        </div>
                    </div>
                    <div id="alamat_row" style="display: none; margin-top: 1rem;">
                        <label class="form-label">
                            <i class="bi bi-geo-alt"></i>
                            Alamat Pengiriman
                        </label>
                        <textarea name="alamat" id="alamat" class="form-control" rows="3" placeholder="Masukkan alamat lengkap"></textarea>
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-credit-card"></i>
                        Metode Pembayaran
                    </div>

                    <!-- Tunai -->
                    <div class="payment-option" onclick="selectPayment('tunai')">
                        <input type="radio" name="metode_pembayaran" id="tunai" value="tunai" onchange="toggleMetodeTransfer()" checked>
                        <label for="tunai">
                            <i class="bi bi-cash payment-icon"></i>
                            Tunai (Bayar di Tempat)
                        </label>
                    </div>

                    <!-- Transfer -->
                    <div class="payment-option" onclick="selectPayment('transfer')">
                        <input type="radio" name="metode_pembayaran" id="transfer" value="transfer" onchange="toggleMetodeTransfer()">
                        <label for="transfer">
                            <i class="bi bi-bank payment-icon"></i>
                            Transfer Bank / E-Wallet
                        </label>
                    </div>

                    <!-- SECTION TRANSFER -->
                    <div id="transfer_section" style="display: none;">
                        <div class="transfer-section">
                            <h4 style="margin-bottom: 1rem;">Pilih Tujuan Transfer</h4>
                            
                            <?php if (mysqli_num_rows($rekening) > 0): ?>
                                <select name="id_rekening" id="id_rekening" class="rekening-select" onchange="updateRekeningInfo()">
                                    <option value="">-- Pilih Metode Pembayaran --</option>
                                    <?php 
                                    mysqli_data_seek($rekening, 0);
                                    while ($r = mysqli_fetch_assoc($rekening)): 
                                    ?>
                                    <option value="<?php echo $r['id_rekening']; ?>"
                                            data-tipe="<?php echo $r['tipe']; ?>"
                                            data-nomor="<?php echo $r['nomor']; ?>"
                                            data-atas-nama="<?php echo $r['atas_nama']; ?>">
                                        <?php echo $r['tipe'] == 'bank' ? '🏦' : '📱'; ?>
                                        <?php echo $r['nama']; ?> - <?php echo $r['nomor']; ?> (a.n <?php echo $r['atas_nama']; ?>)
                                    </option>
                                    <?php endwhile; ?>
                                </select>

                                <div id="rekening_detail" class="rekening-detail">
                                    <!-- Akan diisi JavaScript -->
                                </div>

                                <div class="file-upload" onclick="document.getElementById('bukti_transfer').click()">
                                    <i class="bi bi-cloud-upload"></i>
                                    <div>Klik untuk upload bukti transfer</div>
                                    <small>Format: JPG, PNG, GIF (maks 2MB, opsional)</small>
                                    <input type="file" name="bukti_transfer" id="bukti_transfer" accept="image/*" style="display: none;" onchange="updateFileName(this)">
                                </div>
                                <small id="file-name" style="display: none; margin-top: 0.5rem; color: var(--primary);">
                                    <i class="bi bi-check-circle"></i> File dipilih: <span></span>
                                </small>
                                
                                <!-- Preview Gambar -->
                                <div id="preview-container" style="display: none; margin-top: 1rem; text-align: center;">
                                    <img id="image-preview" src="#" alt="Preview Bukti Transfer" 
                                         style="max-width: 100%; max-height: 300px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: 2px solid var(--border); padding: 5px; background: white;">
                                </div>

                            <?php else: ?>
                                <div class="alert-no-rekening">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                    <div>
                                        <strong>Maaf,</strong> belum ada metode transfer tersedia. 
                                        Silahkan hubungi admin atau pilih pembayaran tunai.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Catatan -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="bi bi-pencil"></i>
                        Catatan (Opsional)
                    </div>
                    <textarea name="catatan" class="form-control" rows="3" 
                              placeholder="Contoh: Tidak pakai bawang, level pedas 3, request tambahan, dll"></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="checkout" class="submit-btn">
                    <i class="bi bi-check-circle"></i>
                    Buat Pesanan
                </button>
            </form>
        </div>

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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Fungsi untuk toggle alamat
        function toggleAlamat() {
            var jenis = document.getElementById('jenis_pesanan').value;
            var alamatRow = document.getElementById('alamat_row');
            var alamat = document.getElementById('alamat');
            
            if (jenis === 'pesan_antar') {
                alamatRow.style.display = 'block';
                alamat.required = true;
            } else {
                alamatRow.style.display = 'none';
                alamat.required = false;
            }
        }
        
        // Fungsi untuk toggle metode transfer
        function toggleMetodeTransfer() {
            var metode = document.querySelector('input[name="metode_pembayaran"]:checked');
            var transferSection = document.getElementById('transfer_section');
            
            if (metode && metode.value === 'transfer') {
                transferSection.style.display = 'block';
                if (document.getElementById('id_rekening')) {
                    document.getElementById('id_rekening').required = true;
                }
            } else {
                transferSection.style.display = 'none';
                if (document.getElementById('id_rekening')) {
                    document.getElementById('id_rekening').required = false;
                }
            }
        }
        
        // Fungsi untuk update detail rekening
        function updateRekeningInfo() {
            var select = document.getElementById('id_rekening');
            if (!select) return;
            
            var selectedOption = select.options[select.selectedIndex];
            var infoDiv = document.getElementById('rekening_detail');
            var total = <?php echo $total; ?>;
            
            if (selectedOption.value) {
                var nomor = selectedOption.getAttribute('data-nomor');
                var atas_nama = selectedOption.getAttribute('data-atas-nama');
                var tipe = selectedOption.getAttribute('data-tipe');
                
                var html = '<table>';
                html += '<tr><td>Nomor</td><td>: <strong>' + nomor + '</strong></td></tr>';
                html += '<tr><td>Atas Nama</td><td>: ' + atas_nama + '</td></tr>';
                html += '<tr><td>Tipe</td><td>: ' + (tipe == 'bank' ? '🏦 Bank' : '📱 E-Wallet') + '</td></tr>';
                html += '<tr><td>Total Transfer</td><td>: <span style="color: var(--primary); font-weight: 700; font-size: 1.2rem;">Rp ' + total.toLocaleString('id-ID') + '</span></td></tr>';
                html += '</table>';
                
                infoDiv.innerHTML = html;
            } else {
                infoDiv.innerHTML = '';
            }
        }
        
        // Fungsi untuk select payment option
        function selectPayment(value) {
            document.getElementById(value).checked = true;
            toggleMetodeTransfer();
            
            // Update class selected
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
        
        // Fungsi untuk menampilkan nama file dan preview gambar
        function updateFileName(input) {
            var fileName = document.getElementById('file-name');
            var span = fileName.querySelector('span');
            var previewContainer = document.getElementById('preview-container');
            var imagePreview = document.getElementById('image-preview');
            
            if (input.files && input.files[0]) {
                var file = input.files[0];
                span.textContent = file.name;
                fileName.style.display = 'block';
                
                // Cek apakah file adalah gambar
                if (file.type.match('image.*')) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        previewContainer.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                } else {
                    previewContainer.style.display = 'none';
                }
            } else {
                fileName.style.display = 'none';
                previewContainer.style.display = 'none';
            }
        }
        
        // Panggil fungsi saat halaman dimuat
        window.onload = function() {
            toggleAlamat();
            toggleMetodeTransfer();
            
            // Set class selected untuk payment option yang checked
            var checkedPayment = document.querySelector('input[name="metode_pembayaran"]:checked');
            if (checkedPayment) {
                checkedPayment.closest('.payment-option').classList.add('selected');
            }
        };
    </script>
</body>
</html>