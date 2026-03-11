<?php
// ─── DATABASE CONFIGURATION (Cloud) ───────────────────────────────────────────
// Values are read from environment variables set on your hosting platform.
// Never hard-code credentials here — set them in your Railway/Render dashboard.

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'final_deped_db');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));

// ─── CORS HEADERS ─────────────────────────────────────────────────────────────
// Set FRONTEND_URL env var to your Vercel deployment URL, e.g.:
//   https://arkibo.vercel.app
// For local dev you can leave it unset (defaults to *)
$allowedOrigin = getenv('FRONTEND_URL') ?: '*';
header('Access-Control-Allow-Origin: ' . $allowedOrigin);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ─── DATABASE CONNECTION ──────────────────────────────────────────────────────
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
        exit();
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ─── HELPER: Send JSON response ───────────────────────────────────────────────
function sendJSON($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit();
}
