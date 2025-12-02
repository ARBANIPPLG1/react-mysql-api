<?php
// config.php
require 'vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

// Mengizinkan Akses Lintas Asal (CORS) dari React Native
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// Respons 200 untuk metode OPTIONS (diperlukan CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Konfigurasi Database
$host = "localhost";
$db_name = "dbreact"; 
$username_db = "root";
$password_db = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username_db, $password_db);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(["message" => "Koneksi database gagal: " . $e->getMessage()]));
}

// --- Secret Key JWT ---
$key = "KUNCI_RAHASIA_ANDA_YANG_SANGAT_KUAT"; 

// --- FUNGSI VERIFIKASI JWT (Ditambahkan) ---
function verifyJWT() {
    global $key;

    // Coba beberapa sumber header (case-insensitive)
    $authHeader = null;

    // 1) getallheaders() jika tersedia
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        // Normalisasi key ke lowercase untuk pencarian aman
        $normalized = [];
        foreach ($headers as $k => $v) {
            $normalized[strtolower($k)] = $v;
        }
        if (!empty($normalized['authorization'])) {
            $authHeader = $normalized['authorization'];
        }
    }

    // 2) apache_request_headers() fallback (kadang berbeda environment)
    if (!$authHeader && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $normalized = [];
        foreach ($headers as $k => $v) {
            $normalized[strtolower($k)] = $v;
        }
        if (!empty($normalized['authorization'])) {
            $authHeader = $normalized['authorization'];
        }
    }

    // 3) Variabel server superglobal yang sering berisi header ketika diteruskan
    if (!$authHeader) {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
    }

    // Debug sementara: log semua kandidat header (hapus setelah selesai)
    error_log('DEBUG AUTH HEADERS: HTTP_AUTHORIZATION=' . ($_SERVER['HTTP_AUTHORIZATION'] ?? 'NULL')
        . ' REDIRECT_HTTP_AUTHORIZATION=' . ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? 'NULL')
        . ' AUTH_HEADER=' . var_export($authHeader, true));

    // 1. Periksa apakah header Authorization ada
    if (!$authHeader) {
        http_response_code(401);
        echo json_encode(["message" => "Token tidak ditemukan"]);
        exit();
    }

    // 2. Ekstrak token (hilangkan 'Bearer ')
    if (!preg_match('/Bearer\s(\S+)/i', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(["message" => "Format Token tidak valid. Harusnya: Bearer [token]"]);
        exit();
    }
    $token = $matches[1];

    // 3. Decode dan Verifikasi token
    try {
        $decoded = Firebase\JWT\JWT::decode($token, new Firebase\JWT\Key($key, 'HS256'));
        return $decoded;
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(["message" => "Token tidak valid", "error" => $e->getMessage()]);
        exit();
    }
}
?>