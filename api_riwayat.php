<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? ''; // 'penerimaan' or 'pengiriman'
$conn = getDBConnection();

if ($method === 'GET') {
    if ($type === 'penerimaan') {
        $query = "SELECT r.*, 
                  (SELECT COUNT(*) FROM riwayat_penerimaan_items WHERE riwayat_id = r.id) as total_items
                  FROM riwayat_penerimaan r 
                  ORDER BY r.tanggal DESC, r.created_at DESC";
        $result = $conn->query($query);
        
        $riwayat = [];
        while ($row = $result->fetch_assoc()) {
            // Get items
            $itemsQuery = $conn->prepare("SELECT * FROM riwayat_penerimaan_items WHERE riwayat_id = ?");
            $itemsQuery->bind_param("i", $row['id']);
            $itemsQuery->execute();
            $itemsResult = $itemsQuery->get_result();
            
            $items = [];
            while ($item = $itemsResult->fetch_assoc()) {
                $items[] = [
                    'kodeItem' => $item['kode_item'],
                    'barcode' => $item['barcode'],
                    'namaBarang' => $item['nama_barang'],
                    'jenisBarang' => $item['jenis_barang'],
                    'jumlah' => (int)$item['jumlah'],
                    'satuan' => $item['satuan'],
                    'hps' => (float)$item['hps'],
                    'lokasi' => $item['lokasi']
                ];
            }
            $itemsQuery->close();
            
            $riwayat[] = [
                'id' => (int)$row['id'],
                'kodeUnik' => $row['kode_unik'],
                'tanggal' => $row['tanggal'],
                'pengirim' => $row['pengirim'],
                'items' => $items
            ];
        }
        
        sendResponse(true, $riwayat);
        
    } elseif ($type === 'pengiriman') {
        $query = "SELECT r.*, 
                  (SELECT COUNT(*) FROM riwayat_pengiriman_items WHERE riwayat_id = r.id) as total_items
                  FROM riwayat_pengiriman r 
                  ORDER BY r.tanggal DESC, r.created_at DESC";
        $result = $conn->query($query);
        
        $riwayat = [];
        while ($row = $result->fetch_assoc()) {
            // Get items
            $itemsQuery = $conn->prepare("SELECT * FROM riwayat_pengiriman_items WHERE riwayat_id = ?");
            $itemsQuery->bind_param("i", $row['id']);
            $itemsQuery->execute();
            $itemsResult = $itemsQuery->get_result();
            
            $items = [];
            while ($item = $itemsResult->fetch_assoc()) {
                $items[] = [
                    'kodeItem' => $item['kode_item'],
                    'barcode' => $item['barcode'],
                    'namaBarang' => $item['nama_barang'],
                    'jenisBarang' => $item['jenis_barang'],
                    'jumlah' => (int)$item['jumlah'],
                    'satuan' => $item['satuan'],
                    'hps' => (float)$item['hps'],
                    'lokasi' => $item['lokasi']
                ];
            }
            $itemsQuery->close();
            
            $riwayat[] = [
                'id' => (int)$row['id'],
                'kodeUnik' => $row['kode_unik'],
                'tanggal' => $row['tanggal'],
                'penerima' => $row['penerima'],
                'tujuan' => $row['tujuan'],
                'items' => $items
            ];
        }
        
        sendResponse(true, $riwayat);
    } else {
        sendResponse(false, null, 'Type harus penerimaan atau pengiriman', 400);
    }
    
} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($type === 'penerimaan') {
        // Create penerimaan
        $kodeUnik = sanitize($input['kodeUnik']);
        $tanggal = sanitize($input['tanggal']);
        $pengirim = sanitize($input['pengirim']);
        $items = $input['items'] ?? [];
        
        if (empty($kodeUnik) || empty($tanggal) || empty($pengirim) || empty($items)) {
            sendResponse(false, null, 'Data tidak lengkap', 400);
        }
        
        $conn->begin_transaction();
        
        try {
            // Insert riwayat
            $stmt = $conn->prepare("INSERT INTO riwayat_penerimaan (kode_unik, tanggal, pengirim) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $kodeUnik, $tanggal, $pengirim);
            $stmt->execute();
            $riwayatId = $conn->insert_id;
            $stmt->close();
            
            // Insert items and update stok
            foreach ($items as $item) {
                $kodeItem = sanitize($item['kodeItem']);
                $barcode = !empty($item['barcode']) ? sanitize($item['barcode']) : null;
                $namaBarang = sanitize($item['namaBarang']);
                $jenisBarang = sanitize($item['jenisBarang']);
                $jumlah = (int)$item['jumlah'];
                $satuan = sanitize($item['satuan']);
                $hps = (float)($item['hps'] ?? 0);
                $lokasi = sanitize($item['lokasi']);
                
                // Insert item
                $itemStmt = $conn->prepare("INSERT INTO riwayat_penerimaan_items (riwayat_id, kode_item, barcode, nama_barang, jenis_barang, jumlah, satuan, hps, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $itemStmt->bind_param("issssisds", $riwayatId, $kodeItem, $barcode, $namaBarang, $jenisBarang, $jumlah, $satuan, $hps, $lokasi);
                $itemStmt->execute();
                $itemStmt->close();
                
                // Update stok
                $checkStmt = $conn->prepare("SELECT id, jumlah FROM stok_barang WHERE barcode = ? AND lokasi = ?");
                $checkStmt->bind_param("ss", $barcode, $lokasi);
                $checkStmt->execute();
                $existing = $checkStmt->get_result()->fetch_assoc();
                
                if ($existing) {
                    $newJumlah = $existing['jumlah'] + $jumlah;
                    $updateStmt = $conn->prepare("UPDATE stok_barang SET jumlah = ?, hps = ?, satuan = ? WHERE id = ?");
                    $updateStmt->bind_param("idsi", $newJumlah, $hps, $satuan, $existing['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                } else {
                    $insertStmt = $conn->prepare("INSERT INTO stok_barang (barcode, nama_barang, jenis_barang, jumlah, satuan, hps, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $insertStmt->bind_param("sssisds", $barcode, $namaBarang, $jenisBarang, $jumlah, $satuan, $hps, $lokasi);
                    $insertStmt->execute();
                    $insertStmt->close();
                }
                $checkStmt->close();
            }
            
            $conn->commit();
            sendResponse(true, ['id' => $riwayatId], 'Penerimaan berhasil disimpan');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
        
    } elseif ($type === 'pengiriman') {
        // Create pengiriman
        $kodeUnik = sanitize($input['kodeUnik']);
        $tanggal = sanitize($input['tanggal']);
        $penerima = sanitize($input['penerima']);
        $tujuan = sanitize($input['tujuan']);
        $items = $input['items'] ?? [];
        
        if (empty($kodeUnik) || empty($tanggal) || empty($penerima) || empty($tujuan) || empty($items)) {
            sendResponse(false, null, 'Data tidak lengkap', 400);
        }
        
        $conn->begin_transaction();
        
        try {
            // Insert riwayat
            $stmt = $conn->prepare("INSERT INTO riwayat_pengiriman (kode_unik, tanggal, penerima, tujuan) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $kodeUnik, $tanggal, $penerima, $tujuan);
            $stmt->execute();
            $riwayatId = $conn->insert_id;
            $stmt->close();
            
            // Insert items and update stok
            foreach ($items as $item) {
                $kodeItem = sanitize($item['kodeItem']);
                $barcode = !empty($item['barcode']) ? sanitize($item['barcode']) : null;
                $namaBarang = sanitize($item['namaBarang']);
                $jenisBarang = sanitize($item['jenisBarang']);
                $jumlah = (int)$item['jumlah'];
                $satuan = sanitize($item['satuan']);
                $hps = (float)($item['hps'] ?? 0);
                $lokasi = sanitize($item['lokasi']);
                
                // Insert item
                $itemStmt = $conn->prepare("INSERT INTO riwayat_pengiriman_items (riwayat_id, kode_item, barcode, nama_barang, jenis_barang, jumlah, satuan, hps, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $itemStmt->bind_param("issssisds", $riwayatId, $kodeItem, $barcode, $namaBarang, $jenisBarang, $jumlah, $satuan, $hps, $lokasi);
                $itemStmt->execute();
                $itemStmt->close();
                
                // Update stok (kurangi)
                $checkStmt = $conn->prepare("SELECT id, jumlah FROM stok_barang WHERE barcode = ? AND lokasi = ?");
                $checkStmt->bind_param("ss", $barcode, $lokasi);
                $checkStmt->execute();
                $existing = $checkStmt->get_result()->fetch_assoc();
                
                if ($existing) {
                    $newJumlah = $existing['jumlah'] - $jumlah;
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
            }
            
            $conn->commit();
            sendResponse(true, ['id' => $riwayatId], 'Pengiriman berhasil disimpan');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
    } else {
        sendResponse(false, null, 'Type harus penerimaan atau pengiriman', 400);
    }
    
} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    
    if ($id === 0) {
        sendResponse(false, null, 'ID tidak valid', 400);
    }
    
    if ($type === 'penerimaan') {
        // Get items first to update stok
        $itemsQuery = $conn->prepare("SELECT * FROM riwayat_penerimaan_items WHERE riwayat_id = ?");
        $itemsQuery->bind_param("i", $id);
        $itemsQuery->execute();
        $itemsResult = $itemsQuery->get_result();
        
        $conn->begin_transaction();
        
        try {
            // Update stok (kurangi)
            while ($item = $itemsResult->fetch_assoc()) {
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
            }
            
            // Delete riwayat (items will be deleted by CASCADE)
            $deleteStmt = $conn->prepare("DELETE FROM riwayat_penerimaan WHERE id = ?");
            $deleteStmt->bind_param("i", $id);
            $deleteStmt->execute();
            $deleteStmt->close();
            
            $conn->commit();
            sendResponse(true, null, 'Riwayat penerimaan berhasil dihapus');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
        
        $itemsQuery->close();
        
    } elseif ($type === 'pengiriman') {
        // Get items first to update stok
        $itemsQuery = $conn->prepare("SELECT * FROM riwayat_pengiriman_items WHERE riwayat_id = ?");
        $itemsQuery->bind_param("i", $id);
        $itemsQuery->execute();
        $itemsResult = $itemsQuery->get_result();
        
        $conn->begin_transaction();
        
        try {
            // Update stok (tambah kembali)
            while ($item = $itemsResult->fetch_assoc()) {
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
            }
            
            // Delete riwayat (items will be deleted by CASCADE)
            $deleteStmt = $conn->prepare("DELETE FROM riwayat_pengiriman WHERE id = ?");
            $deleteStmt->bind_param("i", $id);
            $deleteStmt->execute();
            $deleteStmt->close();
            
            $conn->commit();
            sendResponse(true, null, 'Riwayat pengiriman berhasil dihapus');
            
        } catch (Exception $e) {
            $conn->rollback();
            sendResponse(false, null, 'Error: ' . $e->getMessage(), 500);
        }
        
        $itemsQuery->close();
    } else {
        sendResponse(false, null, 'Type harus penerimaan atau pengiriman', 400);
    }
    
} else {
    sendResponse(false, null, 'Method not allowed', 405);
}

$conn->close();
?>

