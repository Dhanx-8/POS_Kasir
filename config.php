<?php
// config.php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pos_kasir';

// Buat koneksi database
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset ke UTF-8
if (!$conn->set_charset("utf8")) {
    error_log("Error loading character set utf8: " . $conn->error);
}

// Mulai session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fungsi cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fungsi redirect jika belum login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Fungsi mendapatkan user_id saat ini
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? 0;
}

// Fungsi mendapatkan data user
function getUserData($conn, $user_id) {
    if ($user_id <= 0) {
        return null;
    }
    
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    
    if ($stmt === false) {
        error_log("Prepare statement error: " . $conn->error);
        return null;
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Fungsi untuk mendapatkan role user
function getUserRole() {
    return $_SESSION['role'] ?? 'kasir';
}

// Fungsi untuk cek apakah user adalah admin
function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] == 'admin');
}

// Fungsi untuk redirect dengan pesan
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'text' => $message
    ];
    header('Location: ' . $url);
    exit();
}

// Fungsi untuk menampilkan flash message
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $message['type'];
        $text = $message['text'];
        
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$text}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        
        unset($_SESSION['flash_message']);
    }
}

// Fungsi untuk logging aktivitas user (opsional)
function logActivity($conn, $user_id, $activity) {
    $query = "INSERT INTO activity_logs (user_id, activity, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    if ($stmt) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $stmt->bind_param("isss", $user_id, $activity, $ip, $agent);
        $stmt->execute();
    }
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting (matikan di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>