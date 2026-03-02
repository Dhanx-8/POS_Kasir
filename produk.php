<?php
/**
 * Halaman Kelola Users
 * Hanya dapat diakses oleh admin
 */

require_once 'config.php';
requireLogin();

//form success
$success = null;

if (isset($_GET['success'])) {
    if ($_GET['success'] == 1) {
        $success = "Produk berhasil ditambahkan.";
    } elseif ($_GET['success'] == 2) {
        $success = "Produk berhasil diperbarui.";
    }
     elseif ($_GET['success'] == 3) {
        $success = "Kategori berhasil ditambahkan.";
    }
}

if (isset($_GET['deleted']) && $_GET['deleted'] == 1) {
    $success = "Produk berhasil dihapus.";
}

// Cek apakah user adalah admin
if ($_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

$user_id = getCurrentUserId();
$user_data = getUserData($conn, $user_id);
$toko_id = $user_data['toko_id'];



// Hapus produk
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);

    $stmt = $conn->prepare("DELETE FROM produk WHERE id = ? AND toko_id = ?");
    $stmt->bind_param("ii", $id, $toko_id);

    if ($stmt->execute()) {
        $stmt->close();
        header("Location: produk.php?deleted=1");
        exit();
    }
    $stmt->close();
}


// Data untuk edit (jika ada ID)
$edit_produk = null;

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    $query_edit = "SELECT * FROM produk WHERE id = ? AND toko_id = ?";
    $stmt_edit = $conn->prepare($query_edit);
    $stmt_edit->bind_param("ii", $edit_id, $toko_id);
    $stmt_edit->execute();
    $result_edit = $stmt_edit->get_result();

    if ($result_edit->num_rows > 0) {
        $edit_produk = $result_edit->fetch_assoc();
    }

    $stmt_edit->close();
}

// ==================== TAMBAH PRODUK ====================
if (isset($_POST['tambah'])) {
    $barcode = trim($_POST['barcode']);
    $nama_produk = trim($_POST['nama_produk']);
    $harga_jual = (int) $_POST['harga_jual'];
    $stok = (int) $_POST['stok'];
    $stok_minimal = (int) $_POST['stok_minimal']; 
    $kategori_id = (int) $_POST['kategori_id'];

    if ($barcode == '' || $nama_produk == '') {
    $error = "Semua field wajib diisi.";
    } else{
    $query = "INSERT INTO produk (barcode, nama_produk, harga_jual, stok,stok_minimal, kategori_id, toko_id, user_id)
              VALUES (?,?, ?, ?, ?,?,?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssiiiiii", $barcode, $nama_produk, $harga_jual, $stok,$stok_minimal,$kategori_id, $toko_id,$user_id);

    if ($stmt->execute()) {
        header("Location: produk.php?success=1");
        exit();
    }
    $stmt->close();
    }
}

// ==================== EDIT PRODUK ====================
if (isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $barcode = trim($_POST['barcode']);
    $nama_produk = trim($_POST['nama_produk']);
    $harga_jual = (int) $_POST['harga_jual'];
    $stok = (int) $_POST['stok'];
    $stok_minimal = (int) $_POST['stok_minimal']; 
    $kategori_id = (int) $_POST['kategori_id'];

    $query = "UPDATE produk SET barcode=?, nama_produk=?, harga_jual=?, stok=?, stok_minimal=?, kategori_id=?
              WHERE id=? AND toko_id=?";

        if ($barcode == '' || $nama_produk == '') {
        $error = "Semua field wajib diisi.";
    } else {          
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssiiiiii", $barcode, $nama_produk, $harga_jual, $stok,$stok_minimal,$kategori_id, $id, $toko_id);

    if ($stmt->execute()) {
        header("Location: produk.php?success=2");
        exit();
    }
    $stmt->close();
}
}


// ==================== FILTER PRODUK ====================

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$kategori = $_GET['kategori'] ?? '';

$query_produk = "SELECT * FROM produk WHERE toko_id = ?";
$params = [$toko_id];
$types = "i";

// Filter Search
if (!empty($search)) {
    $query_produk .= " AND (nama_produk LIKE ? OR barcode LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Filter Status
if ($status == "menipis") {
    $query_produk .= " AND stok <= stok_minimal AND stok > 0";
}
elseif ($status == "habis") {
    $query_produk .= " AND stok <= 0";
}
elseif ($status == "aman") {
    $query_produk .= " AND stok > stok_minimal";
}

// Filter Kategori
if (!empty($kategori)) {
    $query_produk .= " AND kategori_id = ?";
    $params[] = $kategori;
    $types .= "i"; // kategori_id biasanya integer
}

$query_produk .= " ORDER BY nama_produk ASC";

$stmt_produk = $conn->prepare($query_produk);
$stmt_produk->bind_param($types, ...$params);
$stmt_produk->execute();
$result_produk = $stmt_produk->get_result();

$produk = [];
while ($row = $result_produk->fetch_assoc()) {
    $produk[] = $row;
}

$stmt_produk->close();


// ==================== DASHBOARD SUMMARY ====================

$total_produk = count($produk);

$total_stok = 0;
$total_stok_menipis = 0;
$total_nilai_inventaris = 0;

foreach ($produk as $item) {
    $total_stok += $item['stok'];
    $total_nilai_inventaris += $item['stok'] * $item['harga_jual'];

    $stok_minimal = $item['stok_minimal'] ?? 5;
    if ($item['stok'] <= $stok_minimal) {
        $total_stok_menipis++;
    }
}

// Tambah Kategori
if (isset($_POST['tambah_kategori'])) {
    $nama_kategori = trim($_POST['nama_kategori']);
    if ($nama_kategori != '') {
        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
        $stmt->bind_param("s", $nama_kategori);
        if ($stmt->execute()) {
            $stmt->close();
            header("Location: produk.php?success=3"); // Bisa buat alert
            exit();
        }
        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <style>
       /* ==================== VARIABLES ==================== */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            --info-gradient: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%);
            --warning-gradient: linear-gradient(135deg, #f6d365 0%, #fda085 100%);
            --danger-color: #dc3545;
            --text-muted: #6c757d;
            --border-color: #e2e8f0;
            --shadow-sm: 0 2px 10px rgba(0,0,0,0.05);
            --shadow-md: 0 5px 20px rgba(0,0,0,0.1);
        }

        /* ==================== GLOBAL STYLES ==================== */
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* ==================== NAVBAR & DROPDOWN ==================== */
        .navbar {
            background: var(--primary-gradient);
            color: white;
            box-shadow: var(--shadow-sm);
            position: relative;
            z-index: 1030;
        }

        .navbar .container {
            position: relative;
            z-index: 99999;
        }

        

        /* Dropdown Container */
        .dropdown {
            position: relative !important;
            z-index: 99999 !important;
        }

        /* Dropdown Toggle */
        .dropdown-toggle {
            position: relative;
            z-index: 99999 !important;
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-radius: 10px;
            z-index: 100000 !important;
            position: absolute !important;
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
            margin-top: 5px !important;
            min-width: 200px;
            display: none;
            background: white;
            animation: dropdownFade 0.2s ease;
        }

        .dropdown-menu.show {
            display: block !important;
        }

        .dropdown-item {
            padding: 10px 20px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .dropdown-item:hover {
            background: var(--primary-gradient);
            color: white !important;
        }

        .dropdown-item:hover i {
            color: white !important;
        }

        .dropdown-divider {
            margin: 5px 0;
        }

        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ==================== CARD STYLES ==================== */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .card-header {
            background: var(--primary-gradient);
            color: white;
            font-weight: 600;
            border-radius: 15px 15px 0 0 !important;
            padding: 15px 20px;
        }
        
        .card-header.bg-success {
            background: var(--success-gradient);
        }
        
        /* ==================== BUTTON STYLES ==================== */        
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            padding: 8px 20px;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }
        
        .btn-danger {
            background: var(--danger-gradient);
            border: none;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(240, 98, 146, 0.4);
        }

        /* ==================== TABLE STYLES ==================== */
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
            border-top: none;
        }
        
        .badge-role {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-admin {
            background: var(--primary-gradient);
            color: white;
        }
        
        .badge-kasir {
            background: var(--success-gradient);
            color: #333;
        }
        
        .action-btns .btn {
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 8px;
        }
        
        .modal-content {
            border: none;
            border-radius: 15px;
        }
        
        .modal-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 10px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .user-info {
            color: white;
        }
        
        .user-info small {
            opacity: 0.9;
            font-size: 11px;
        }
        
        /* Dropdown styles */
        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-radius: 10px;
        }
        
        .dropdown-item {
            padding: 10px 20px;
        }
        
        .dropdown-item:hover {
            background: var(--primary-gradient);
            color: white;
        }
        
        .dropdown-item:hover i {
            color: white;
        }
        html {
            overflow-y: scroll; /* selalu tampilkan scrollbar */
        }        
    </style>    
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
                <span class="badge bg-secondary ms-1"><i class="bi bi-box-seam"> Kelola Produk</span></i>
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

<!-- Alert Messages -->
    <div class="container">
        <?php if ($success): ?>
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


<div class="row">
        <!-- Dashboard-->
                <!-- Total Produk -->
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted"><i class="bi bi-archive-fill"> Total Produk</h6></i>
                            <h2 class="fw-bold text-primary"><?= $total_produk ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Total Stok -->
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted"><i class="bi bi-box2-fill"> Total Stok Tersedia</h6></i>
                            <h2 class="fw-bold text-success"><?= $total_stok ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Stok Menipis -->
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h6 class="text-muted"><i class="bi-exclamation-triangle-fill"> Produk Stok Menipis</h6></i>
                            <h2 class="fw-bold text-danger"><?= $total_stok_menipis ?></h2>
                        </div>
                    </div>
                </div>                     

        <!-- Filter Produk -->
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <i class="bi bi-filter-circle-fill"></i> Filter Produk
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">

                                <div class="col-md-5">
                                    <input type="text"
                                        name="search"
                                        class="form-control"
                                        placeholder="Cari nama / barcode..."
                                        value="<?= htmlspecialchars($search) ?>">
                                </div>

                                <div class="col-md-2">
                                    <select name="kategori" class="form-select">
                                        <option value="">Semua Kategori</option>
                                        <?php
                                                $kategori_query = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
                                                while ($kat = $kategori_query->fetch_assoc()) {
                                                    $selected = ($kategori == $kat['id']) ? 'selected' : '';
                                                    echo "<option value='{$kat['id']}' $selected>" . htmlspecialchars($kat['nama_kategori']) . "</option>";
                                                }
                                            ?>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <select name="status" class="form-select">
                                        <option value="">Semua Status</option>
                                        <option value="aman" <?= $status=='aman'?'selected':'' ?>>Stok Aman</option>
                                        <option value="menipis" <?= $status=='menipis'?'selected':'' ?>>Stok Menipis</option>
                                        <option value="habis" <?= $status=='habis'?'selected':'' ?>>Stok Habis</option>
                                    </select>
                                </div>

                                <div class="col-md-3 d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Filter
                                    </button>
                                </div>

                            </form>
                        </div>
                    </div>
                </div>             
        <!-- Daftar Produk -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box"> </i>Daftar Produk</span>
                            <button class="btn btn-light btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#modalProduk">
                            <i class="bi bi-plus-circle"></i> Tambah Produk
                        </button>
                    </div>
                    <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Barcode</th>
                                            <th>Nama Produk</th>
                                            <th>Kategori</th>
                                            <th>Harga Jual</th>
                                            <th>Stok</th>
                                            <th>Satuan</th>
                                            <th>Status </th>
                                            <th width="120">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($produk) > 0): ?>
                                            <?php foreach ($produk as $item): ?>
                                                <?php
                                                $stok_minimal = $item['stok_minimal'] ?? 5;
                                                $stok_class = $item['stok'] <= $stok_minimal ? 'text-danger fw-bold' : '';
                                                ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['barcode'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                                                    <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
                                                    <td>Rp <?= number_format($item['harga_jual'], 0, ',', '.') ?></td>
                                                    <td class="<?= $stok_class ?>">
                                                        <?= $item['stok'] ?>
                                                    </td>
                                                    <td>
                                                        <?= $item['satuan'] ?? 'pcs' ?>
                                                    </td>
                                                    <td>  
                                                        <?php
                                                        if ($item['stok'] <= 0) {
                                                            echo '<span class="badge bg-danger ms-2">Stok Habis</span>';
                                                        } elseif ($item['stok'] <= $stok_minimal) {
                                                            echo '<span class="badge bg-warning text-dark ms-2">Stok Menipis</span>';
                                                        } else {
                                                            echo '<span class="badge bg-success ms-2">Stok Aman</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <a href="produk.php?edit=<?= $item['id'] ?>" 
                                                        class="btn btn-sm btn-warning">
                                                        Edit
                                                        </a>
                                                        <a href="produk.php?hapus=<?= $item['id'] ?>" 
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Yakin mau hapus produk ini?')">
                                                        Hapus
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4">
                                                    <i class="bi bi-box fs-3 d-block mb-2"></i>
                                                    <div class="fw-bold">Belum Ada Produk</div>
                                                    <small class="text-muted">Tambah produk pertama Anda.</small>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                        </tbody>
                                </table>
                            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>   
    <!-- Modal Produk -->
<div class="modal fade" id="modalProduk" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo $edit_produk ? 'Edit Produk' : 'Tambah Produk'; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST">
                <div class="modal-body">

                    <?php if ($edit_produk): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_produk['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Barcode</label>
                        <input type="text" name="barcode" class="form-control"
                               value="<?php echo $edit_produk['barcode'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control"
                               value="<?php echo $edit_produk['nama_produk'] ?? ''; ?>" required>
                    </div>

                   <div class="mb-3">
                        <label class="form-label fw-bold">Kategori</label>
                        <div class="input-group">
                            <select name="kategori_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php
                                    $kategori_query = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
                                    while ($kat = $kategori_query->fetch_assoc()) {
                                        $selected = ($edit_produk['kategori_id'] ?? '') == $kat['id'] ? 'selected' : '';
                                        echo "<option value='{$kat['id']}' $selected>" . htmlspecialchars($kat['nama_kategori']) . "</option>";
                                    }
                                ?>
                            </select>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Harga</label>
                        <input type="number" name="harga_jual" class="form-control"
                               value="<?php echo $edit_produk['harga_jual'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Stok</label>
                        <input type="number" name="stok" class="form-control"
                               value="<?php echo $edit_produk['stok'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Stok Minimal</label>
                        <input type="number" name="stok_minimal" class="form-control"
                               value="<?php echo $edit_produk['stok_minimal'] ?? ''; ?>" required>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="submit"
                            name="<?php echo $edit_produk ? 'edit' : 'tambah'; ?>"
                            class="btn btn-primary">
                        <?php echo $edit_produk ? 'Update' : 'Simpan'; ?>
                    </button>

                    <a      class="btn btn-secondary"
                            href="produk.php">
                        Batal
                    </a>
                </div>
            </form>

        </div>
    </div>
</div>
<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="produk.php">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="tambah_kategori" class="btn btn-primary">Simpan</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($edit_produk): ?>
<script>
    var modal = new bootstrap.Modal(document.getElementById('modalProduk'));
    modal.show();
</script>
<?php endif; ?>

<script>
       setTimeout(function () {
        let alert = document.querySelector('.alert');
        if (alert) {
            let bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }
    }, 5000); //5 detik
</script>
</html>