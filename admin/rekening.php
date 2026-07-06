<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}
include '../config/koneksi.php';

// Tambah rekening
if (isset($_POST['tambah'])) {
    $tipe = $_POST['tipe'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $nomor = mysqli_real_escape_string($koneksi, $_POST['nomor']);
    $atas_nama = mysqli_real_escape_string($koneksi, $_POST['atas_nama']);
    $urutan = (int)$_POST['urutan'];
    
    $query = "INSERT INTO rekening (tipe, nama, nomor, atas_nama, urutan) 
              VALUES ('$tipe', '$nama', '$nomor', '$atas_nama', '$urutan')";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Metode pembayaran berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah metode pembayaran: " . mysqli_error($koneksi);
    }
    
    header('Location: rekening.php');
    exit;
}

// Edit rekening
if (isset($_POST['edit'])) {
    $id = $_POST['id_rekening'];
    $tipe = $_POST['tipe'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $nomor = mysqli_real_escape_string($koneksi, $_POST['nomor']);
    $atas_nama = mysqli_real_escape_string($koneksi, $_POST['atas_nama']);
    $urutan = (int)$_POST['urutan'];
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    
    // Update data dengan error checking
    $update_query = "UPDATE rekening SET tipe='$tipe', nama='$nama', nomor='$nomor', atas_nama='$atas_nama', urutan='$urutan', aktif='$aktif' WHERE id_rekening='$id'";
    
    if (mysqli_query($koneksi, $update_query)) {
        $_SESSION['success'] = "Data metode pembayaran berhasil diperbarui!";
        header('Location: rekening.php');
    } else {
        $_SESSION['error'] = "Gagal memperbarui data: " . mysqli_error($koneksi);
        header('Location: rekening.php?edit='.$id);
    }
    exit;
}

// Hapus rekening
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Hapus icon
    $old = mysqli_query($koneksi, "SELECT icon FROM rekening WHERE id_rekening='$id'");
    $old_data = mysqli_fetch_assoc($old);
    if ($old_data['icon'] && file_exists("../uploads/icons/" . $old_data['icon'])) {
        unlink("../uploads/icons/" . $old_data['icon']);
    }
    
    if (mysqli_query($koneksi, "DELETE FROM rekening WHERE id_rekening='$id'")) {
        $_SESSION['success'] = "Metode pembayaran berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus metode pembayaran: " . mysqli_error($koneksi);
    }
    
    header('Location: rekening.php');
    exit;
}

// Toggle aktif
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $status = $_GET['status'];
    
    if (mysqli_query($koneksi, "UPDATE rekening SET aktif='$status' WHERE id_rekening='$id'")) {
        $_SESSION['success'] = "Status metode pembayaran berhasil diubah!";
    } else {
        $_SESSION['error'] = "Gagal mengubah status: " . mysqli_error($koneksi);
    }
    
    header('Location: rekening.php');
    exit;
}

// Ambil data rekening
$rekening = mysqli_query($koneksi, "SELECT * FROM rekening ORDER BY urutan, nama");
if (!$rekening) {
    echo "<p style='color:red;'>Error query: " . mysqli_error($koneksi) . "</p>";
}

// Ambil data untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $query = mysqli_query($koneksi, "SELECT * FROM rekening WHERE id_rekening='$id'");
    $edit_data = mysqli_fetch_assoc($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Kelola Rekening</title>
    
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .btn-tambah {
            background: var(--success);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-tambah:hover {
            background: #219a52;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
            color: white;
        }

        /* Alert Messages */
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #155724;
        }

        .alert-success i {
            color: #155724;
            font-size: 1.2rem;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #721c24;
        }

        .alert-danger i {
            color: #721c24;
            font-size: 1.2rem;
        }

        /* Table Card */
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

        /* Type Badge */
        .type-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .type-bank {
            background: #cce5ff;
            color: #004085;
        }

        .type-wallet {
            background: #d4edda;
            color: #155724;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        /* Toggle Link */
        .toggle-link {
            font-size: 0.8rem;
            text-decoration: none;
            margin-left: 5px;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            background: var(--soft-bg);
        }

        .toggle-link:hover {
            background: var(--primary);
            color: white;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            margin: 2px;
            border: none;
            background: none;
            cursor: pointer;
        }

        .btn-edit {
            background: var(--soft-bg);
            color: var(--primary);
            border: 1px solid var(--border);
        }

        .btn-edit:hover {
            background: var(--primary);
            color: white;
        }

        .btn-delete {
            background: #fee9e7;
            color: var(--danger);
            border: 1px solid #f5c6cb;
        }

        .btn-delete:hover {
            background: var(--danger);
            color: white;
        }

        /* Modal Styles */
        .modal-content {
            border: none;
            border-radius: 24px;
            overflow: hidden;
        }

        .modal-header {
            background: var(--primary);
            color: white;
            padding: 1.2rem 1.5rem;
            border-bottom: none;
        }

        .modal-header h5 {
            font-weight: 600;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-header h5 i {
            font-size: 1.5rem;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 2rem 1.5rem;
        }

        .modal-footer {
            border-top: 1px solid var(--border);
            padding: 1.2rem 1.5rem;
        }

        /* Form Styles dalam Modal */
        .modal .form-label {
            font-weight: 600;
            color: var(--secondary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .modal .form-label i {
            color: var(--primary);
        }

        .modal .form-control, .modal .form-select {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 0.6rem 1rem;
            font-size: 0.95rem;
            transition: all 0.2s;
            font-family: 'Quicksand', sans-serif;
        }

        .modal .form-control:focus, .modal .form-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.1);
        }

        /* Checkbox dalam Modal */
        .modal .checkbox-active {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.6rem 1rem;
            background: var(--soft-bg);
            border-radius: 12px;
            border: 2px solid var(--border);
        }

        .modal .checkbox-active input {
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
        }

        .modal .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .modal .btn-submit:hover {
            background: var(--primary-dark);
        }

        .modal .btn-cancel {
            background: var(--soft-bg);
            color: var(--secondary);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .modal .btn-cancel:hover {
            background: var(--border);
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
            .admin-table td {
                padding: 0.8rem 0.5rem;
            }
            
            .btn-action {
                padding: 0.3rem 0.6rem;
                font-size: 0.8rem;
            }
        }
    </style>
    
    <script>
    function openEditModal(id, tipe, nama, nomor, atas_nama, urutan, aktif) {
        // Isi form edit dengan data
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_tipe').value = tipe;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_nomor').value = nomor;
        document.getElementById('edit_atas_nama').value = atas_nama;
        document.getElementById('edit_urutan').value = urutan;
        document.getElementById('edit_aktif').checked = aktif == 1;
        
        // Buka modal
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    }
    </script>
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
                <a href="dashboard.php" class="mobile-menu-link">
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
                <a href="rekening.php" class="mobile-menu-link active">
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
                            <a href="pesanan.php" class="sidebar-link">
                                <i class="bi bi-clipboard-check"></i>
                                Kelola Pesanan
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="rekening.php" class="sidebar-link active">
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
                            <i class="bi bi-bank"></i>
                            Kelola Metode Pembayaran
                        </h2>
                        <button type="button" class="btn-tambah" data-bs-toggle="modal" data-bs-target="#tambahModal">
                            <i class="bi bi-plus-circle"></i>
                            Tambah Metode
                        </button>
                    </div>

                    <!-- Pesan Feedback -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert-success">
                            <i class="bi bi-check-circle-fill"></i>
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert-danger">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Daftar Metode Pembayaran -->
                    <div class="table-container">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">
                                <i class="bi bi-list-ul me-2" style="color: var(--primary);"></i>
                                Daftar Metode Pembayaran
                            </h5>
                            <span class="badge bg-light text-dark">
                                <i class="bi bi-bank2"></i>
                                Total: <?php echo mysqli_num_rows($rekening); ?> metode
                            </span>
                        </div>

                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tipe</th>
                                    <th>Nama</th>
                                    <th>Nomor</th>
                                    <th>Atas Nama</th>
                                    <th>Urutan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($rekening)): 
                                ?>
                                <tr>
                                    <td>#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <span class="type-badge <?php echo $row['tipe'] == 'bank' ? 'type-bank' : 'type-wallet'; ?>">
                                            <?php echo $row['tipe'] == 'bank' ? '🏦 Bank' : '📱 E-Wallet'; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $row['nama']; ?></strong></td>
                                    <td><?php echo $row['nomor']; ?></td>
                                    <td><?php echo $row['atas_nama']; ?></td>
                                    <td><?php echo $row['urutan']; ?></td>
                                    <td>
                                        <?php if ($row['aktif']): ?>
                                            <span class="status-badge status-active">Aktif</span>
                                            <a href="rekening.php?toggle=<?php echo $row['id_rekening']; ?>&status=0" class="toggle-link">Nonaktifkan</a>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Nonaktif</span>
                                            <a href="rekening.php?toggle=<?php echo $row['id_rekening']; ?>&status=1" class="toggle-link">Aktifkan</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick="openEditModal(
                                            '<?php echo $row['id_rekening']; ?>',
                                            '<?php echo $row['tipe']; ?>',
                                            '<?php echo addslashes($row['nama']); ?>',
                                            '<?php echo $row['nomor']; ?>',
                                            '<?php echo addslashes($row['atas_nama']); ?>',
                                            '<?php echo $row['urutan']; ?>',
                                            '<?php echo $row['aktif']; ?>'
                                        )" class="btn-action btn-edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="rekening.php?hapus=<?php echo $row['id_rekening']; ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus metode pembayaran ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH -->
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Metode Pembayaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-grid"></i>
                                    Tipe
                                </label>
                                <select name="tipe" class="form-select" required>
                                    <option value="bank">🏦 Bank Transfer</option>
                                    <option value="e_wallet">📱 E-Wallet</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-tag"></i>
                                    Nama
                                </label>
                                <input type="text" name="nama" class="form-control" placeholder="Contoh: BCA, DANA, OVO" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-hash"></i>
                                    Nomor
                                </label>
                                <input type="text" name="nomor" class="form-control" placeholder="No Rekening / No HP" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-person"></i>
                                    Atas Nama
                                </label>
                                <input type="text" name="atas_nama" class="form-control" placeholder="Nama pemilik rekening" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-sort-numeric-up"></i>
                                    Urutan
                                </label>
                                <input type="number" name="urutan" class="form-control" value="0" min="0">
                                <small class="text-muted">Semakin kecil angka, semakin atas tampilannya</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i>
                            Batal
                        </button>
                        <button type="submit" name="tambah" class="btn-submit">
                            <i class="bi bi-save"></i>
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-square"></i>
                        Edit Metode Pembayaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_rekening" id="edit_id" value="">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-grid"></i>
                                    Tipe
                                </label>
                                <select name="tipe" id="edit_tipe" class="form-select" required>
                                    <option value="bank">🏦 Bank Transfer</option>
                                    <option value="e_wallet">📱 E-Wallet</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-tag"></i>
                                    Nama
                                </label>
                                <input type="text" name="nama" id="edit_nama" class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-hash"></i>
                                    Nomor
                                </label>
                                <input type="text" name="nomor" id="edit_nomor" class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-person"></i>
                                    Atas Nama
                                </label>
                                <input type="text" name="atas_nama" id="edit_atas_nama" class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-sort-numeric-up"></i>
                                    Urutan
                                </label>
                                <input type="number" name="urutan" id="edit_urutan" class="form-control" min="0">
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-toggle-on"></i>
                                    Status
                                </label>
                                <div class="checkbox-active">
                                    <input type="checkbox" name="aktif" id="edit_aktif">
                                    <label for="edit_aktif" style="margin: 0; cursor: pointer;">Aktif (tampil di halaman checkout)</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i>
                            Batal
                        </button>
                        <button type="submit" name="edit" class="btn-submit">
                            <i class="bi bi-save"></i>
                            Update
                        </button>
                    </div>
                </form>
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
