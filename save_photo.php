<?php
// save_photo.php
require 'config.php';

// Verifikasi JWT dan ambil data user
$decoded = verifyJWT(); 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    
    if (!isset($data->file_uri) || !isset($data->caption)) {
        http_response_code(400);
        echo json_encode(["message" => "URI dan Caption wajib diisi."]);
        exit();
    }

    $userId = $decoded->user_id; 
    $fileUri = $data->file_uri;
    $caption = $data->caption;

    // Simpan metadata ke MySQL
    $stmt = $conn->prepare("INSERT INTO photos (user_id, caption, file_uri) VALUES (:userId, :caption, :fileUri)");
    $stmt->bindParam(':userId', $userId);
    $stmt->bindParam(':caption', $caption);
    $stmt->bindParam(':fileUri', $fileUri);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode(["message" => "Foto berhasil disimpan!", "id" => $conn->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "Gagal menyimpan metadata foto."]);
    }
} else {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
}
?>