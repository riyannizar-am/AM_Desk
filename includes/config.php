<?php
// /includes/config.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set your application base directory (subdirectory)
define('BASE_URL', '/AM_Desk');

// Phase 1 Constants
define('WEBHOOK_SECRET', 'AMDESK_WEBHOOK_2025');
define('APP_NAME', 'AM Desk');
define('APP_COMPANY', 'AM Audiovisuals');

// Session settings
ini_set('session.gc_maxlifetime', 28800); // 8 hours
session_set_cookie_params(28800);
session_start();

// Default Password Constant
define('DEFAULT_PASSWORD', 'amoffice@137137');

// Database Configuration (Hostinger Standard)
$db_host = 'localhost';
$db_user = 'u970943961_AM_desk'; // Update for production
$db_pass = 'AM_desk@123';     // Update for production
$db_name = 'u970943961_AM_desk'; // Update for production

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Helper function to verify CSRF
function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Function to check login state and user active status
function require_login() {
    global $conn;
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }
    
    // Verify user is still active
    $stmt = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user = $result->fetch_assoc()) {
        if (!$user['is_active']) {
            session_destroy();
            header("Location: " . BASE_URL . "/index.php?error=Account deactivated.");
            exit;
        }
    } else {
        session_destroy();
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }
}

// Function to require admin role
function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: " . BASE_URL . "/dashboard.php");
        exit;
    }
}

// Helper for safe HTML output
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Global Helpers
require_once __DIR__ . '/functions.php';
