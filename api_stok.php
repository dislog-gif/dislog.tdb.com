<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

switch ($method) {
    case 'GET':
        // Get all stok
        $query = "SELECT * FROM stok_barang ORDER BY nama_barang ASC";
        $result = $conn->query($query);
        
        $stok = [];
        while ($row = $result->fetch_assoc()) {
            $stok[] = [
                'id' => (int)$row['id'],
                'barcode' => $row['barcode'],
                'namaBarang' => $row['nama_barang'],
                'jenisBarang' => $row['jenis_barang'],
                'jumlah' => (int)$row['jumlah'],
                'satuan' => $row['satuan'],
                'hps' => (float)$row['hps'],
                'lokasi' => $row['lokasi']
            ];
        }
        
        sendResponse(true, $stok);
        break;
        
    case 'POST':
        // Create or update stok
        $input = json_decode(file_get_contents('php://input'), true);
        
        $barcode = !empty($input['barcode']) ? sanitize($input['barcode']) : null;
        $namaBarang = sanitize($input['namaBarang']);
        $jenisBarang = sanitize($input['jenisBarang']);
        $jumlah = (int)($input['jumlah'] ?? 0);
        $satuan = sanitize($input['satuan']);
        $hps = (float)($input['hps'] ?? 0);
        $lokasi = sanitize($input['lokasi']);
        
        // Check if exists
        $checkStmt = $conn->prepare("SELECT id, jumlah FROM stok_barang WHERE barcode = ? AND lokasi = ?");
        $checkStmt->bind_param("ss", $barcode, $lokasi);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();
        
        if ($existing) {
            // Update existing
            $newJumlah = $existing['jumlah'] + $jumlah;
            $updateStmt = $conn->prepare("UPDATE stok_barang SET jumlah = ?, hps = ?, satuan = ? WHERE id = ?");
            $updateStmt->bind_param("idsi", $newJumlah, $hps, $satuan, $existing['id']);
            $updateStmt->execute();
            $updateStmt->close();
            sendResponse(true, ['id' => $existing['id']], 'Stok berhasil diperbarui');
        } else {
            // Insert new
            $insertStmt = $conn->prepare("INSERT INTO stok_barang (barcode, nama_barang, jenis_barang, jumlah, satuan, hps, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insertStmt->bind_param("sssisds", $barcode, $namaBarang, $jenisBarang, $jumlah, $satuan, $hps, $lokasi);
            $insertStmt->execute();
            $newId = $conn->insert_id;
            $insertStmt->close();
            sendResponse(true, ['id' => $newId], 'Stok berhasil ditambahkan');
        }
        
        $checkStmt->close();
        break;
        
    case 'PUT':
        // Update stok
        $input = json_decode(file_get_contents('php://input'), true);
        $id = (int)($input['id'] ?? 0);
        
        if ($id === 0) {
            sendResponse(false, null, 'ID tidak valid', 400);
        }
        
        $barcode = !empty($input['barcode']) ? sanitize($input['barcode']) : null;
        $namaBarang = sanitize($input['namaBarang']);
        $jenisBarang = sanitize($input['jenisBarang']);
        $jumlah = (int)($input['jumlah'] ?? 0);
        $satuan = sanitize($input['satuan']);
        $hps = (float)($input['hps'] ?? 0);
        $lokasi = sanitize($input['lokasi']);
        
        $stmt = $conn->prepare("UPDATE stok_barang SET barcode = ?, nama_barang = ?, jenis_barang = ?, jumlah = ?, satuan = ?, hps = ?, lokasi = ? WHERE id = ?");
        $stmt->bind_param("sssisdsi", $barcode, $namaBarang, $jenisBarang, $jumlah, $satuan, $hps, $lokasi, $id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            sendResponse(true, null, 'Stok berhasil diperbarui');
        } else {
            sendResponse(false, null, 'Stok tidak ditemukan', 404);
        }
        
        $stmt->close();
        break;
        
    case 'DELETE':
        // Delete stok
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id === 0) {
            sendResponse(false, null, 'ID tidak valid', 400);
        }
        
        $stmt = $conn->prepare("DELETE FROM stok_barang WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            sendResponse(true, null, 'Stok berhasil dihapus');
        } else {
            sendResponse(false, null, 'Stok tidak ditemukan', 404);
        }
        
        $stmt->close();
        break;
        
    default:
        sendResponse(false, null, 'Method not allowed', 405);
}

$conn->close();
?>

