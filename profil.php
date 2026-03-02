<?php
/**
 * POS Kasir - Halaman Utama
 * Menangani transaksi penjualan, keranjang belanja, dan pembayaran
 */

require_once 'config.php';
requireLogin();
$user_id = getCurrentUserId();
$user_data = getUserData($conn, $user_id);

if (!$user_data) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$toko_id = $user_data['toko_id'];


// ==================== CEK KONEKSI DATABASE ====================
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Kasir - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- ==================== NAVBAR ==================== -->
            <nav class="navbar navbar-dark mb-4 py-3">
                <div class="container d-flex justify-content-between align-items-center">
                    <!-- Brand -->
                    <a class="navbar-brand mb-0 h1" href="index.php">
                        <i class="bi bi-shop me-2"></i><?php echo htmlspecialchars($user_data['nama_toko']); ?>
                    </a>

            <!--Info Halaman -->
            <a class="navbar-brand mb-0 h1">
                <span class="badge bg-secondary ms-1"><i class="bi bi-person-circle"> Profil</span></i>
            </a>  

                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm dropdown-toggle py-2 px-3"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            <span class="badge bg-primary ms-1"><?php echo $_SESSION['role']; ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li><a class="dropdown-item" href="users.php"><i class="bi bi-people me-2"></i>Kelola User</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="produk.php"><i class="bi bi-box me-2"></i>Kelola Produk</a></li>
                            <li><a class="dropdown-item" href="laporan.php"><i class="bi bi-file-text me-2"></i>Laporan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

    <div class="container">
<!-- Notifikasi -->
        <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($_GET['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

    <!-- ==================== MAIN CONTENT ==================== -->
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card mt-4">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-person-circle me-2"></i>Profil Saya
                </div>
                <div class="card-body">
                    <!-- Form Edit Profil -->
                    <form method="POST" action="profile_update.php">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Username</label>
                            <input type="text" name="username" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Toko</label>
                            <input type="text" name="nama_toko" class="form-control" value="<?php echo htmlspecialchars($user_data['nama_toko']); ?>">
                        </div>                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Alamat</label>
                            <textarea name="alamat" class="form-control"><?php echo htmlspecialchars($user_data['alamat']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?php echo htmlspecialchars($user_data['telepon']); ?>">
                        </div>
                        <div class="d-flex gap-2">
                        <a href="index.php" type="submit" class="btn btn-secondary w-50">
                            <i class="bi bi-arrow-left"></i>Batal
                        </a>
                        <button type="submit" class="btn btn-primary w-50">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const toastEl = document.getElementById('profileToast');
    if (toastEl && toastEl.querySelector('.toast-body').textContent.trim() !== "") {
        const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
        toast.show();
    }
</script>
</html>