<?php
include 'config/koneksi.php';
session_start();

// Generate session_id
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

// ========== TAMBAH KE KERANJANG ==========
if (isset($_POST['tambah_keranjang'])) {
    $id_menu = $_POST['id_menu'];
    $jumlah = $_POST['jumlah'];
    $session_id = $_SESSION['session_id'];
    
    // Cek apakah sudah ada di keranjang
    $cek = mysqli_query($koneksi, "SELECT * FROM keranjang_sementara WHERE session_id='$session_id' AND id_menu='$id_menu'");
    
    if (mysqli_num_rows($cek) > 0) {
        // Update jumlah
        $row = mysqli_fetch_assoc($cek);
        $jumlah_baru = $row['jumlah'] + $jumlah;
        mysqli_query($koneksi, "UPDATE keranjang_sementara SET jumlah='$jumlah_baru' WHERE id_keranjang='{$row['id_keranjang']}'");
    } else {
        // Insert baru
        mysqli_query($koneksi, "INSERT INTO keranjang_sementara (session_id, id_menu, jumlah) VALUES ('$session_id', '$id_menu', '$jumlah')");
    }
    
    header('Location: index.php');
    exit;
}

// ========== UPDATE KERANJANG ==========
if (isset($_POST['update_keranjang'])) {
    $id_keranjang = $_POST['id_keranjang'];
    $jumlah = $_POST['jumlah'];
    
    if ($jumlah > 0) {
        mysqli_query($koneksi, "UPDATE keranjang_sementara SET jumlah='$jumlah' WHERE id_keranjang='$id_keranjang'");
    } else {
        mysqli_query($koneksi, "DELETE FROM keranjang_sementara WHERE id_keranjang='$id_keranjang'");
    }
    
    header('Location: keranjang.php');
    exit;
}

// ========== HAPUS DARI KERANJANG ==========
if (isset($_GET['hapus_keranjang'])) {
    $id_keranjang = $_GET['hapus_keranjang'];
    mysqli_query($koneksi, "DELETE FROM keranjang_sementara WHERE id_keranjang='$id_keranjang'");
    
    header('Location: keranjang.php');
    exit;
}

// ========== KOSONGKAN KERANJANG ==========
if (isset($_GET['kosongkan_keranjang'])) {
    $session_id = $_SESSION['session_id'];
    mysqli_query($koneksi, "DELETE FROM keranjang_sementara WHERE session_id='$session_id'");
    
    header('Location: keranjang.php');
    exit;
}

// ========== CHECKOUT ==========
if (isset($_POST['checkout'])) {
    $nama_pemesan = mysqli_real_escape_string($koneksi, $_POST['nama_pemesan']);
    $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    $jenis_pesanan = $_POST['jenis_pesanan']; // 'ambil' atau 'pesan_antar'
    $metode_pembayaran = $_POST['metode_pembayaran'];
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($koneksi, $_POST['catatan']) : null;
    $session_id = $_SESSION['session_id'];
    
    // CEK: Apakah nomor HP sudah memiliki pesanan aktif?
    $cek_pesanan_aktif = mysqli_query($koneksi, "
        SELECT status FROM pesanan 
        WHERE no_hp_pemesan='$no_hp' 
        AND status NOT IN ('selesai', 'dibatalkan')
    ");
    
    if (mysqli_num_rows($cek_pesanan_aktif) > 0) {
        $pesanan_aktif = mysqli_fetch_assoc($cek_pesanan_aktif);
        $status_text = [
            'pesanan_dalam_antrian' => 'Dalam Antrian',
            'pesanan_diproses' => 'Diproses',
            'pesanan_siap_diambil' => 'Siap Diambil',
            'pesanan_diantar' => 'Diantar'
        ];
        $status_sekarang = $status_text[$pesanan_aktif['status']] ?? $pesanan_aktif['status'];
        echo "<script>alert('Anda tidak dapat memesan karena masih ada pesanan aktif dengan status: $status_sekarang. Selesaikan atau batalkan pesanan tersebut terlebih dahulu!'); window.location='keranjang.php';</script>";
        exit;
    }
    
    // Logika alamat: hanya diproses jika jenis pesanan = pesan_antar
    if ($jenis_pesanan == 'pesan_antar') {
        $alamat = isset($_POST['alamat']) ? mysqli_real_escape_string($koneksi, $_POST['alamat']) : null;
        if (empty($alamat)) {
            echo "<script>alert('Alamat pengiriman harus diisi untuk pesan antar!'); window.location='checkout.php';</script>";
            exit;
        }
    } else {
        $alamat = null;
    }
    
    // Variabel untuk menyimpan id_rekening
    $id_rekening = null;
    
    // Validasi untuk metode transfer
    if ($metode_pembayaran == 'transfer') {
        // Cek apakah user memilih rekening
        if (!isset($_POST['id_rekening']) || empty($_POST['id_rekening'])) {
            echo "<script>alert('Silahkan pilih metode transfer terlebih dahulu!'); window.location='checkout.php';</script>";
            exit;
        }
        
        $id_rekening = (int)$_POST['id_rekening'];
        
        // Cek apakah rekening valid dan aktif
        $cek_rekening = mysqli_query($koneksi, "SELECT * FROM rekening WHERE id_rekening='$id_rekening' AND aktif=1");
        if (mysqli_num_rows($cek_rekening) == 0) {
            echo "<script>alert('Metode transfer tidak valid!'); window.location='checkout.php';</script>";
            exit;
        }
    }
    
    // Logika upload bukti transfer
    $bukti_transfer = null;
    if ($metode_pembayaran == 'transfer' && isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] == 0) {
        $target_dir = "uploads/bukti/";
        
        // Buat folder jika belum ada
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['bukti_transfer']['name']);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Cek format file
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($imageFileType, $allowed_types)) {
            // Cek ukuran file (maks 2MB)
            if ($_FILES['bukti_transfer']['size'] <= 2000000) {
                if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $target_file)) {
                    $bukti_transfer = $file_name;
                } else {
                    echo "<script>alert('Gagal upload bukti transfer!'); window.location='checkout.php';</script>";
                    exit;
                }
            } else {
                echo "<script>alert('Ukuran file terlalu besar (maks 2MB)!'); window.location='checkout.php';</script>";
                exit;
            }
        } else {
            echo "<script>alert('Format file tidak didukung! Gunakan JPG, JPEG, PNG, atau GIF'); window.location='checkout.php';</script>";
            exit;
        }
    }
    
    // Buat kode pesanan unik
    $kode_pesanan = 'PSN' . date('YmdHis') . rand(100, 999);
    
    // Ambil item dari keranjang
    $keranjang = mysqli_query($koneksi, "SELECT k.*, m.harga FROM keranjang_sementara k JOIN menu m ON k.id_menu=m.id_menu WHERE k.session_id='$session_id'");
    
    if (mysqli_num_rows($keranjang) == 0) {
        header('Location: keranjang.php');
        exit;
    }
    
    $total_harga = 0;
    $items = [];
    while ($item = mysqli_fetch_assoc($keranjang)) {
        $subtotal = $item['harga'] * $item['jumlah'];
        $total_harga += $subtotal;
        $items[] = $item;
    }
    
    // Mulai transaksi
    mysqli_begin_transaction($koneksi);
    
    try {
        // Insert ke tabel pesanan (tambahkan id_rekening jika transfer)
        if ($metode_pembayaran == 'transfer') {
            $query_pesanan = "INSERT INTO pesanan (kode_pesanan, nama_pemesan, no_hp_pemesan, jenis_pesanan, alamat_pengiriman, total_harga, metode_pembayaran, id_rekening, catatan_pelanggan, bukti_transfer, status_pembayaran) 
                              VALUES ('$kode_pesanan', '$nama_pemesan', '$no_hp', '$jenis_pesanan', '$alamat', '$total_harga', '$metode_pembayaran', '$id_rekening', '$catatan', '$bukti_transfer', 'belum_bayar')";
        } else {
            $query_pesanan = "INSERT INTO pesanan (kode_pesanan, nama_pemesan, no_hp_pemesan, jenis_pesanan, alamat_pengiriman, total_harga, metode_pembayaran, catatan_pelanggan, bukti_transfer, status_pembayaran) 
                              VALUES ('$kode_pesanan', '$nama_pemesan', '$no_hp', '$jenis_pesanan', '$alamat', '$total_harga', '$metode_pembayaran', '$catatan', '$bukti_transfer', 'belum_bayar')";
        }
        
        if (!mysqli_query($koneksi, $query_pesanan)) {
            throw new Exception("Gagal menyimpan pesanan: " . mysqli_error($koneksi));
        }
        
        $id_pesanan = mysqli_insert_id($koneksi);
        
        // Insert ke detail_pesanan
        foreach ($items as $item) {
            $subtotal = $item['harga'] * $item['jumlah'];
            $query_detail = "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, harga_satuan, subtotal) 
                            VALUES ('$id_pesanan', '{$item['id_menu']}', '{$item['jumlah']}', '{$item['harga']}', '$subtotal')";
            
            if (!mysqli_query($koneksi, $query_detail)) {
                throw new Exception("Gagal menyimpan detail pesanan: " . mysqli_error($koneksi));
            }
        }
        
        // Insert ke riwayat_status
        $query_riwayat = "INSERT INTO riwayat_status (id_pesanan, status_sesudah) VALUES ('$id_pesanan', 'pesanan_dalam_antrian')";
        
        if (!mysqli_query($koneksi, $query_riwayat)) {
            throw new Exception("Gagal menyimpan riwayat status: " . mysqli_error($koneksi));
        }
        
        // Hapus keranjang
        $query_hapus = "DELETE FROM keranjang_sementara WHERE session_id='$session_id'";
        
        if (!mysqli_query($koneksi, $query_hapus)) {
            throw new Exception("Gagal menghapus keranjang: " . mysqli_error($koneksi));
        }
        
        // Commit transaksi
        mysqli_commit($koneksi);
        
        // Redirect ke halaman pesanan saya
        header('Location: pesanan_saya.php?cari&no_hp=' . urlencode($no_hp) . '&success=1');
        exit;
        
    } catch (Exception $e) {
        // Rollback jika terjadi error
        mysqli_rollback($koneksi);
        
        // Hapus file bukti transfer jika sudah diupload
        if ($bukti_transfer && file_exists("uploads/bukti/" . $bukti_transfer)) {
            unlink("uploads/bukti/" . $bukti_transfer);
        }
        
        echo "<script>alert('Error: " . $e->getMessage() . "'); window.location='checkout.php';</script>";
        exit;
    }
}
// ========== HAPUS PESANAN (HANYA UNTUK STATUS DIBATALKAN) ==========
if (isset($_GET['hapus_pesanan'])) {
    $id = (int)$_GET['hapus_pesanan'];
    $no_hp = mysqli_real_escape_string($koneksi, $_GET['no_hp']);
    
    // Cek apakah pesanan berstatus dibatalkan
    $cek = mysqli_query($koneksi, "SELECT status, bukti_transfer FROM pesanan WHERE id_pesanan='$id' AND status='dibatalkan'");
    if (mysqli_num_rows($cek) > 0) {
        $data = mysqli_fetch_assoc($cek);
        $bukti_transfer = $data['bukti_transfer'];

        // Mulai transaksi
        mysqli_begin_transaction($koneksi);
        try {
            // Hapus detail pesanan
            mysqli_query($koneksi, "DELETE FROM detail_pesanan WHERE id_pesanan='$id'");
            // Hapus riwayat status
            mysqli_query($koneksi, "DELETE FROM riwayat_status WHERE id_pesanan='$id'");
            // Hapus pesanan
            mysqli_query($koneksi, "DELETE FROM pesanan WHERE id_pesanan='$id'");

            // Commit transaksi
            mysqli_commit($koneksi);

            // Hapus file bukti transfer jika ada
            if ($bukti_transfer && file_exists("uploads/bukti/" . $bukti_transfer)) {
                unlink("uploads/bukti/" . $bukti_transfer);
            }

            if (isset($_GET['from']) && $_GET['from'] == 'admin') {
                header("Location: admin/pesanan.php?msg=success_hapus");
            } else {
                header("Location: pesanan_saya.php?cari&no_hp=" . urlencode($no_hp) . "&msg=success_hapus");
            }
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            if (isset($_GET['from']) && $_GET['from'] == 'admin') {
                header("Location: admin/pesanan.php?msg=error_hapus");
            } else {
                header("Location: pesanan_saya.php?cari&no_hp=" . urlencode($no_hp) . "&msg=error_hapus");
            }
            exit;
        }
    } else {
        if (isset($_GET['from']) && $_GET['from'] == 'admin') {
            header("Location: admin/pesanan.php?msg=error_hapus_status");
        } else {
            header("Location: pesanan_saya.php?cari&no_hp=" . urlencode($no_hp) . "&msg=error_hapus_status");
        }
        exit;
    }
}

// ========== ADMIN LOGIN PROSES ==========
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    
    $query = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $_SESSION['admin'] = $username;
        header('Location: admin/dashboard.php');
        exit;
    } else {
        echo "<script>alert('Username atau password salah!'); window.location='login.php';</script>";
        exit;
    }
}

// ========== ADMIN LOGOUT ==========
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// ========== DEFAULT REDIRECT ==========
// Jika tidak ada aksi yang cocok, redirect ke index
header('Location: index.php');
exit;
?>