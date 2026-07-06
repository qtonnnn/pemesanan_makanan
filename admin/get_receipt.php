<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('HTTP/1.0 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

include '../config/koneksi.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Ambil data pesanan
    $query = mysqli_query($koneksi, "SELECT * FROM pesanan WHERE id_pesanan='$id'");
    $pesanan = mysqli_fetch_assoc($query);
    
    if (!$pesanan) {
        echo json_encode(['success' => false, 'error' => 'Pesanan tidak ditemukan']);
        exit;
    }
    
    // Ambil items
    $items = mysqli_query($koneksi, "SELECT d.*, m.nama_menu FROM detail_pesanan d JOIN menu m ON d.id_menu=m.id_menu WHERE d.id_pesanan='$id'");
    
    // Generate HTML struk
    $html = generateReceiptHTML($pesanan, $items);
    
    echo json_encode([
        'success' => true,
        'html' => $html,
        'kode' => $pesanan['kode_pesanan']
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'ID tidak diberikan']);
}

function generateReceiptHTML($pesanan, $items) {
    $html = '<div class="receipt-paper" style="font-family: \'Courier New\', monospace; font-size: 11px; line-height: 1.4; color: #000;">';
    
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
        // Jika sudah ada data uang_tunai, gunakan data tersebut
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
?>