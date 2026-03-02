<?php
require_once 'config.php';
requireLogin();
$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username']);
    $password   = trim($_POST['password']); // Bisa kosong
    $nama_toko  = trim($_POST['nama_toko']);
    $alamat     = trim($_POST['alamat']);
    $telepon    = trim($_POST['telepon']);

    if (!empty($password)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET username=?, password=?, nama_toko=?, alamat=?, telepon=? WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssi", $username, $password_hash, $nama_toko, $alamat, $telepon, $user_id);
    } else {
        $query = "UPDATE users SET username=?, nama_toko=?, alamat=?, telepon=? WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssi", $username, $nama_toko, $alamat, $telepon, $user_id);
    }

    if ($stmt->execute()) {
        $_SESSION['username'] = $username; // Update session
        header("Location: profil.php?success=Profile berhasil diupdate");
        exit();
    } else {
        header("Location: profil.php?error=Terjadi kesalahan saat menyimpan");
        exit();
    }
} else {
    header("Location: profil.php");
    exit();
}
?>