<?php
/**
 * Halaman Riwayat Struk Transaksi
 * Menampilkan semua transaksi yang telah dilakukan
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

// ==================== FILTER & PAGINATION ====================
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter tanggal
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-d');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ==================== AMBIL DATA TRANSAKSI ====================
$where_clause = "WHERE t.toko_id = ?";
$params = [$toko_id];
$types = "i";

if (!empty($search)) {
    $where_clause .= " AND (t.no_transaksi LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($tanggal_awal) && !empty($tanggal_akhir)) {
    $where_clause .= " AND DATE(t.tanggal) BETWEEN ? AND ?";
    $params[] = $tanggal_awal;
    $params[] = $tanggal_akhir;
    $types .= "ss";
}

// Hitung total data
$count_query = "SELECT COUNT(*) as total 
                FROM transaksi t
                LEFT JOIN users u ON t.user_id = u.id 
                $where_clause";
$count_stmt = $conn->prepare($count_query);
if ($count_stmt) {
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total_data = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $total_data = 0;
}

$total_pages = ceil($total_data / $limit);

// Ambil data transaksi dengan detail
$query = "SELECT t.*, u.username as nama_kasir,
          COUNT(dt.id) as total_item,
          GROUP_CONCAT(CONCAT(p.nama_produk, ' (', dt.jumlah, ')') SEPARATOR ', ') as detail_produk
          FROM transaksi t
          LEFT JOIN users u ON t.user_id = u.id
          LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id
          LEFT JOIN produk p ON dt.produk_id = p.id
          $where_clause
          GROUP BY t.id
          ORDER BY t.tanggal DESC
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$transaksi_result = $stmt->get_result();
$stmt->close();

// ==================== AMBIL DETAIL TRANSAKSI UNTUK MODAL ====================
function getDetailTransaksi($conn, $transaksi_id, $toko_id) {
    $query = "SELECT dt.*, p.nama_produk, p.satuan 
              FROM detail_transaksi dt
              JOIN produk p ON dt.produk_id = p.id
              WHERE dt.transaksi_id = ? AND dt.toko_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $transaksi_id, $toko_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $details = [];
    while ($row = $result->fetch_assoc()) {
        $details[] = $row;
    }
    $stmt->close();
    return $details;
}

// Ambil ringkasan harian
$ringkasan_query = "SELECT 
                    DATE(tanggal) as tgl,
                    COUNT(*) as jumlah_transaksi,
                    SUM(total_harga) as total_penjualan
                    FROM transaksi
                    WHERE toko_id = ? 
                    AND DATE(tanggal) BETWEEN ? AND ?
                    GROUP BY DATE(tanggal)
                    ORDER BY tgl DESC";
$ringkasan_stmt = $conn->prepare($ringkasan_query);
$ringkasan_stmt->bind_param("iss", $toko_id, $tanggal_awal, $tanggal_akhir);
$ringkasan_stmt->execute();
$ringkasan_result = $ringkasan_stmt->get_result();
$ringkasan_stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Struk - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .struk-card {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .struk-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border-left-color: #0d6efd;
        }
        .ringkasan-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .filter-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .print-struk {
            cursor: pointer;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark mb-4 py-3">
        <div class="container">
            <div class="d-flex align-items-center">
                <a class="navbar-brand mb-0 h1" href="index.php">
                    <i class="bi bi-shop me-2"></i><?php echo htmlspecialchars($user_data['nama_toko']); ?>
                </a>
            </div>
            
            <a href="index.php" class="btn btn-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Kasir
            </a>
            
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
                    <li><a class="dropdown-item" href="struk_history.php"><i class="bi bi-receipt me-2"></i>Riwayat Struk</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-receipt-cutoff me-2"></i>Riwayat Transaksi</h2>
            <button class="btn btn-success" onclick="exportToExcel()">
                <i class="bi bi-file-excel me-2"></i>Export Excel
            </button>
        </div>
        
        <!-- Ringkasan Harian -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h6 class="card-title text-white-50">Total Transaksi</h6>
                        <h3 class="mb-0"><?php echo $total_data; ?></h3>
                        <small>Dalam rentang filter</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h6 class="card-title text-white-50">Total Penjualan</h6>
                        <h3 class="mb-0">Rp <?php 
                            $total_penjualan = 0;
                            while($row = $transaksi_result->fetch_assoc()) {
                                $total_penjualan += $row['total_harga'];
                            }
                            // Reset pointer
                            $transaksi_result->data_seek(0);
                            echo number_format($total_penjualan, 0, ',', '.');
                        ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h6 class="card-title text-white-50">Rata-rata Transaksi</h6>
                        <h3 class="mb-0">Rp <?php 
                            $rata_rata = $total_data > 0 ? $total_penjualan / $total_data : 0;
                            echo number_format($rata_rata, 0, ',', '.');
                        ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tanggal Awal</label>
                    <input type="date" name="tanggal_awal" class="form-control" 
                           value="<?php echo $tanggal_awal; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir" class="form-control" 
                           value="<?php echo $tanggal_akhir; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Cari</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="No. Transaksi / Kasir" 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-2"></i>Filter
                    </button>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="struk_history.php" class="btn btn-secondary w-100">
                        <i class="bi bi-arrow-counterclockwise me-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Ringkasan per Tanggal -->
        <?php if ($ringkasan_result->num_rows > 0): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-calendar-week me-2"></i>Ringkasan per Tanggal
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th class="text-center">Jumlah Transaksi</th>
                                        <th class="text-end">Total Penjualan</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $ringkasan_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['tgl'])); ?></td>
                                        <td class="text-center"><?php echo $row['jumlah_transaksi']; ?> transaksi</td>
                                        <td class="text-end">Rp <?php echo number_format($row['total_penjualan'], 0, ',', '.'); ?></td>
                                        <td class="text-center">
                                            <a href="?tanggal_awal=<?php echo $row['tgl']; ?>&tanggal_akhir=<?php echo $row['tgl']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i> Lihat
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Daftar Transaksi -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ul me-2"></i>Daftar Transaksi</span>
                <span class="badge bg-secondary"><?php echo $total_data; ?> transaksi</span>
            </div>
            <div class="card-body">
                <?php if ($transaksi_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Kasir</th>
                                    <th>Total Item</th>
                                    <th class="text-end">Total Harga</th>
                                    <th class="text-end">Bayar</th>
                                    <th class="text-end">Kembalian</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($trx = $transaksi_result->fetch_assoc()): 
                                    $details = getDetailTransaksi($conn, $trx['id'], $toko_id);
                                ?>
                                <tr class="struk-card">
                                    <td>
                                        <strong><?php echo htmlspecialchars($trx['no_transaksi']); ?></strong>
                                        <br><small class="text-muted">ID: #<?php echo $trx['id']; ?></small>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($trx['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($trx['nama_kasir'] ?? '-'); ?></td>
                                    <td class="text-center"><?php echo $trx['total_item']; ?> item</td>
                                    <td class="text-end fw-bold text-primary">
                                        Rp <?php echo number_format($trx['total_harga'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-end">
                                        Rp <?php echo number_format($trx['jumlah_bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-end text-success">
                                        Rp <?php echo number_format($trx['kembalian'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-info text-white" 
                                                onclick="lihatStruk(<?php echo $trx['id']; ?>)"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#strukModal"
                                                title="Lihat Struk">
                                            <i class="bi bi-receipt"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" 
                                                onclick="printStruk(<?php echo $trx['id']; ?>)"
                                                title="Print Struk">
                                            <i class="bi bi-printer"></i>
                                        </button>
                                        <a href="struk_detail.php?id=<?php echo $trx['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           target="_blank"
                                           title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                
                                <!-- Hidden div untuk data struk -->
                                <div id="struk-data-<?php echo $trx['id']; ?>" style="display: none;">
                                    <div class="struk-print">
                                        <div class="text-center mb-3">
                                            <h5 class="mb-1"><?php echo htmlspecialchars($user_data['nama_toko']); ?></h5>
                                            <small><?php echo htmlspecialchars($user_data['alamat']); ?></small><br>
                                            <small>Telp: <?php echo htmlspecialchars($user_data['telepon']); ?></small>
                                        </div>
                                        
                                        <div class="text-center mb-2">
                                            <small><?php echo date('d/m/Y H:i', strtotime($trx['tanggal'])); ?></small><br>
                                            <small>No. <?php echo htmlspecialchars($trx['no_transaksi']); ?></small><br>
                                            <small>Kasir: <?php echo htmlspecialchars($trx['nama_kasir'] ?? $_SESSION['username']); ?></small>
                                        </div>
                                        
                                        <hr class="my-2">
                                        
                                        <table class="table table-sm table-borderless small">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Harga</th>
                                                    <th class="text-end">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($details as $item): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['nama_produk']); ?></td>
                                                    <td class="text-end"><?php echo $item['jumlah'] . ' ' . $item['satuan']; ?></td>
                                                    <td class="text-end"><?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                                                    <td class="text-end"><?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                        
                                        <hr class="my-2">
                                        
                                        <div class="row small">
                                            <div class="col-8 text-end">Total :</div>
                                            <div class="col-4 text-end">Rp <?php echo number_format($trx['total_harga'], 0, ',', '.'); ?></div>
                                            <div class="col-8 text-end">Bayar :</div>
                                            <div class="col-4 text-end">Rp <?php echo number_format($trx['jumlah_bayar'], 0, ',', '.'); ?></div>
                                            <div class="col-8 text-end">Kembalian :</div>
                                            <div class="col-4 text-end">Rp <?php echo number_format($trx['kembalian'], 0, ',', '.'); ?></div>
                                        </div>
                                        
                                        <hr class="my-2">
                                        
                                        <div class="text-center small">
                                            <p class="mb-1">Terima Kasih</p>
                                            <p class="mb-0">Selamat Belanja Kembali</p>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i >= $page-2 && $i <= $page+2): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&search=<?php echo urlencode($search); ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-receipt fs-1 text-muted d-block mb-3"></i>
                        <h5 class="text-muted">Belum ada transaksi</h5>
                        <p class="text-muted">Mulai transaksi di halaman kasir</p>
                        <a href="index.php" class="btn btn-primary">
                            <i class="bi bi-cart me-2"></i>Ke Halaman Kasir
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal Lihat Struk -->
    <div class="modal fade" id="strukModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Struk Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="strukModalBody">
                    <!-- Konten akan diisi via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="printModalStruk()">
                        <i class="bi bi-printer me-1"></i>Print
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /**
         * Lihat struk di modal
         */
        function lihatStruk(transaksiId) {
            const strukData = document.getElementById('struk-data-' + transaksiId);
            if (strukData) {
                document.getElementById('strukModalBody').innerHTML = strukData.innerHTML;
            }
        }
        
        /**
         * Print struk tertentu
         */
        function printStruk(transaksiId) {
            const strukData = document.getElementById('struk-data-' + transaksiId);
            if (!strukData) return;
            
            const content = strukData.innerHTML;
            const printWindow = window.open('', '_blank');
            
            printWindow.document.write(`
                <html>
                <head>
                    <title>Struk Pembayaran</title>
                    <style>
                        body { 
                            font-family: 'Courier New', monospace; 
                            font-size: 12px;
                            width: 300px;
                            margin: 0 auto;
                            padding: 20px;
                        }
                        .struk-print { background-color: white; }
                        hr { border-top: 1px dashed #000; margin: 10px 0; }
                        .text-center { text-align: center; }
                        .text-end { text-align: right; }
                        .small { font-size: 11px; }
                        .table { width: 100%; border-collapse: collapse; }
                        .table td, .table th { padding: 3px 0; }
                        .mb-1 { margin-bottom: 3px; }
                        .mb-2 { margin-bottom: 6px; }
                        .mb-3 { margin-bottom: 10px; }
                        .mt-2 { margin-top: 6px; }
                        .fw-bold { font-weight: bold; }
                    </style>
                </head>
                <body>
                    ${content}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }
        
        /**
         * Print struk dari modal
         */
        function printModalStruk() {
            const modalBody = document.getElementById('strukModalBody');
            if (!modalBody) return;
            
            const content = modalBody.innerHTML;
            const printWindow = window.open('', '_blank');
            
            printWindow.document.write(`
                <html>
                <head>
                    <title>Struk Pembayaran</title>
                    <style>
                        body { 
                            font-family: 'Courier New', monospace; 
                            font-size: 12px;
                            width: 300px;
                            margin: 0 auto;
                            padding: 20px;
                        }
                        .struk-print { background-color: white; }
                        hr { border-top: 1px dashed #000; margin: 10px 0; }
                        .text-center { text-align: center; }
                        .text-end { text-align: right; }
                        .small { font-size: 11px; }
                        .table { width: 100%; border-collapse: collapse; }
                        .table td, .table th { padding: 3px 0; }
                    </style>
                </head>
                <body>
                    ${content}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }
        
        /**
         * Export ke Excel
         */
        function exportToExcel() {
            const tanggalAwal = document.querySelector('[name="tanggal_awal"]').value;
            const tanggalAkhir = document.querySelector('[name="tanggal_akhir"]').value;
            
            window.location.href = 'export_transaksi.php?tanggal_awal=' + tanggalAwal + 
                                   '&tanggal_akhir=' + tanggalAkhir;
        }
    </script>
</body>
</html>