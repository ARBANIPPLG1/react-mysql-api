<?php
// delete_photo.php - IMPROVED VERSION
// DELETE endpoint untuk remove photo by ID
// Upload ke: /react-mysql-api/delete_photo.php
// Usage: DELETE /delete_photo.php?id=123 with Authorization header

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';

error_log('[DELETE_PHOTO] === Request started ===');
error_log('[DELETE_PHOTO] Method: ' . $_SERVER['REQUEST_METHOD']);

try {
    // Verify JWT
    $user = verifyJWT();
    $userId = $user->user_id;
    
    error_log('[DELETE_PHOTO] User authenticated, user_id: ' . $userId);

    // Get photo ID dari query parameter
    if (empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["message" => "Photo ID diperlukan"]);
        error_log('[DELETE_PHOTO] Missing photo ID');
        exit();
    }

    $photoId = (int)$_GET['id'];
    error_log('[DELETE_PHOTO] Attempting to delete photo_id: ' . $photoId);

    // Koneksi database
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verify ownership: pastikan foto milik user yang authenticated
    $checkStmt = $pdo->prepare("SELECT id, file_uri FROM photos WHERE id = ? AND user_id = ?");
    $checkStmt->execute([$photoId, $userId]);
    $photo = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$photo) {
        http_response_code(403);
        echo json_encode(["message" => "Photo tidak ditemukan atau Anda tidak memiliki akses"]);
        error_log('[DELETE_PHOTO] Photo not found or not owned by user');
        exit();
    }

    error_log('[DELETE_PHOTO] Photo found, file_uri: ' . $photo['file_uri']);

    // Delete dari database
    $deleteStmt = $pdo->prepare("DELETE FROM photos WHERE id = ? AND user_id = ?");
    $deleteStmt->execute([$photoId, $userId]);
    
    $deletedRows = $deleteStmt->rowCount();
    error_log('[DELETE_PHOTO] Deleted ' . $deletedRows . ' rows from database');

    // Optional: delete physical file (uncomment if needed)
    // if (!empty($photo['file_uri'])) {
    //     @unlink($photo['file_uri']);
    //     error_log('[DELETE_PHOTO] Deleted file: ' . $photo['file_uri']);
    // }

    http_response_code(200);
    echo json_encode([
        "message" => "Photo berhasil dihapus",
        "id" => $photoId,
        "rows_deleted" => $deletedRows
    ]);
    error_log('[DELETE_PHOTO] Response sent successfully');

} catch (Exception $e) {
    error_log('[DELETE_PHOTO] Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["message" => "Server error", "error" => $e->getMessage()]);
}
?>
 