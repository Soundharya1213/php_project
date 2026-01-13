<?php
// config.php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'auto_parts_tracker');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME,3307);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function clean_input($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_curren_user() {
    global $conn;
    if (!is_logged_in()) return null;
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_user_type($type) {
    require_login();
    $user = get_curren_user();
    if ($user['user_type'] !== $type) {
        die("Access denied. This page is for $type only.");
    }
}
?>