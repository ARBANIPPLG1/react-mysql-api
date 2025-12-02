<?php

function verifyJWT() {
    global $key;
    
    // Coba beberapa sumber header Authorization
    $authHeader = null;

    // 1) Cek HTTP_AUTHORIZATION di $_SERVER (paling umum untuk CGI/PHP-FPM)
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        error_log('[verifyJWT] Found in HTTP_AUTHORIZATION');
    }
    
    // 2) Cek REDIRECT_HTTP_AUTHORIZATION (khusus beberapa webserver)
    elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        error_log('[verifyJWT] Found in REDIRECT_HTTP_AUTHORIZATION');
    }
    
    // 3) Gunakan getallheaders() jika tersedia (Apache mod_php)
    elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (!empty($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            error_log('[verifyJWT] Found in getallheaders()');
        }
    }

    error_log('[verifyJWT] Auth Header: ' . ($authHeader ? substr($authHeader, 0, 50) . '...' : 'NOT FOUND'));

    // Periksa apakah header Authorization ada
    if (!$authHeader) {
        http_response_code(401);
        echo json_encode(["message" => "Token tidak ditemukan"]);
        error_log('[verifyJWT] ERROR: No authorization header found');
        exit();
    }

    // Ekstrak token (hilangkan 'Bearer ')
    if (!preg_match('/Bearer\s(\S+)/i', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(["message" => "Format Token tidak valid. Harusnya: Bearer [token]"]);
        error_log('[verifyJWT] ERROR: Invalid token format');
        exit();
    }
    $token = $matches[1];
    error_log('[verifyJWT] Token extracted: ' . substr($token, 0, 30) . '...');

    // Decode dan Verifikasi token
    try {
        use Firebase\JWT\JWT;
        use Firebase\JWT\Key;
        
        $decoded = JWT::decode($token, new Key($key, 'HS256'));
        error_log('[verifyJWT] Token verified for user: ' . $decoded->user_id);
        return $decoded;
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(["message" => "Token tidak valid", "error" => $e->getMessage()]);
        error_log('[verifyJWT] ERROR: Token decode failed - ' . $e->getMessage());
        exit();
    }
}
?>

INSTRUCTIONS:
1. Open your config.php on the server
2. Find the existing verifyJWT() function
3. Replace it with the updated function above
4. Save the file
5. Check PHP error log for detailed debug messages
