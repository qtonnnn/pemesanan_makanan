<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit;
}
include '../config/koneksi.php';

// Hapus menu
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    // Ambil nama file gambar sebelum dihapus
    $result = mysqli_query($koneksi, "SELECT gambar FROM menu WHERE id_menu='$id'");
    $row = mysqli_fetch_assoc($result);
    if ($row && $row['gambar'] && file_exists(dirname(__DIR__) . '/uploads/' . $row['gambar'])) {
        unlink(dirname(__DIR__) . '/uploads/' . $row['gambar']);
    }
    mysqli_query($koneksi, "DELETE FROM menu WHERE id_menu='$id'");
    header('Location: menu.php');
    exit;
}

// Fungsi untuk upload gambar
function uploadGambar($file, &$error) {
    $targetDir = dirname(__DIR__) . '/uploads/';
    
    // Cek apakah folder uploads ada
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            $error = "Gagal membuat folder uploads";
            return null;
        }
    }
    
    // Cek apakah ada file yang diupload
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "Error uploading file: " . $file['error'];
        return null;
    }
    
    // Validasi tipe file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        $error = "Tipe file tidak diizinkan. Hanya JPG, PNG, GIF, dan WebP yang diperbolehkan.";
        return null;
    }
    
    // Validasi ukuran file (maks 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        $error = "Ukuran file terlalu besar. Maksimal 2MB.";
        return null;
    }
    
    // Generate nama file unik
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = uniqid('menu_') . '.' . $extension;
    $targetPath = $targetDir . $newFilename;
    
    // Pindahkan file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $newFilename;
    } else {
        $error = "Gagal memindahkan file upload. Path: " . $targetPath;
        return null;
    }
}

// Tambah menu
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $harga = $_POST['harga'];
    $kategori = $_POST['kategori'];
    
    // Handle upload gambar
    $gambar = null;
    $uploadError = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['name']) {
        $gambar = uploadGambar($_FILES['gambar'], $uploadError);
        if ($uploadError) {
            echo "<script>alert('$uploadError');</script>";
        }
    }
    
    if ($gambar) {
        mysqli_query($koneksi, "INSERT INTO menu (nama_menu, deskripsi, harga, kategori, gambar) VALUES ('$nama', '$deskripsi', '$harga', '$kategori', '$gambar')");
    } else {
        mysqli_query($koneksi, "INSERT INTO menu (nama_menu, deskripsi, harga, kategori) VALUES ('$nama', '$deskripsi', '$harga', '$kategori')");
    }
    header('Location: menu.php');
    exit;
}

// Edit menu
if (isset($_POST['edit'])) {
    $id = $_POST['id_menu'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $harga = $_POST['harga'];
    $kategori = $_POST['kategori'];
    $ketersediaan = isset($_POST['ketersediaan']) ? 1 : 0;
    
    // Ambil gambar lama
    $result = mysqli_query($koneksi, "SELECT gambar FROM menu WHERE id_menu='$id'");
    $row = mysqli_fetch_assoc($result);
    $gambarLama = $row['gambar'];
    
    // Handle upload gambar baru
    $gambarBaru = null;
    $uploadError = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['name']) {
        $gambarBaru = uploadGambar($_FILES['gambar'], $uploadError);
        if ($uploadError) {
            echo "<script>alert('$uploadError');</script>";
        }
        
        // Hapus gambar lama jika ada upload baru
        if ($gambarBaru && $gambarLama && file_exists(dirname(__DIR__) . '/uploads/' . $gambarLama)) {
            unlink(dirname(__DIR__) . '/uploads/' . $gambarLama);
        }
    }
    
    // Gunakan gambar baru jika ada, kalau tidak gunakan gambar lama
    $gambar = $gambarBaru ? $gambarBaru : $gambarLama;
    
    if ($gambar) {
        mysqli_query($koneksi, "UPDATE menu SET nama_menu='$nama', deskripsi='$deskripsi', harga='$harga', kategori='$kategori', ketersediaan='$ketersediaan', gambar='$gambar' WHERE id_menu='$id'");
    } else {
        mysqli_query($koneksi, "UPDATE menu SET nama_menu='$nama', deskripsi='$deskripsi', harga='$harga', kategori='$kategori', ketersediaan='$ketersediaan' WHERE id_menu='$id'");
    }
    header('Location: menu.php');
    exit;
}

// Ambil data menu
$menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY kategori, nama_menu");

// Ambil data untuk edit jika ada parameter
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = mysqli_query($koneksi, "SELECT * FROM menu WHERE id_menu='$id'");
    $edit_data = mysqli_fetch_assoc($query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imay Eats - Kelola Menu</title>
    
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

        /* Menu Image */
        .menu-image {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid var(--border);
        }

        .no-image {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: var(--soft-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8a9bb5;
            font-size: 0.8rem;
            border: 2px dashed var(--border);
        }

        /* Category Badge */
        .category-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .category-makanan {
            background: #d4edda;
            color: #155724;
        }

        .category-minuman {
            background: #d1ecf1;
            color: #0c5460;
        }

        /* Availability Badge */
        .available-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .available-yes {
            background: #d4edda;
            color: #155724;
        }

        .available-no {
            background: #f8d7da;
            color: #721c24;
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

        .modal textarea.form-control {
            min-height: 80px;
        }

        /* Upload Area dalam Modal */
        .modal .upload-area {
            border: 2px dashed var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            background: var(--soft-bg);
            cursor: pointer;
            transition: all 0.2s;
        }

        .modal .upload-area:hover {
            border-color: var(--primary);
            background: white;
        }

        .modal .upload-area i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .modal .upload-area small {
            color: #8a9bb5;
            display: block;
            margin-top: 0.5rem;
        }

        .modal .image-preview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid var(--primary);
            margin-top: 1rem;
        }

        /* Checkbox Tersedia dalam Modal */
        .modal .checkbox-available {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.6rem 1rem;
            background: var(--soft-bg);
            border-radius: 12px;
            border: 2px solid var(--border);
        }

        .modal .checkbox-available input {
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
    function formatRupiah(input) {
        // Hapus semua karakter kecuali angka
        let value = input.value.replace(/[^0-9]/g, '');
        
        // Jika kosong, biarkan kosong
        if (value === '') {
            input.value = '';
            return;
        }
        
        // Format dengan titik sebagai pemisah ribuan
        let formatted = '';
        let count = 0;
        for (let i = value.length - 1; i >= 0; i--) {
            if (count > 0 && count % 3 === 0) {
                formatted = '.' + formatted;
            }
            formatted = value[i] + formatted;
            count++;
        }
        
        input.value = formatted;
    }
    
    function getNumberValue(input) {
        return input.value.replace(/[^0-9]/g, '');
    }
    
    function previewImage(input, previewId) {
        const preview = document.getElementById(previewId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function triggerUpload(inputId) {
        document.getElementById(inputId).click();
    }
    
    // Fungsi untuk membuka modal edit dengan data dari PHP
    function openEditModal(id, nama, deskripsi, harga, kategori, tersedia, gambar) {
        // Isi form edit dengan data
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_deskripsi').value = deskripsi || '';
        
        // Format harga ke Rupiah
        let formattedHarga = harga.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        document.getElementById('edit_harga_display').value = formattedHarga;
        document.getElementById('edit_harga').value = harga;
        
        document.getElementById('edit_kategori').value = kategori;
        document.getElementById('edit_ketersediaan').checked = tersedia == 1;
        
        // Tampilkan preview gambar jika ada
        if (gambar) {
            document.getElementById('edit_preview').src = '../uploads/' + gambar;
            document.getElementById('edit_preview').style.display = 'block';
        } else {
            document.getElementById('edit_preview').style.display = 'none';
        }
        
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
                <a href="menu.php" class="mobile-menu-link active">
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
                            <a href="dashboard.php" class="sidebar-link">
                                <i class="bi bi-speedometer2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="menu.php" class="sidebar-link active">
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
                            <i class="bi bi-menu-app"></i>
                            Kelola Menu
                        </h2>
                        <button type="button" class="btn-tambah" data-bs-toggle="modal" data-bs-target="#tambahModal">
                            <i class="bi bi-plus-circle"></i>
                            Tambah Menu
                        </button>
                    </div>

                    <!-- Daftar Menu -->
                    <div class="table-container">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">
                                <i class="bi bi-list-ul me-2" style="color: var(--primary);"></i>
                                Daftar Menu
                            </h5>
                            <span class="badge bg-light text-dark">
                                <i class="bi bi-cup-hot"></i>
                                Total: <?php echo mysqli_num_rows($menu); ?> menu
                            </span>
                        </div>

                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Nama</th>
                                    <th>Deskripsi</th>
                                    <th>Harga</th>
                                    <th>Kategori</th>
                                    <th>Tersedia</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($menu)): 
                                ?>
                                <tr>
                                    <td>#<?php echo str_pad($no++, 2, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <?php if ($row['gambar'] && file_exists(dirname(__DIR__) . '/uploads/' . $row['gambar'])): ?>
                                            <img src="../uploads/<?php echo $row['gambar']; ?>" class="menu-image">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo $row['nama_menu']; ?></strong></td>
                                    <td><?php echo $row['deskripsi'] ?: '-'; ?></td>
                                    <td><span style="color: var(--primary); font-weight: 600;">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></span></td>
                                    <td>
                                        <span class="category-badge category-<?php echo $row['kategori']; ?>">
                                            <?php if ($row['kategori'] == 'makanan'): ?>
                                                🍚 Makanan
                                            <?php else: ?>
                                                🥤 Minuman
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="available-badge available-<?php echo $row['ketersediaan'] ? 'yes' : 'no'; ?>">
                                            <?php echo $row['ketersediaan'] ? 'Tersedia' : 'Tidak'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="openEditModal(
                                            '<?php echo $row['id_menu']; ?>',
                                            '<?php echo addslashes($row['nama_menu']); ?>',
                                            '<?php echo addslashes($row['deskripsi']); ?>',
                                            '<?php echo $row['harga']; ?>',
                                            '<?php echo $row['kategori']; ?>',
                                            '<?php echo $row['ketersediaan']; ?>',
                                            '<?php echo $row['gambar']; ?>'
                                        )" class="btn-action btn-edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="?hapus=<?php echo $row['id_menu']; ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus menu ini?')">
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

    <!-- MODAL TAMBAH MENU -->
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Menu Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-tag"></i>
                                    Nama Menu
                                </label>
                                <input type="text" name="nama" class="form-control" placeholder="Masukkan nama menu" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-grid"></i>
                                    Kategori
                                </label>
                                <select name="kategori" class="form-select" required>
                                    <option value="makanan">🍚 Makanan</option>
                                    <option value="minuman">🥤 Minuman</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-cash"></i>
                                    Harga
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0">Rp</span>
                                    <input type="text" name="harga_display" class="form-control border-start-0" 
                                           placeholder="Contoh: 25.000" oninput="formatRupiah(this); this.form.harga.value = getNumberValue(this);" required>
                                    <input type="hidden" name="harga" id="harga_baru" value="">
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-pencil"></i>
                                    Deskripsi
                                </label>
                                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi menu (opsional)"></textarea>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-image"></i>
                                    Gambar Menu
                                </label>
                                <div class="upload-area" onclick="triggerUpload('gambar_tambah')">
                                    <i class="bi bi-cloud-upload"></i>
                                    <div>Klik untuk upload gambar</div>
                                    <small>Format: JPG, PNG, GIF, WebP (maks 2MB)</small>
                                    <input type="file" name="gambar" id="gambar_tambah" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;" onchange="previewImage(this, 'preview_tambah')">
                                </div>
                                <img id="preview_tambah" class="image-preview" style="display: none;">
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
                            Simpan Menu
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT MENU -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-square"></i>
                        Edit Menu
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id_menu" id="edit_id" value="">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-tag"></i>
                                    Nama Menu
                                </label>
                                <input type="text" name="nama" id="edit_nama" class="form-control" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-grid"></i>
                                    Kategori
                                </label>
                                <select name="kategori" id="edit_kategori" class="form-select" required>
                                    <option value="makanan">🍚 Makanan</option>
                                    <option value="minuman">🥤 Minuman</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-cash"></i>
                                    Harga
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0">Rp</span>
                                    <input type="text" name="harga_display" id="edit_harga_display" class="form-control border-start-0" 
                                           oninput="formatRupiah(this); this.form.harga.value = getNumberValue(this);" required>
                                    <input type="hidden" name="harga" id="edit_harga" value="">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="bi bi-check-circle"></i>
                                    Status
                                </label>
                                <div class="checkbox-available">
                                    <input type="checkbox" name="ketersediaan" id="edit_ketersediaan">
                                    <label for="edit_ketersediaan" style="margin: 0; cursor: pointer;">Menu tersedia</label>
                                </div>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-pencil"></i>
                                    Deskripsi
                                </label>
                                <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">
                                    <i class="bi bi-image"></i>
                                    Gambar Menu
                                </label>
                                
                                <img id="edit_preview" class="image-preview" style="display: none;"><br>
                                
                                <div class="upload-area" onclick="triggerUpload('gambar_edit')">
                                    <i class="bi bi-cloud-upload"></i>
                                    <div>Klik untuk ganti gambar</div>
                                    <small>Format: JPG, PNG, GIF, WebP (maks 2MB). Kosongkan jika tidak ingin mengubah</small>
                                    <input type="file" name="gambar" id="gambar_edit" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;" onchange="previewImage(this, 'edit_preview')">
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
                            Update Menu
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
