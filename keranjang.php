<?php
include 'config/koneksi.php';
session_start();

// Generate session_id jika belum ada
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

// Ambil isi keranjang
$keranjang = mysqli_query($koneksi, "SELECT k.*, m.nama_menu, m.harga 
                                      FROM keranjang_sementara k 
                                      JOIN menu m ON k.id_menu = m.id_menu 
                                      WHERE k.session_id = '{$_SESSION['session_id']}'");

// Ambil no_hp dari parameter URL (untuk cek pesanan aktif saat checkout)
$no_hp_terakhir = isset($_GET['no_hp']) ? mysqli_real_escape_string($koneksi, $_GET['no_hp']) : '';

// Cek pesanan aktif (jika no_hp ada di URL)
$pesanan_aktif = null;
if ($no_hp_terakhir) {
    $cek_aktif = mysqli_query($koneksi, "
        SELECT status FROM pesanan 
        WHERE no_hp_pemesan='$no_hp_terakhir' 
        AND status NOT IN ('selesai', 'dibatalkan')
    ");
    if (mysqli_num_rows($cek_aktif) > 0) {
        $pesanan_aktif = mysqli_fetch_assoc($cek_aktif);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Keranjang Belanja</title>
    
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

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-header {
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

        .btn-header:hover {
            background: var(--soft-bg);
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-header.primary {
            background: var(--primary);
            color: white;
            border: none;
        }

        .btn-header.primary:hover {
            background: var(--primary-dark);
        }

        .btn-header.danger {
            color: var(--danger);
            border-color: rgba(231, 76, 60, 0.3);
        }

        .btn-header.danger:hover {
            background: #fee9e7;
            border-color: var(--danger);
        }

        /* Alert Box */
        .alert-custom {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 16px;
            padding: 1.2rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #856404;
        }

        .alert-custom i {
            font-size: 1.8rem;
            color: #ffc107;
        }

        .alert-custom a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }

        .alert-custom a:hover {
            text-decoration: underline;
        }

        /* Cart Table */
        .cart-container {
            background: white;
            border-radius: 30px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            overflow-x: auto;
        }

        .cart-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 1rem;
        }

        .cart-table th {
            text-align: left;
            padding: 1rem 1rem;
            color: #8a9bb5;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border);
        }

        .cart-table td {
            padding: 1rem 1rem;
            vertical-align: middle;
            color: var(--secondary);
            font-weight: 500;
        }

        .cart-item {
            background: white;
            border-radius: 16px;
            transition: all 0.2s;
            border: 1px solid transparent;
        }

        .cart-item:hover {
            background: #fcfcfc;
            border-color: var(--border);
        }

        .item-number {
            color: #8a9bb5;
            font-size: 0.9rem;
        }

        .item-name {
            font-weight: 600;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item-name i {
            color: var(--primary);
            font-size: 1.2rem;
        }

        .item-price, .item-subtotal {
            font-weight: 600;
            color: var(--primary);
        }

        /* Form Update Jumlah - Tanpa Tombol */
        .update-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .jumlah-input {
            width: 80px;
            text-align: center;
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 0.6rem 0.3rem;
            font-weight: 600;
            color: var(--secondary);
            transition: all 0.2s;
            font-size: 1rem;
        }

        .jumlah-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.1);
        }

        .jumlah-input.loading {
            background-color: var(--soft-bg);
            opacity: 0.7;
        }

        .update-status {
            font-size: 0.8rem;
            color: var(--success);
            margin-left: 5px;
            display: inline-block;
            animation: fadeInOut 2s ease;
        }

        @keyframes fadeInOut {
            0% { opacity: 0; }
            20% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; }
        }

        .btn-delete {
            color: var(--danger);
            background: #fee9e7;
            border-radius: 12px;
            padding: 0.5rem 1rem;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }

        .btn-delete:hover {
            background: var(--danger);
            color: white;
        }

        /* Cart Footer */
        .cart-footer {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .total-section {
            text-align: right;
        }

        .total-label {
            font-size: 1rem;
            color: #8a9bb5;
            margin-bottom: 0.3rem;
        }

        .total-amount {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1;
            transition: all 0.3s ease;
        }

        .total-amount.updating {
            transform: scale(1.05);
            color: var(--success);
        }

        .checkout-btn {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 20px;
            padding: 1rem 3rem;
            font-weight: 700;
            font-size: 1.2rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .checkout-btn:hover {
            background: #219a52;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.3);
            color: white;
        }

        .checkout-btn:disabled {
            background: #b0c4de;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border);
        }

        .empty-cart i {
            font-size: 5rem;
            color: #d0d9e5;
            margin-bottom: 1.5rem;
        }

        .empty-cart h3 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 1rem;
        }

        .empty-cart p {
            color: #8a9bb5;
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .btn-shop {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 1rem 3rem;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .btn-shop:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(74, 144, 226, 0.3);
            color: white;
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
            .page-header {
                flex-direction: column;
                align-items: start;
            }
            
            .cart-table td {
                padding: 1rem 0.5rem;
            }
            
            .update-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .jumlah-input {
                width: 100%;
            }
            
            .cart-footer {
                flex-direction: column;
                text-align: center;
            }
            
            .total-section {
                text-align: center;
            }
            
            .checkout-btn {
                width: 100%;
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
                        <a class="nav-link active" href="keranjang.php">
                            <i class="bi bi-cart"></i> Keranjang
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
                <i class="bi bi-cart-check"></i>
                Keranjang Belanja
            </h2>
            <div class="header-actions">
                <a href="index.php" class="btn-header">
                    <i class="bi bi-arrow-left"></i> Lanjut Belanja
                </a>
                <?php if (mysqli_num_rows($keranjang) > 0): ?>
                <a href="proses.php?kosongkan_keranjang=1" class="btn-header danger" onclick="return confirm('Yakin ingin mengosongkan keranjang?')">
                    <i class="bi bi-trash"></i> Kosongkan
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cek Pesanan Aktif (hanya muncul jika ada parameter no_hp di URL) -->
        <?php if ($pesanan_aktif): ?>
            <?php 
            $status_text = [
                'pesanan_dalam_antrian' => 'Dalam Antrian',
                'pesanan_diproses' => 'Diproses',
                'pesanan_siap_diambil' => 'Siap Diambil',
                'pesanan_diantar' => 'Diantar'
            ];
            $status_sekarang = $status_text[$pesanan_aktif['status']] ?? $pesanan_aktif['status'];
            ?>
            <div class="alert-custom">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>Peringatan:</strong> Anda tidak dapat checkout karena masih ada pesanan aktif dengan status: 
                    <strong><?php echo $status_sekarang; ?></strong>.<br>
                    Silakan selesaikan atau batalkan pesanan tersebut terlebih dahulu di halaman 
                    <a href="pesanan_saya.php?cari&no_hp=<?php echo urlencode($no_hp_terakhir); ?>">Pesanan Saya</a>.
                </div>
            </div>
        <?php endif; ?>

        <!-- Cart Content -->
        <?php if (mysqli_num_rows($keranjang) > 0): ?>
            <div class="cart-container">
                <table class="cart-table">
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
                    <tbody id="cart-items">
                        <?php 
                        $no = 1;
                        $total = 0;
                        while ($item = mysqli_fetch_assoc($keranjang)): 
                            $subtotal = $item['harga'] * $item['jumlah'];
                            $total += $subtotal;
                        ?>
                        <tr class="cart-item" data-id="<?php echo $item['id_keranjang']; ?>" data-harga="<?php echo $item['harga']; ?>">
                            <td>
                                <span class="item-number">#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></span>
                            </td>
                            <td>
                                <div class="item-name">
                                    <i class="bi bi-egg-fried"></i>
                                    <?php echo htmlspecialchars($item['nama_menu']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="item-price">Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></span>
                            </td>
                            <td>
                                <div class="update-form">
                                    <input type="number" 
                                           class="jumlah-input" 
                                           value="<?php echo $item['jumlah']; ?>" 
                                           min="0" 
                                           data-id="<?php echo $item['id_keranjang']; ?>"
                                           data-original="<?php echo $item['jumlah']; ?>"
                                           required>
                                    <span class="update-status" style="display: none;">
                                        <i class="bi bi-check-circle-fill"></i>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="item-subtotal" id="subtotal-<?php echo $item['id_keranjang']; ?>">
                                    Rp <?php echo number_format($subtotal, 0, ',', '.'); ?>
                                </span>
                            </td>
                            <td>
                                <a href="proses.php?hapus_keranjang=<?php echo $item['id_keranjang']; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('Hapus item ini dari keranjang?')">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <!-- Cart Footer -->
                <div class="cart-footer">
                    <div class="total-section">
                        <div class="total-label">Total Belanja</div>
                        <div class="total-amount" id="total-amount">
                            Rp <?php echo number_format($total, 0, ',', '.'); ?>
                        </div>
                    </div>
                    <?php if ($pesanan_aktif): ?>
                        <button class="checkout-btn" disabled>
                            <i class="bi bi-lock-fill"></i> Checkout (Terkunci)
                        </button>
                    <?php else: ?>
                        <a href="checkout.php" class="checkout-btn">
                            <i class="bi bi-arrow-right-circle"></i> Lanjut Checkout
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- Empty Cart -->
            <div class="empty-cart">
                <i class="bi bi-cart-x"></i>
                <h3>Keranjang Masih Kosong</h3>
                <p>Yuk, tambah menu favoritmu dari halaman menu</p>
                <a href="index.php" class="btn-shop">
                    <i class="bi bi-shop"></i> Mulai Belanja
                </a>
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script untuk update otomatis -->
    <script>
        // Variabel untuk menyimpan timeout
        let updateTimeout = null;
        
        // Fungsi untuk format angka ke Rupiah
        function formatRupiah(angka) {
            return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Fungsi untuk update total
        function updateTotal() {
            let total = 0;
            document.querySelectorAll('.cart-item').forEach(item => {
                const subtotalElement = item.querySelector('.item-subtotal');
                const subtotalText = subtotalElement.textContent.replace('Rp ', '').replace(/\./g, '');
                total += parseInt(subtotalText) || 0;
            });
            
            const totalElement = document.getElementById('total-amount');
            totalElement.textContent = formatRupiah(total);
            totalElement.classList.add('updating');
            setTimeout(() => totalElement.classList.remove('updating'), 300);
        }

        // Fungsi untuk update ke server
        function updateToServer(idKeranjang, jumlah) {
            // Buat form data
            const formData = new FormData();
            formData.append('id_keranjang', idKeranjang);
            formData.append('jumlah', jumlah);
            formData.append('update_keranjang', '1');

            // Kirim request ke server
            fetch('proses.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // Tampilkan status sukses
                const statusSpan = document.querySelector(`.jumlah-input[data-id="${idKeranjang}"]`).nextElementSibling;
                statusSpan.style.display = 'inline-block';
                setTimeout(() => {
                    statusSpan.style.display = 'none';
                }, 2000);
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Gagal mengupdate keranjang. Silakan coba lagi.');
            });
        }

        // Event listener untuk semua input jumlah
        document.querySelectorAll('.jumlah-input').forEach(input => {
            input.addEventListener('input', function() {
                const idKeranjang = this.dataset.id;
                const harga = this.closest('tr').dataset.harga;
                const jumlahBaru = parseInt(this.value) || 0;
                
                // Validasi
                if (jumlahBaru < 0) {
                    this.value = 0;
                    return;
                }

                // Hitung subtotal baru
                const subtotal = harga * jumlahBaru;
                const subtotalElement = document.getElementById(`subtotal-${idKeranjang}`);
                subtotalElement.textContent = formatRupiah(subtotal);

                // Update total
                updateTotal();

                // Tampilkan efek loading
                this.classList.add('loading');

                // Hapus timeout sebelumnya
                if (updateTimeout) {
                    clearTimeout(updateTimeout);
                }

                // Set timeout baru untuk update ke server
                updateTimeout = setTimeout(() => {
                    updateToServer(idKeranjang, jumlahBaru);
                    this.classList.remove('loading');
                }, 1000); // Delay 1 detik setelah user selesai mengetik
            });

            // Validasi saat input kehilangan fokus
            input.addEventListener('blur', function() {
                if (this.value === '' || parseInt(this.value) < 0) {
                    this.value = 0;
                    // Trigger update manual
                    const event = new Event('input');
                    this.dispatchEvent(event);
                }
            });
        });

        // Konfirmasi jika jumlah diubah menjadi 0
        document.querySelectorAll('.jumlah-input').forEach(input => {
            input.addEventListener('change', function() {
                const jumlahBaru = parseInt(this.value) || 0;
                if (jumlahBaru === 0) {
                    if (!confirm('Jumlah 0 akan menghapus item. Lanjutkan?')) {
                        // Kembalikan ke nilai original
                        this.value = this.dataset.original;
                        // Trigger update manual
                        const event = new Event('input');
                        this.dispatchEvent(event);
                    } else {
                        // Update original value
                        this.dataset.original = '0';
                    }
                } else {
                    // Update original value
                    this.dataset.original = jumlahBaru;
                }
            });
        });
    </script>
</body>
</html>