<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? ''; // 'penerimaan' or 'pengiriman'
$conn = getDBConnection();

if ($method === 'DELETE') {
    $riwayatId = (int)($_GET['riwayatId'] ?? 0);
    $kodeItem = sanitize($_GET['kodeItem'] ?? '');
    
    if ($riwayatId === 0 || empty($kodeItem)) {
        sendResponse(false, null, 'Parameter tidak valid', 400);
    }
    
    if ($type === 'penerimaan') {
        // Get item to update stok
        $itemQuery = $conn->prepare("SELECT * FROM riwayat_penerimaan_items WHERE riwayat_id = ? AND kode_item = ?");
        $itemQuery->bind_param("is", $riwayatId, $kodeItem);
        $itemQuery->execute();
        $item = $itemQuery->get_result()->fetch_assoc();
        
        if (!$item) {
            sendResponse(false, null, 'Item tidak ditemukan', 404);
        }
        
        $conn->begin_transaction();
        
        try {
            // Update stok (kurangi)
            $checkStmt = $conn->prepare("SELECT id, jumlah FROM stok_barang WHERE barcode = ? AND lokasi = ?");
            $checkStmt->bind_param("ss", $item['barcode'], $item['lokasi']);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();
            
            if ($existing) {
                $newJumlah = $existing['jumlah'] - $item['jumlah'];
                if ($newJumlah <= 0) {
                    $deleteStmt = $conn->prepare("DELETE FROM stok_barang WHERE id = ?");
                    $deleteStmt->bind_param("i", $existing['id']);
                    $deleteStmt->execute();
                    $deleteStmt->close();
                } else {
                    $updateStmt = $conn->prepare("UPDATE stok_barang SET jumlah = ? WHERE id = ?");
                    $updateStmt->bind_param("ii", $newJumlah, $existing['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                }
            }
            $checkStmt->close();
            
            // Delete item
            $deleteItemStmt = $conn->prepare("DELETE FROM riwayat_penerimaan_items WHERE riwayat_id = ? AND kode_item = ?");
            $deleteItemStmt->bind_param("is", $riwayatId, $kodeItem);
            $deleteItemStmt->execute();
            
            // Check if riwayat has no more items, delete riwayat too
            $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM riwayat_penerimaan_items WHERE riwayat_id = ?");
            $countStmt->bind_param("i", $riwayatId);
            $countStmt->execute();
            $count = $countStmt->get_result()->fetch_assoc()['count'];
            $countStmt->close();
            
            if ($count == 0) {
                $deleteRiwayatStmt = $conn->prepare("DELETE FROM riwayat_penerimaan WHERE id = ?");
                $deleteRiwayatStmt->bind_param("i", $riwayatId);
                $deleteRiwayatStmt->execute();
                $deleteRiwayatStmt->close();
            }
            
            $deleteItemStmt->close();
            $conn->commit();
            sendResponse(true, null, 'Item berhasil dihapus');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
        
        $itemQuery->close();
        
    } elseif ($type === 'pengiriman') {
        // Get item to update stok
        $itemQuery = $conn->prepare("SELECT * FROM riwayat_pengiriman_items WHERE riwayat_id = ? AND kode_item = ?");
        $itemQuery->bind_param("is", $riwayatId, $kodeItem);
        $itemQuery->execute();
        $item = $itemQuery->get_result()->fetch_assoc();
        
        if (!$item) {
            sendResponse(false, null, 'Item tidak ditemukan', 404);
        }
        
        $conn->begin_transaction();
        
        try {
            // Update stok (tambah kembali)
            $checkStmt = $conn->prepare("SELECT id, jumlah FROM stok_barang WHERE barcode = ? AND lokasi = ?");
            $checkStmt->bind_param("ss", $item['barcode'], $item['lokasi']);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();
            
            if ($existing) {
                $newJumlah = $existing['jumlah'] + $item['jumlah'];
                $updateStmt = $conn->prepare("UPDATE stok_barang SET jumlah = ? WHERE id = ?");
                $updateStmt->bind_param("ii", $newJumlah, $existing['id']);
                $updateStmt->execute();
                $updateStmt->close();
            } else {
                $insertStmt = $conn->prepare("INSERT INTO stok_barang (barcode, nama_barang, jenis_barang, jumlah, satuan, hps, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insertStmt->bind_param("sssisds", $item['barcode'], $item['nama_barang'], $item['jenis_barang'], $item['jumlah'], $item['satuan'], $item['hps'], $item['lokasi']);
                $insertStmt->execute();
                $insertStmt->close();
            }
            $checkStmt->close();
            
            // Delete item
            $deleteItemStmt = $conn->prepare("DELETE FROM riwayat_pengiriman_items WHERE riwayat_id = ? AND kode_item = ?");
            $deleteItemStmt->bind_param("is", $riwayatId, $kodeItem);
            $deleteItemStmt->execute();
            
            // Check if riwayat has no more items, delete riwayat too
            $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM riwayat_pengiriman_items WHERE riwayat_id = ?");
            $countStmt->bind_param("i", $riwayatId);
            $countStmt->execute();
            $count = $countStmt->get_result()->fetch_assoc()['count'];
            $countStmt->close();
            
            if ($count == 0) {
                $deleteRiwayatStmt = $conn->prepare("DELETE FROM riwayat_pengiriman WHERE id = ?");
                $deleteRiwayatStmt->bind_param("i", $riwayatId);
                $deleteRiwayatStmt->execute();
                $deleteRiwayatStmt->close();
            }
            
            $deleteItemStmt->close();
            $conn->commit();
            sendResponse(true, null, 'Item berhasil dihapus');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
        
        $itemQuery->close();
    } else {
        sendResponse(false, null, 'Type harus penerimaan atau pengiriman', 400);
    }
    
} else {
    sendResponse(false, null, 'Method not allowed', 405);
}

$conn->close();
?>

