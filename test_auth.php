<?php
// test_auth.php - Endpoint untuk test apakah Authorization header diterima
// Upload ke: /react-mysql-api/test_auth.php

header('Content-Type: application/json');

// Log semua header yang diterima
error_log('[TEST_AUTH] === Starting test_auth request ===');
error_log('[TEST_AUTH] Method: ' . $_SERVER['REQUEST_METHOD']);
error_log('[TEST_AUTH] All $_SERVER keys with Authorization:');

foreach ($_SERVER as $key => $value) {
    if (stripos($key, 'auth') !== false) {
        error_log("[TEST_AUTH] {$key} = " . (is_string($value) ? substr($value, 0, 100) : $value));
    }
}

// Cek getallheaders
if (function_exists('getallheaders')) {
    error_log('[TEST_AUTH] getallheaders() available:');
    $headers = getallheaders();
    foreach ($headers as $name => $value) {
        if (stripos($name, 'auth') !== false) {
            error_log("[TEST_AUTH] getallheaders: {$name} = " . substr($value, 0, 100));
        }
    }
}

// Response dengan informasi header yang diterima
$response = [
    'status' => 'test',
    'timestamp' => date('Y-m-d H:i:s'),
    'headers_received' => [
        'HTTP_AUTHORIZATION' => !empty($_SERVER['HTTP_AUTHORIZATION']) ? substr($_SERVER['HTTP_AUTHORIZATION'], 0, 50) . '...' : null,
        'REDIRECT_HTTP_AUTHORIZATION' => !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) ? substr($_SERVER['REDIRECT_HTTP_AUTHORIZATION'], 0, 50) . '...' : null,
    ]
];

if (function_exists('getallheaders')) {
    $headers = getallheaders();
    $response['getallheaders_Authorization'] = !empty($headers['Authorization']) ? substr($headers['Authorization'], 0, 50) . '...' : null;
}

echo json_encode($response, JSON_PRETTY_PRINT);
error_log('[TEST_AUTH] Response sent: ' . json_encode($response));
?>
