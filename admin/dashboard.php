<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}
include '../config/koneksi.php';

// Hitung total menu
$menu = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM menu");
$total_menu = mysqli_fetch_assoc($menu)['total'];

// Hitung total pesanan hari ini
$hari_ini = date('Y-m-d');
$pesanan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pesanan WHERE DATE(created_at)='$hari_ini'");
$total_pesanan = mysqli_fetch_assoc($pesanan)['total'];

// Hitung pesanan pending
$pending = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pesanan WHERE status='pesanan_dalam_antrian'");
$total_pending = mysqli_fetch_assoc($pending)['total'];

// Hitung total pendapatan hari ini
$pendapatan = mysqli_query($koneksi, "SELECT SUM(total_harga) as total FROM pesanan WHERE DATE(created_at)='$hari_ini' AND status!='dibatalkan'");
$total_pendapatan = mysqli_fetch_assoc($pendapatan)['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Admin Dashboard</title>
    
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 1.2rem;
            transition: all 0.2s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border-color: var(--primary);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .stat-icon.primary {
            background: var(--soft-bg);
            color: var(--primary);
        }

        .stat-icon.success {
            background: #d4edda;
            color: var(--success);
        }

        .stat-icon.warning {
            background: #fff3cd;
            color: #856404;
        }

        .stat-icon.info {
            background: #d1ecf1;
            color: var(--info);
        }

        .stat-content {
            flex: 1;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #8a9bb5;
            margin-bottom: 0.3rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--secondary);
            line-height: 1.2;
        }

        .stat-desc {
            font-size: 0.8rem;
            color: #8a9bb5;
            margin-top: 0.3rem;
        }

        /* Section Title */
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--secondary);
            margin: 2rem 0 1.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: var(--primary);
        }

        /* Table */
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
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
        .status-selesai { 
            background: #d4edda; 
            color: #155724;
        }
        .status-dibatalkan { 
            background: #f8d7da; 
            color: #721c24;
        }

        .btn-detail {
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

        .btn-detail:hover {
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

        /* Responsive */
        @media (max-width: 992px) {
            /* Mobile Menu - Dropdown Style */
            .mobile-menu-wrapper {
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                z-index: 999;
                padding: 1rem;
                display: none;
                border-radius: 0 0 20px 20px;
                margin: 0 1rem;
            }
            
            .mobile-menu-wrapper.show {
                display: block;
                animation: slideDown 0.3s ease;
            }
            
            @keyframes slideDown {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .mobile-menu-title {
                font-size: 0.8rem;
                font-weight: 600;
                color: #8a9bb5;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 0.8rem;
                padding-bottom: 0.5rem;
                border-bottom: 1px solid var(--border);
            }
            
            .mobile-menu {
                list-style: none;
                padding: 0;
                margin: 0;
            }
            
            .mobile-menu-item {
                margin-bottom: 0.3rem;
            }
            
            .mobile-menu-link {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 0.8rem 1rem;
                color: var(--secondary);
                text-decoration: none;
                border-radius: 12px;
                transition: all 0.2s;
                font-weight: 500;
                width: 100%;
                border: none;
                background: transparent;
                cursor: pointer;
                font-size: 1rem;
                font-family: 'Quicksand', sans-serif;
            }
            
            .mobile-menu-link i {
                font-size: 1.2rem;
                color: var(--primary);
                width: 24px;
            }
            
            .mobile-menu-link:hover {
                background: var(--soft-bg);
                color: var(--primary);
            }
            
            .mobile-menu-link.active {
                background: var(--primary);
                color: white;
            }
            
            .mobile-menu-link.active i {
                color: white;
            }
            
            .mobile-user-info {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 1rem;
                background: var(--soft-bg);
                border-radius: 12px;
                margin-bottom: 1rem;
            }
            
            .mobile-user-info i {
                font-size: 1.5rem;
                color: var(--primary);
            }
            
            .mobile-user-info .user-name {
                font-weight: 600;
                color: var(--secondary);
            }
            
            .mobile-user-info .user-role {
                font-size: 0.8rem;
                color: #8a9bb5;
            }
            
            .mobile-logout {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                width: 100%;
                padding: 0.8rem 1rem;
                background: #fee9e7;
                color: var(--danger);
                border: none;
                border-radius: 12px;
                font-weight: 600;
                font-size: 1rem;
                cursor: pointer;
                text-decoration: none;
                font-family: 'Quicksand', sans-serif;
                transition: all 0.2s;
            }
            
            .mobile-logout:hover {
                background: var(--danger);
                color: white;
            }
            
            /* Navbar toggler */
            .navbar-toggler {
                border: none;
                padding: 0.5rem;
                font-size: 1.5rem;
                color: var(--secondary);
            }
            
            .navbar-toggler:focus {
                box-shadow: none;
            }
            
            .navbar-toggler i {
                color: var(--primary);
            }
            
            /* Sidebar hide on mobile */
            .sidebar {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .stat-card {
                padding: 1.2rem;
            }
            
            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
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
            
            <!-- Desktop: Show user info and logout directly -->
            <div class="d-none d-lg-flex align-items-center">
                <span class="navbar-text">
                    <i class="bi bi-person-circle"></i>
                    <?php echo $_SESSION['admin']; ?>
                </span>
                <a href="logout.php" class="btn-logout">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
            
            <!-- Mobile: Hamburger toggle button -->
            <button class="navbar-toggler d-lg-none" type="button" onclick="toggleMobileMenu()">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </nav>
    
    <!-- Mobile Menu (Dropdown) - Hanya muncul di mobile -->
    <div class="mobile-menu-wrapper d-lg-none" id="mobileMenu">
        <!-- User Info -->
        <div class="mobile-user-info">
            <i class="bi bi-person-circle"></i>
            <div>
                <div class="user-name"><?php echo $_SESSION['admin']; ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        
        <!-- Menu Title -->
        <div class="mobile-menu-title">Menu Admin</div>
        
        <!-- Menu Links -->
        <ul class="mobile-menu">
            <li class="mobile-menu-item">
                <a href="dashboard.php" class="mobile-menu-link active">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard
                </a>
            </li>
            <li class="mobile-menu-item">
                <a href="menu.php" class="mobile-menu-link">
                    <i class="bi bi-menu-app"></i>
                    Kelola Menu
                </a>
            </li>
            <li class="mobile-menu-item">
                <a href="pesanan.php" class="mobile-menu-link">
                    <i class="bi bi-clipboard-check"></i>
                    Kelola Pesanan
                </a>
            </li>
            <li class="mobile-menu-item">
                <a href="rekening.php" class="mobile-menu-link">
                    <i class="bi bi-bank"></i>
                    Rekening
                </a>
            </li>
        </ul>
        
        <!-- Logout Button -->
        <a href="logout.php" class="mobile-logout mt-3">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>
    </div>

    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="sidebar">
                    <div class="sidebar-title">Menu Admin</div>
                    <ul class="sidebar-menu">
                        <li class="sidebar-item">
                            <a href="dashboard.php" class="sidebar-link active">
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
                            <a href="pesanan.php" class="sidebar-link">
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
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </h2>
                        <p class="text-muted">Selamat datang kembali, Admin! Berikut ringkasan data hari ini.</p>
                    </div>

                    <!-- Stat Cards -->
                    <div class="row g-4">
                        <div class="col-md-6 col-xl-3">
                            <div class="stat-card">
                                <div class="stat-icon primary">
                                    <i class="bi bi-menu-app"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-label">Total Menu</div>
                                    <div class="stat-value"><?php echo $total_menu; ?></div>
                                    <div class="stat-desc">Menu tersedia</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="stat-card">
                                <div class="stat-icon info">
                                    <i class="bi bi-calendar-check"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-label">Pesanan Hari Ini</div>
                                    <div class="stat-value"><?php echo $total_pesanan; ?></div>
                                    <div class="stat-desc"><?php echo date('d/m/Y'); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="stat-card">
                                <div class="stat-icon warning">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-label">Pending</div>
                                    <div class="stat-value"><?php echo $total_pending; ?></div>
                                    <div class="stat-desc">Dalam antrian</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-3">
                            <div class="stat-card">
                                <div class="stat-icon success">
                                    <i class="bi bi-cash-stack"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-label">Pendapatan</div>
                                    <div class="stat-value">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></div>
                                    <div class="stat-desc">Hari ini</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pesanan Terbaru -->
                    <div class="section-title">
                        <i class="bi bi-clock-history"></i>
                        Pesanan Terbaru
                    </div>

                    <?php 
                    $terbaru = mysqli_query($koneksi, "SELECT * FROM pesanan ORDER BY created_at DESC LIMIT 5");
                    if (mysqli_num_rows($terbaru) > 0): 
                    ?>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode</th>
                                    <th>Pemesan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($terbaru)): 
                                ?>
                                <tr>
                                    <td>#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                    <td><span class="order-code"><?php echo $row['kode_pesanan']; ?></span></td>
                                    <td><?php echo $row['nama_pemesan']; ?></td>
                                    <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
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
                                        <a href="pesanan.php?detail=<?php echo $row['id_pesanan']; ?>" class="btn-detail">
                                            <i class="bi bi-eye"></i>
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="table-container text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #d0d9e5;"></i>
                        <p class="mt-3 text-muted">Belum ada pesanan</p>
                    </div>
                    <?php endif; ?>

                    <!-- Info Tambahan -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="stat-card">
                                <i class="bi bi-info-circle me-3" style="color: var(--primary); font-size: 1.5rem;"></i>
                                <div>
                                    <strong>Total Pendapatan Hari Ini</strong><br>
                                    <small class="text-muted">Dari <?php echo $total_pesanan; ?> pesanan</small>
                                </div>
                                <div class="ms-auto">
                                    <span style="font-weight: 700; color: var(--success);">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-card">
                                <i class="bi bi-clock me-3" style="color: var(--warning); font-size: 1.5rem;"></i>
                                <div>
                                    <strong>Update Terakhir</strong><br>
                                    <small class="text-muted"><?php echo date('H:i:s'); ?></small>
                                </div>
                                <div class="ms-auto">
                                    <i class="bi bi-check-circle-fill" style="color: var(--success);"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
    
    <!-- Mobile Menu Toggle Script -->
    <script>
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            mobileMenu.classList.toggle('show');
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobileMenu');
            const toggler = document.querySelector('.navbar-toggler');
            
            if (mobileMenu.classList.contains('show') && 
                !mobileMenu.contains(event.target) && 
                !toggler.contains(event.target)) {
                mobileMenu.classList.remove('show');
            }
        });
    </script>
</body>
</html>
