<?php
// get_photos.php - IMPROVED VERSION
// GET endpoint untuk fetch photo list untuk authenticated user
// Upload ke: /react-mysql-api/get_photos.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';

error_log('[GET_PHOTOS] === Request started ===');
error_log('[GET_PHOTOS] Method: ' . $_SERVER['REQUEST_METHOD']);
error_log('[GET_PHOTOS] User-Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'));

// Verify JWT dan dapatkan user_id
try {
    $user = verifyJWT();
    $userId = $user->user_id;
    
    error_log('[GET_PHOTOS] User authenticated, user_id: ' . $userId);

    // Koneksi database
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Query foto untuk user ini
    $stmt = $pdo->prepare("SELECT id, user_id, caption, file_uri, created_at FROM photos WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log('[GET_PHOTOS] Found ' . count($photos) . ' photos');

    // Ensure IDs are strings
    $photos = array_map(function($photo) {
        $photo['id'] = (string)$photo['id'];
        return $photo;
    }, $photos);

    http_response_code(200);
    echo json_encode($photos, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    error_log('[GET_PHOTOS] Response sent successfully');
    
} catch (Exception $e) {
    // Exception already handled by verifyJWT() (sends 401 and exits)
    // This code only executes if verifyJWT passes
    error_log('[GET_PHOTOS] Error after verifyJWT: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["message" => "Server error", "error" => $e->getMessage()]);
}
?>
