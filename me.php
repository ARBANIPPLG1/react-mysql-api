<?php
// me.php
require 'config.php';

// Fungsi ini akan memverifikasi token dan menghentikan eksekusi jika gagal (401)
$decoded = verifyJWT(); 

// Data yang ingin dikembalikan dari payload JWT
$response = [
    'id' => $decoded->user_id,
    'username' => $decoded->username
    // Anda bisa menambahkan data lain dari payload JWT di sini
];

http_response_code(200);
echo json_encode($response);
?>