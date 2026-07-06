<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'config/koneksi.php';
session_start();

// Ambil menu berdasarkan kategori (hanya Makanan dan Minuman)
$makanan = mysqli_query($koneksi, "SELECT * FROM menu WHERE ketersediaan=1 AND kategori='Makanan' ORDER BY nama_menu");
$minuman = mysqli_query($koneksi, "SELECT * FROM menu WHERE ketersediaan=1 AND kategori='Minuman' ORDER BY nama_menu");

// Hitung jumlah per kategori
$jml_makanan = mysqli_num_rows($makanan);
$jml_minuman = mysqli_num_rows($minuman);

// Hitung total item di keranjang untuk badge
$total_keranjang = 0;
if (isset($_SESSION['session_id'])) {
    $query_keranjang = mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM keranjang_sementara WHERE session_id='{$_SESSION['session_id']}'");
    $data_keranjang = mysqli_fetch_assoc($query_keranjang);
    $total_keranjang = $data_keranjang['total'] ?? 0;
}

// Fungsi untuk mendapatkan foto menu (gunakan upload jika ada, fallback ke placeholder)
function getMenuImage($gambar, $nama_menu, $kategori) {
    // Jika ada gambar yang diupload, gunakan itu
    if ($gambar && file_exists('uploads/' . $gambar)) {
        return 'uploads/' . $gambar;
    }
    
    // Gunakan placeholder API untuk gambar makanan
    if ($kategori == 'Makanan' || strtolower($kategori) == 'makanan') {
        return "https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&h=300&fit=crop&auto=format";
    } else {
        return "https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&h=300&fit=crop&auto=format";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Imay Eats - Pesan Makanan & Minuman</title>
    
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
            --success: #27ae60;
            --soft-bg: #f0f7ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: #f8fafc;
            font-family: 'Quicksand', sans-serif;
            padding-bottom: 80px; /* Ruang untuk floating button */
        }

        /* Navbar */
        .navbar {
            background: white !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 0.8rem 0;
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
            padding: 0.5rem 1rem !important;
            border-radius: 50px;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .nav-link:hover {
            background: var(--soft-bg);
            color: var(--primary) !important;
        }

        .nav-link i {
            margin-right: 5px;
            color: var(--primary);
        }

        /* Hero Section - lebih kecil di mobile */
        .hero-section {
            background: linear-gradient(135deg, var(--soft-bg) 0%, #ffffff 100%);
            padding: 2rem 1rem;
            border-radius: 20px;
            margin: 1rem 0;
            border: 1px solid rgba(74, 144, 226, 0.1);
        }

        .hero-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 0.8rem;
        }

        .hero-title span {
            color: var(--primary);
            background: white;
            padding: 0.2rem 1.2rem;
            border-radius: 50px;
            display: inline-block;
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.1);
        }

        .hero-subtitle {
            color: #5a6a7a;
            font-size: 1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Category Tabs - scroll horizontal */
        .category-tabs {
            background: white;
            padding: 0.5rem;
            border-radius: 50px;
            border: 1px solid var(--border);
            display: inline-flex;
            margin: 1rem auto;
            box-shadow: 0 5px 15px rgba(0,0,0,0.03);
            width: 100%;
            overflow-x: auto;
            white-space: nowrap;
            flex-wrap: nowrap;
            -webkit-overflow-scrolling: touch;
        }

        .category-tab {
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            color: var(--secondary);
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .category-tab i {
            font-size: 1.1rem;
            color: var(--primary);
        }

        .category-tab.active {
            background: var(--primary);
            color: white;
        }

        .category-tab.active i {
            color: white;
        }

        .category-tab .badge {
            background: rgba(0,0,0,0.08);
            color: var(--secondary);
            margin-left: 5px;
            font-weight: 500;
        }

        .category-tab.active .badge {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* Menu Header */
        .menu-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 1.5rem 0 1rem;
        }

        .menu-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .menu-header h3 i {
            color: var(--primary);
        }

        .menu-header .text-muted {
            font-size: 0.85rem;
        }

        /* Card Styling - Compact untuk mobile */
        .card {
            border: none;
            border-radius: 16px;
            transition: all 0.2s ease;
            height: 100%;
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.03);
            overflow: hidden;
        }

        .card:active {
            transform: scale(0.98);
        }

        /* Card Image - lebih kecil untuk grid 2 kolom */
        .card-img-wrapper {
            position: relative;
            height: 120px;
            overflow: hidden;
            background: var(--soft-bg);
        }

        .card-img-top {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-category-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: rgba(255,255,255,0.95);
            color: var(--primary);
            padding: 0.2rem 0.6rem;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 3px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .card-number {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--primary);
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(74, 144, 226, 0.3);
        }

        .card-body {
            padding: 0.8rem;
        }

        .card-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--secondary);
            margin-bottom: 0.3rem;
            line-height: 1.3;
            height: 2.4rem;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .card-text {
            display: none; /* Sembunyikan deskripsi di mobile */
        }

        .price {
            font-size: 1rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .price small {
            font-size: 0.65rem;
            font-weight: 500;
            color: #95a5a6;
        }

        /* Order Form - compact */
        .order-form {
            display: flex;
            gap: 4px;
        }

        .jumlah-input {
            width: 45px;
            text-align: center;
            border: 1px solid #eef2f6;
            border-radius: 8px;
            padding: 0.3rem 0;
            font-weight: 600;
            color: var(--secondary);
            font-size: 0.8rem;
        }

        .jumlah-input:focus {
            border-color: var(--primary);
            outline: none;
        }

        .btn-order {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.3rem 0.5rem;
            font-weight: 600;
            font-size: 0.7rem;
            transition: all 0.2s;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
            white-space: nowrap;
        }

        .btn-order i {
            font-size: 0.8rem;
        }

        /* Grid untuk mobile - 2 kolom */
        .row.g-4 {
            --bs-gutter-y: 0.8rem;
            --bs-gutter-x: 0.8rem;
        }

        /* FLOATING CART BUTTON */
        .floating-cart {
            position: fixed;
            bottom: 20px;
            right: 20px;
            left: 20px;
            background: var(--success);
            color: white;
            border-radius: 60px;
            padding: 0.8rem 1.5rem;
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.4);
            display: none; /* Default hidden, muncul di mobile */
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            z-index: 9999;
            border: 2px solid white;
            animation: slideUp 0.3s ease-out;
            max-width: 400px;
            margin: 0 auto;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .floating-cart-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .floating-cart-icon {
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .floating-cart-info {
            display: flex;
            flex-direction: column;
        }

        .floating-cart-label {
            font-size: 0.75rem;
            opacity: 0.9;
        }

        .floating-cart-total-items {
            font-weight: 700;
            font-size: 1rem;
        }

        .floating-cart-right {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.2);
            padding: 0.4rem 1rem;
            border-radius: 40px;
        }

        .floating-cart-total-price {
            font-weight: 700;
            font-size: 1rem;
        }

        .floating-cart-arrow {
            font-size: 1.2rem;
        }

        .floating-cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--accent);
            color: var(--secondary);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            border: 2px solid white;
        }

        /* Desktop tetap 3 kolom */
        @media (min-width: 768px) {
            body {
                padding-bottom: 0; /* Hapus padding bottom di desktop */
            }
            
            .card-img-wrapper {
                height: 180px;
            }
            
            .card-body {
                padding: 1.2rem;
            }
            
            .card-title {
                font-size: 1.2rem;
                height: auto;
                margin-bottom: 0.5rem;
            }
            
            .card-text {
                display: block;
                font-size: 0.85rem;
                margin-bottom: 0.8rem;
                min-height: 40px;
            }
            
            .price {
                font-size: 1.4rem;
            }
            
            .jumlah-input {
                width: 60px;
                padding: 0.4rem;
            }
            
            .btn-order {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
            }
            
            .floating-cart {
                display: none !important; /* Sembunyikan di desktop */
            }
        }

        /* Tampilkan floating button hanya di mobile */
        @media (max-width: 767px) {
            .floating-cart {
                display: flex;
            }
            
            /* Tambah padding bottom agar tidak ketutupan tombol */
            body {
                padding-bottom: 90px;
            }
        }

        /* Empty State */
        .empty-category {
            background: white;
            border-radius: 20px;
            padding: 3rem 1rem;
            text-align: center;
            border: 1px dashed var(--border);
            margin: 1rem 0;
        }

        .empty-category i {
            font-size: 3rem;
            color: #d0d9e5;
            margin-bottom: 1rem;
        }

        .empty-category p {
            color: #8a9bb5;
            font-size: 1rem;
            margin-bottom: 0;
        }

        /* Footer */
        .footer {
            background: white;
            border-top: 1px solid var(--border);
            padding: 2rem 0 1.5rem;
            margin-top: 3rem;
        }

        .footer-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .footer-brand i {
            color: var(--accent);
        }

        .footer-brand span {
            color: var(--primary);
        }

        .copyright {
            color: #8a9bb5;
            font-size: 0.8rem;
            margin-top: 1.5rem;
        }

        /* Section visibility */
        .category-section {
            display: none;
        }

        .category-section.active {
            display: block;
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

        <!-- Hero Section -->
        <div class="hero-section text-center">
            <h1 class="hero-title">
                <span>imay eats</span>
            </h1>
            <p class="hero-subtitle">
                Nikmati makanan dan minuman favoritmu
            </p>
        </div>

        <!-- Category Tabs -->
        <div class="d-flex justify-content-center">
            <div class="category-tabs">
                <button class="category-tab active" onclick="showCategory('makanan')">
                    <i class="bi bi-egg-fried"></i>
                    Makanan
                    <span class="badge"><?php echo $jml_makanan; ?></span>
                </button>
                <button class="category-tab" onclick="showCategory('minuman')">
                    <i class="bi bi-cup-straw"></i>
                    Minuman
                    <span class="badge"><?php echo $jml_minuman; ?></span>
                </button>
            </div>
        </div>

        <!-- Section Makanan -->
        <div id="makanan-section" class="category-section active">
            <div class="menu-header">
                <h3>
                    <i class="bi bi-egg-fried"></i>
                    Makanan
                </h3>
                <span class="text-muted"><?php echo $jml_makanan; ?> item</span>
            </div>

            <?php if ($jml_makanan > 0): ?>
            <div class="row g-4">
                <?php 
                $no = 1;
                while ($row = mysqli_fetch_assoc($makanan)): 
                ?>
                <div class="col-6 col-md-4">
                    <div class="card">
                        <div class="card-img-wrapper">
                            <img src="<?php echo getMenuImage($row['gambar'], $row['nama_menu'], 'Makanan'); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($row['nama_menu']); ?>"
                                 loading="lazy">
                            <div class="card-category-badge">
                                <i class="bi bi-egg-fried"></i>
                            </div>
                            <div class="card-number"><?php echo $no++; ?></div>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($row['nama_menu']); ?></h5>
                            <p class="card-text">
                                <?php echo $row['deskripsi'] ?: 'Hidangan lezat'; ?>
                            </p>
                            <div class="price">
                                Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?>
                            </div>
                            <form action="proses.php" method="POST" class="order-form">
                                <input type="hidden" name="id_menu" value="<?php echo $row['id_menu']; ?>">
                                <input type="number" name="jumlah" value="1" min="1" class="jumlah-input" required>
                                <button type="submit" name="tambah_keranjang" class="btn-order">
                                    <i class="bi bi-cart-plus"></i>
                                    <span class="d-none d-md-inline">Tambah</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-category">
                <i class="bi bi-egg-fried"></i>
                <p>Belum ada menu makanan tersedia</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Section Minuman -->
        <div id="minuman-section" class="category-section">
            <div class="menu-header">
                <h3>
                    <i class="bi bi-cup-straw"></i>
                    Minuman
                </h3>
                <span class="text-muted"><?php echo $jml_minuman; ?> item</span>
            </div>

            <?php if ($jml_minuman > 0): ?>
            <div class="row g-4">
                <?php 
                $no = 1;
                while ($row = mysqli_fetch_assoc($minuman)): 
                ?>
                <div class="col-6 col-md-4">
                    <div class="card">
                        <div class="card-img-wrapper">
                            <img src="<?php echo getMenuImage($row['gambar'], $row['nama_menu'], 'Minuman'); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($row['nama_menu']); ?>"
                                 loading="lazy">
                            <div class="card-category-badge">
                                <i class="bi bi-cup-straw"></i>
                            </div>
                            <div class="card-number"><?php echo $no++; ?></div>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($row['nama_menu']); ?></h5>
                            <p class="card-text">
                                <?php echo $row['deskripsi'] ?: 'Minuman segar'; ?>
                            </p>
                            <div class="price">
                                Rp<?php echo number_format($row['harga'], 0, ',', '.'); ?>
                            </div>
                            <form action="proses.php" method="POST" class="order-form">
                                <input type="hidden" name="id_menu" value="<?php echo $row['id_menu']; ?>">
                                <input type="number" name="jumlah" value="1" min="1" class="jumlah-input" required>
                                <button type="submit" name="tambah_keranjang" class="btn-order">
                                    <i class="bi bi-cart-plus"></i>
                                    <span class="d-none d-md-inline">Tambah</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-category">
                <i class="bi bi-cup-straw"></i>
                <p>Belum ada menu minuman tersedia</p>
            </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- FLOATING CART BUTTON - Hanya muncul di mobile -->
    <a href="keranjang.php" class="floating-cart" id="floatingCart">
        <div class="floating-cart-left">
            <div class="floating-cart-icon">
                <i class="bi bi-cart-fill"></i>
            </div>
            <div class="floating-cart-info">
                <span class="floating-cart-label">Keranjang</span>
                <span class="floating-cart-total-items" id="cartTotalItems"><?php echo $total_keranjang; ?> item</span>
            </div>
        </div>
        <div class="floating-cart-right">
            <span class="floating-cart-total-price" id="cartTotalPrice">Lihat</span>
            <i class="bi bi-arrow-right-short floating-cart-arrow"></i>
        </div>
        <?php if ($total_keranjang > 0): ?>
        <span class="floating-cart-badge" id="cartBadge"><?php echo $total_keranjang; ?></span>
        <?php endif; ?>
    </a>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="footer-brand">
                        <i class="bi bi-egg-fried"></i>
                        imay<span>eats</span>
                    </div>
                    <p class="text-muted mt-2">
                        Nikmati setiap suapan dengan kebahagiaan
                    </p>
                    <hr class="w-50 mx-auto">
                    <p class="copyright">
                        <i class="bi bi-c-circle me-1"></i>
                        2024 Imay Eats
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        function showCategory(category) {
            document.querySelectorAll('.category-section').forEach(section => {
                section.classList.remove('active');
            });
            
            document.getElementById(category + '-section').classList.add('active');
            
            document.querySelectorAll('.category-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            event.currentTarget.classList.add('active');
        }

        // Smooth scroll to top when changing category
        document.querySelectorAll('.category-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                window.scrollTo({
                    top: document.querySelector('.menu-header').offsetTop - 80,
                    behavior: 'smooth'
                });
            });
        });

        // Update floating cart info (contoh, bisa diintegrasikan dengan AJAX)
        function updateCartInfo() {
            // Di sini bisa ditambahkan AJAX untuk update jumlah keranjang
            // Untuk sementara, kita gunakan data dari PHP
        }

        // Tampilkan/sembunyikan floating cart berdasarkan scroll
        window.addEventListener('scroll', function() {
            const floatingCart = document.getElementById('floatingCart');
            if (window.scrollY > 200) {
                floatingCart.style.opacity = '1';
            }
        });

        // Efek klik pada floating cart
        document.getElementById('floatingCart')?.addEventListener('click', function(e) {
            // Bisa ditambahkan tracking atau animasi
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 200);
        });
    </script>
</body>
</html>