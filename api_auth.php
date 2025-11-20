<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = sanitize($input['userId'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($userId) || empty($password)) {
        sendResponse(false, null, 'User ID dan Password harus diisi', 400);
    }
    
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("SELECT id, user_id, password, nama FROM users WHERE user_id = ?");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendResponse(false, null, 'User ID atau Password salah', 401);
    }
    
    $user = $result->fetch_assoc();
    
    // Diganti dari: if ($password === 'pmi2025' || password_verify($password, $user['password'])) {
    // Menjadi hanya verifikasi password hash standar:
    if (password_verify($password, $user['password'])) {
        session_start();
        $_SESSION['isLoggedIn'] = true;
        $_SESSION['userId'] = $user['user_id'];
        $_SESSION['nama'] = $user['nama'];
        
        sendResponse(true, [
            'userId' => $user['user_id'],
            'nama' => $user['nama']
        ], 'Login berhasil');
    } else {
        sendResponse(false, null, 'User ID atau Password salah', 401);
    }
    
    $stmt->close();
    $conn->close();
} else {
    sendResponse(false, null, 'Method not allowed', 405);
}
?>