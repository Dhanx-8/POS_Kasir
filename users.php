    <?php
    /**
     * Halaman Kelola Users
     * Hanya dapat diakses oleh admin
     */

    require_once 'config.php';
    requireLogin();

    // Cek apakah user adalah admin
    if ($_SESSION['role'] != 'admin') {
        header('Location: index.php');
        exit();
    }

    $user_id = getCurrentUserId();
    $user_data = getUserData($conn, $user_id);
    $toko_id = $user_data['toko_id'];



    // ==================== PROSES FORM ====================

    /**
     * Tambah user baru
     */
    if (isset($_POST['tambah'])) {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role = $_POST['role'] ?? 'kasir';
        
        // Validasi
        $errors = [];
        if (empty($username)) $errors[] = "Username harus diisi";
        if (empty($password)) $errors[] = "Password harus diisi";
        if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
        if (empty($nama_lengkap)) $errors[] = "Nama lengkap harus diisi";
        
        // Cek duplikat username
        if (empty($errors)) {
            $check_query = "SELECT id FROM users WHERE username = ?  AND toko_id=?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("si", $username, $toko_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $errors[] = "Username sudah digunakan";
            }
            $check_stmt->close();
        }
        
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (toko_id,username, password, nama_lengkap, role, created_at) 
                    VALUES (?,?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("issss",$toko_id, $username, $hashed_password, $nama_lengkap, $role);
            
            if ($stmt->execute()) {
                $success = "User berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan user: " . $conn->error;
            }
            $stmt->close();
        } else {
            $error = implode("<br>", $errors);
        }
    }

    /**
     * Edit user
     */
    if (isset($_POST['edit'])) {
        $id = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role = $_POST['role'] ?? 'kasir';
        
        // Validasi
        $errors = [];
        if ($id <= 0) $errors[] = "ID user tidak valid";
        if (empty($username)) $errors[] = "Username harus diisi";
        if (empty($nama_lengkap)) $errors[] = "Nama lengkap harus diisi";
        
        // Cek duplikat username (kecuali user ini sendiri)
        if (empty($errors)) {
            $check_query = "SELECT id FROM users WHERE username = ? AND id != ? AND toko_id = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("sii", $username, $id, $toko_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $errors[] = "Username sudah digunakan";
            }
            $check_stmt->close();
        }
        
        if (empty($errors)) {
            if (!empty($password)) {
                // Update dengan password baru
                if (strlen($password) < 6) {
                    $errors[] = "Password minimal 6 karakter";
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $query = "UPDATE users SET username = ?, password = ?, nama_lengkap = ?, role = ?, nama_toko = ?, alamat = ?, telepon = ? WHERE id = ? AND toko_id=?";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("sssssssii", $username, $hashed_password, $nama_lengkap, $role, $nama_toko, $alamat, $telepon, $id, $toko_id);
                }
            } else {
                // Update tanpa password
                $query = "UPDATE users SET username = ?, nama_lengkap = ?, role = ?, nama_toko = ?, alamat = ?, telepon = ? WHERE id = ? AND toko_id=?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ssssssii", $username, $nama_lengkap, $role, $nama_toko, $alamat, $telepon, $id ,$toko_id);
            }
            
            if (empty($errors)) {
                if ($stmt->execute()) {
                    $success = "User berhasil diupdate!";
                } else {
                    $error = "Gagal mengupdate user: " . $conn->error;
                }
                $stmt->close();
            }
        }
        
        if (!empty($errors)) {
            $error = implode("<br>", $errors);
        }
    }

    /**
     * Hapus user
     */
    if (isset($_GET['hapus'])) {
        $id = (int)$_GET['hapus'];
        
        // Cegah admin menghapus dirinya sendiri
        if ($id == $user_id) {
            $error = "Tidak dapat menghapus akun sendiri!";
        } else {
            $query = "DELETE FROM users WHERE id = ? AND toko_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii",$id, $toko_id);
            
            if ($stmt->execute()) {
                $success = "User berhasil dihapus!";
            } else {
                $error = "Gagal menghapus user: " . $conn->error;
            }
            $stmt->close();
        }
    }

    // ==================== AMBIL DATA USERS ====================

    $query = "SELECT * FROM users WHERE toko_id=? ORDER BY role, nama_lengkap";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $toko_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();


    // Data untuk edit (jika ada ID)
    $edit_user = null;
    if (isset($_GET['edit'])) {
        $edit_id = (int)$_GET['edit'];
        foreach ($users as $user) {
            if ($user['id'] == $edit_id) {
                $edit_user = $user;
                break;
            }
        }
    }
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kelola Users - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>
        
        <!-- CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
        <link rel="stylesheet" href="style.css">    
    </head>
    <body>
  
<!-- ==================== NAVBAR ==================== -->
<!-- ==================== NAVBAR ==================== -->
<nav class="navbar navbar-dark mb-4 py-3">
    <div class="container">
        <div class="d-flex align-items-center">
            <a class="navbar-brand mb-0 h1" href="index.php">
                <i class="bi bi-shop me-2"></i><?php echo htmlspecialchars($user_data['nama_toko']); ?>
            </a>
        </div>

            <!--Info Halaman -->
            <a class="navbar-brand mb-0 h1">
                <span class="badge bg-secondary ms-1"><i class="bi bi-people-fill me-2"> Kelola User</span></i>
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
            <!-- Alert Messages -->
            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Tombol Tambah User -->
            <div class="mb-4">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahUserModal">
                    <i class="bi bi-person-plus-fill me-2"></i>Tambah User Baru
                </button>
            </div>

            <!-- Tabel Users -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-people-fill me-2"></i>Daftar Users
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-people fs-1 text-muted mb-3 d-block"></i>
                            <p class="text-muted">Belum ada user</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Nama Lengkap</th>
                                        <th>Role</th>
                                        <th>Tanggal Daftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <?php if ($user['id'] == $user_id): ?>
                                                    <span class="badge bg-primary ms-2">Anda</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                                            <td>
                                                <?php if ($user['role'] == 'admin'): ?>
                                                    <span class="badge-role badge-admin">
                                                        <i class="bi bi-shield-lock me-1"></i>Admin
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge-role badge-kasir">
                                                        <i class="bi bi-person me-1"></i>Kasir
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                            <td class="action-btns">
                                                <a href="?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $user['id']; ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($user['id'] != $user_id): ?>
                                                    <a href="?hapus=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus user <?php echo htmlspecialchars($user['username']); ?>?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH USER -->
        <div class="modal fade" id="tambahUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-person-plus-fill me-2"></i>Tambah User Baru
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control" required 
                                    placeholder="Masukkan username">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" required 
                                    placeholder="Minimal 6 karakter" minlength="6">
                                <small class="text-muted">Minimal 6 karakter</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" class="form-control" required 
                                    placeholder="Masukkan nama lengkap">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Role</label>
                                <select name="role" class="form-select">
                                    <option value="kasir">Kasir</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>   
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="tambah" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL EDIT USER (dibuat per user) -->
        <?php foreach ($users as $user): ?>
        <div class="modal fade" id="editUserModal<?php echo $user['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-pencil-square me-2"></i>Edit User: <?php echo htmlspecialchars($user['username']); ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control" required 
                                    value="<?php echo htmlspecialchars($user['username']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Password</label>
                                <input type="password" name="password" class="form-control" 
                                    placeholder="Kosongkan jika tidak ingin mengubah" minlength="6">
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" class="form-control" required 
                                    value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Role</label>
                                <select name="role" class="form-select">
                                    <option value="kasir" <?php echo $user['role'] == 'kasir' ? 'selected' : ''; ?>>Kasir</option>
                                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" name="edit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Update
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <script>
            // Auto show modal edit jika ada parameter edit di URL
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                const editId = urlParams.get('edit');
                
                if (editId) {
                    const modal = new bootstrap.Modal(document.getElementById('editUserModal' + editId));
                    modal.show();
                }
            });
        </script>
    </body>
    </html>