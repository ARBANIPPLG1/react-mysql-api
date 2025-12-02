<?php
require 'config.php'; 

use Firebase\JWT\JWT;
error_log("POST request diterima!"); // Cek log Apache
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    error_log("Username: " . $data->username); // Cek apakah data diterima
    // Default action adalah 'login', kecuali jika klien mengirim 'register'
    $action = $data->action ?? 'login'; 

    if (!isset($data->username) || !isset($data->password)) {
        http_response_code(400);
        echo json_encode(["message" => "Username dan password diperlukan."]);
        exit();
    }
    
    $username = $data->username;
    $password = $data->password;

    $confirmPassword = $data->confirm_password ?? null;

    // --- LOGIKA REGISTER ---
    if ($action === 'register') {
        if ($password !== $confirmPassword) {
            http_response_code(400);
            echo json_encode(["message" => "Password dan konfirmasi password tidak cocok."]);
            exit();
        }
        
        // Cek username unik
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            http_response_code(409); // Conflict
            echo json_encode(["message" => "Username sudah terdaftar."]);
            exit();
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        
        if ($stmt->execute()) {
            http_response_code(201); 
            echo json_encode(["message" => "Registrasi berhasil! Silakan Login."]);
            exit();
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Gagal menyimpan user."]);
            exit();
        }
    }
    
    // --- LOGIKA LOGIN ---
    
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = :username");
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verifikasi: Cek user ada DAN hash password cocok
    if (!$user || !password_verify($password, $user['password'])) { 
        http_response_code(401);
        echo json_encode(["message" => "Username atau password salah."]);
        exit();
    }
    
    // --- PEMBUATAN JWT ---
    global $key;
    $time = time();
    
    $payload = [
        "iss" => "http://localhost",
        "aud" => "http://localhost",
        "iat" => $time,
        "exp" => $time + (60 * 60 * 24), // Token berlaku 1 hari
        "user_id" => $user['id'],
        "username" => $user['username']
    ];
    
    $jwt = JWT::encode($payload, $key, 'HS256');
    http_response_code(200);
    error_log("Respons dikirim!");
    echo json_encode([
        "message" => "Login berhasil!",
        "user" => [
            "id" => $user['id'],
            "username" => $user['username'],
            "token" => $jwt // Token dikirim ke frontend
        ]
    ]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "Metode tidak diizinkan."]);
}
?>