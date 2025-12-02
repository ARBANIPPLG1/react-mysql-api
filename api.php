<?php
// api.php
require 'config.php'; 
// Verifikasi JWT dan ambil data user (otorisasi)
$decoded = verifyJWT(); 

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    
    // FUNGSI GET (READ)
    case 'GET':
        if (isset($_GET['id'])) {
            // Ambil data berdasarkan ID
            $id = $_GET['id'];
            $stmt = $conn->prepare("SELECT * FROM posts WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC); 

            if ($result) {
                echo json_encode($result);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Data tidak ditemukan."]);
            }
        } else {
            // Ambil semua data
            $stmt = $conn->query("SELECT * FROM posts ORDER BY id DESC");
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($result);
        }
        break;

    // FUNGSI POST (CREATE)
    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        
        if (!isset($data->title) || !isset($data->body)) {
            http_response_code(400);
            echo json_encode(["message" => "Data tidak lengkap."]);
            exit();
        }

        // Ambil User ID dari JWT payload yang sudah diverifikasi
        $userId = $decoded->user_id; 

        $stmt = $conn->prepare("INSERT INTO posts (userId, title, body) VALUES (:userId, :title, :body)");
        $stmt->bindParam(':userId', $userId);
        $stmt->bindParam(':title', $data->title);
        $stmt->bindParam(':body', $data->body);
        $stmt->execute();

        http_response_code(201);
        echo json_encode(["message" => "Data berhasil ditambahkan.", "id" => $conn->lastInsertId()]);
        break;

    // FUNGSI PUT (UPDATE)
    case 'PUT':
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(["message" => "ID post diperlukan."]);
            exit();
        }

        $postId = $_GET['id'];
        $data = json_decode(file_get_contents("php://input"));
        
        if (!isset($data->title) || !isset($data->body)) {
            http_response_code(400);
            echo json_encode(["message" => "Judul dan Deskripsi diperlukan."]);
            exit();
        }
        
        // Otorisasi: Verifikasi user_id yang membuat permintaan
        $userId = $decoded->user_id; 

        // Update HANYA jika ID post cocok DAN userId cocok (hanya pemilik yang bisa mengedit)
        $stmt = $conn->prepare("UPDATE posts SET title = :title, body = :body WHERE id = :id AND userId = :userId");
        $stmt->bindParam(':title', $data->title);
        $stmt->bindParam(':body', $data->body);
        $stmt->bindParam(':id', $postId);
        $stmt->bindParam(':userId', $userId);
        $stmt->execute();

        
        if ($stmt->rowCount() > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Data post berhasil diubah."]);
        } else {
            http_response_code(403); // Forbidden
            echo json_encode(["message" => "Akses ditolak atau Post tidak ditemukan."]);
        }
        break;

    // FUNGSI DELETE
    case 'DELETE':
        if (!isset($_GET['id'])) {
            http_response_code(400);
            echo json_encode(["message" => "ID post diperlukan."]);
            exit();
        }

        $postId = $_GET['id'];
        
        // Otorisasi: Hanya izinkan user yang membuat post ini untuk menghapusnya
        $userId = $decoded->user_id; 

        // Delete HANYA jika ID post cocok DAN userId cocok
        $stmt = $conn->prepare("DELETE FROM posts WHERE id = :id AND userId = :userId");
        $stmt->bindParam(':id', $postId);
        $stmt->bindParam(':userId', $userId);
        $stmt->execute();

        
        if ($stmt->rowCount() > 0) {
            http_response_code(200);
            echo json_encode(["message" => "Data post berhasil dihapus."]);
        } else {
            http_response_code(403); // Forbidden
            echo json_encode(["message" => "Akses ditolak atau Post tidak ditemukan."]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(["message" => "Metode tidak diizinkan."]);
        break;
}
?>