<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$user_data = getUserData($conn, $user_id);
$toko_id = $user_data['toko_id'];

// Filter tanggal
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Ambil data user
$user_data = getUserData($conn, $user_id);

// Query untuk mendapatkan transaksi
$query = "SELECT t.*, 
                 COUNT(dt.id) as total_item,
                 COALESCE(SUM(dt.jumlah), 0) as total_qty
          FROM transaksi t 
          LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id 
          WHERE t.toko_id = ? AND DATE(t.tanggal) BETWEEN ? AND ? 
          GROUP BY t.id 
          ORDER BY t.tanggal DESC";

$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Error prepare statement: " . $conn->error . "<br>Query: " . $query);
}

$stmt->bind_param("iss", $toko_id, $tanggal_awal, $tanggal_akhir);
$stmt->execute();
$transaksi = $stmt->get_result();

// Hitung total penjualan
$query_total = "SELECT COALESCE(SUM(total_harga), 0) as total_penjualan,
                       COUNT(*) as total_transaksi,
                       COALESCE(AVG(total_harga), 0) as rata_rata,
                       COALESCE(MAX(total_harga), 0) as maksimal
                FROM transaksi 
                WHERE toko_id = ? AND DATE(tanggal) BETWEEN ? AND ?";

$stmt_total = $conn->prepare($query_total);
if ($stmt_total === false) {
    die("Error prepare statement total: " . $conn->error);
}

$stmt_total->bind_param("iss", $toko_id, $tanggal_awal, $tanggal_akhir);
$stmt_total->execute();
$total_result = $stmt_total->get_result();
$total = $total_result->fetch_assoc();

// Hitung total item terjual
$query_item = "SELECT COALESCE(SUM(dt.jumlah), 0) as total_item_terjual
               FROM transaksi t
               LEFT JOIN detail_transaksi dt ON t.id = dt.transaksi_id
               WHERE t.toko_id = ? AND DATE(t.tanggal) BETWEEN ? AND ?";

$stmt_item = $conn->prepare($query_item);
if ($stmt_item === false) {
    die("Error prepare statement item: " . $conn->error);
}

$stmt_item->bind_param("iss", $toko_id, $tanggal_awal, $tanggal_akhir);
$stmt_item->execute();
$item_result = $stmt_item->get_result();
$item_data = $item_result->fetch_assoc();
$total_item_terjual = $item_data['total_item_terjual'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>      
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
        .total-card { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
        }
        .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card.success { background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #333; }
        .stat-card.info { background: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%); color: #333; }
        .stat-card.warning { background: linear-gradient(135deg, #f6d365 0%, #fda085 100%); color: #333; }
        .table th { background-color: #f8f9fa; }
        .print-btn { margin-bottom: 20px; }
        @media print {
            .no-print { display: none; }
            body { background-color: white; }
            .stat-card { color: black !important; background: #f8f9fa !important; }
        }
        /* ==================== NAVBAR & DROPDOWN ==================== */
        .navbar {
            background: var(--primary-gradient);
            color: white;
            box-shadow: var(--shadow-sm);
            position: relative;
            z-index: 99999;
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
            box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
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

        .card-header.bg-info {
            background: var(--info-gradient);
        }

        .card-header.bg-warning {
            background: var(--warning-gradient);
        }

        .card-header.bg-primary {
            background: var(--primary-gradient);
        }

        .card.sticky-top {
            position: sticky;
            top: 20px;
            z-index: 1000;
        }

        /* ==================== BUTTON STYLES ==================== */
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102,126,234,0.4);
        }

        .btn-success {
            background: var(--success-gradient);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            color: #333;
            transition: all 0.3s;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(132,250,176,0.4);
        }

        .btn-outline-primary {
            border: 2px solid #667eea;
            color: #667eea;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-outline-primary:hover {
            background: var(--primary-gradient);
            border-color: transparent;
            color: white;
            transform: translateY(-2px);
        }

        /* ==================== CART STYLES ==================== */
        .cart-item {
            border-bottom: 1px solid #edf2f7;
            padding: 15px 0;
            transition: all 0.3s;
        }

        .cart-item:hover {
            background-color: #f8f9fa;
        }

        .cart-badge {
            background-color: var(--danger-color);
            color: white;
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 12px;
            margin-left: 10px;
        }

        /* ==================== INPUT STYLES ==================== */
        .barcode-input {
            font-size: 18px;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 10px 0 0 10px;
        }

        .barcode-input:focus {
            border-color: #667eea;
            box-shadow: none;
        }

        .jumlah-input {
            width: 70px;
            display: inline-block;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            padding: 5px;
            text-align: center;
        }

        /* ==================== TOTAL SECTION ==================== */
        .total-section {
            background: var(--primary-gradient);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-top: 15px;
        }

        .total-section h5 {
            margin: 0;
        }

        /* ==================== STRUK STYLES ==================== */
        .struk {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
            font-family: 'Courier New', monospace;
            font-size: 12px;
        }

        /* ==================== TABLE STYLES ==================== */
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        /* ==================== UTILITY CLASSES ==================== */
        .text-danger {
            color: var(--danger-color) !important;
            font-weight: 600;
        }

        .user-info {
            color: white;
            line-height: 1.2;
        }

        .user-info small {
            opacity: 0.9;
            font-size: 11px;
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state h5 {
            margin-bottom: 10px;
            font-weight: 600;
        }

        .empty-state p {
            margin-bottom: 20px;
            font-size: 14px;
        }

        /* Modal */
        .modal-content {
            border: none;
            border-radius: 15px;
        }

        .modal-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 15px 20px;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
            padding: 15px 20px;
        }

        /* Loading State */
        .update-loading {
            opacity: 0.5;
            pointer-events: none;
            position: relative;
        }

        .update-loading::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin-left: -10px;
            margin-top: -10px;
            border: 2px solid #667eea;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* ==================== RESPONSIVE ==================== */
        @media (max-width: 768px) {
            .dropdown-menu {
                right: 0 !important;
                left: auto !important;
            }
            
            .user-info {
                display: none;
            }
        }
        @media print {
            body { font-size: 12px; }
            table { width: 100%; }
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
                <span class="badge bg-secondary ms-1"><i class="bi bi-bar-chart-fill me-2"> Laporan</span></i>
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
        <!-- Filter Form -->
        <div class="card mb-4 no-print">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Laporan</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Awal</label>
                        <input type="date" name="tanggal_awal" class="form-control" value="<?php echo $tanggal_awal; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" name="tanggal_akhir" class="form-control" value="<?php echo $tanggal_akhir; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                            <button type="button" class="btn btn-success" onclick="window.print()">
                                <i class="bi bi-printer"></i> Print
                            </button>
                            <a href="export_excel.php?tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>" class="btn btn-info">
                                <i class="bi bi-file-excel"></i> Excel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Info Toko (untuk print) -->
        <div class="text-center mb-4 d-none d-print-block">
            <h3><?php echo htmlspecialchars($user_data['nama_toko']); ?></h3>
            <p><?php echo htmlspecialchars($user_data['alamat']); ?><br>
            Telp: <?php echo htmlspecialchars($user_data['telepon']); ?></p>
            <hr>
            <h5>LAPORAN TRANSAKSI</h5>
            <p>Periode: <?php echo date('d/m/Y', strtotime($tanggal_awal)); ?> - <?php echo date('d/m/Y', strtotime($tanggal_akhir)); ?></p>
        </div>
        
        <!-- Total Penjualan -->
        <div class="total-card">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0">Total Penjualan</h5>
                    <small>Periode: <?php echo date('d/m/Y', strtotime($tanggal_awal)); ?> - <?php echo date('d/m/Y', strtotime($tanggal_akhir)); ?></small>
                </div>
                <div class="col-md-6 text-end">
                    <h2 class="mb-0">Rp <?php echo number_format($total['total_penjualan'] ?? 0, 0, ',', '.'); ?></h2>
                </div>
            </div>
        </div>
        
        <!-- Statistik Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card primary">
                    <h6 class="card-title">Total Transaksi</h6>
                    <h3><?php echo number_format($total['total_transaksi'] ?? 0, 0, ',', '.'); ?></h3>
                    <small>transaksi</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card success">
                    <h6 class="card-title">Rata-rata Transaksi</h6>
                    <h3>Rp <?php echo number_format($total['rata_rata'] ?? 0, 0, ',', '.'); ?></h3>
                    <small>per transaksi</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card info">
                    <h6 class="card-title">Transaksi Tertinggi</h6>
                    <h3>Rp <?php echo number_format($total['maksimal'] ?? 0, 0, ',', '.'); ?></h3>
                    <small>nilai tertinggi</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <h6 class="card-title">Total Item Terjual</h6>
                    <h3><?php echo number_format($total_item_terjual, 0, ',', '.'); ?></h3>
                    <small>item</small>
                </div>
            </div>
        </div>
        
        <!-- Tabel Transaksi -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-table"></i> Daftar Transaksi</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>ID Transaksi</th>
                                <th>No Transaksi</th>
                                <th>Tanggal</th>
                                <th>Total Item</th>
                                <th>Total Qty</th>
                                <th>Total Harga</th>
                                <th>Jumlah Bayar</th>
                                <th>Kembalian</th>
                                <th class="no-print">Detail</th>
                                <th class="print">Print Struk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if ($transaksi && $transaksi->num_rows > 0): 
                                while ($row = $transaksi->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>#<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo str_pad($row['no_transaksi'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                                <td><?php echo $row['total_item']; ?> item</td>
                                <td><?php echo $row['total_qty']; ?> pcs</td>
                                <td>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($row['jumlah_bayar'], 0, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($row['kembalian'], 0, ',', '.'); ?></td>
                                <td class="no-print">
                                    <button class="btn btn-sm btn-info" type="button" data-bs-toggle="collapse" data-bs-target="#detail-<?php echo $row['id']; ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                                <td class="print">
                                    <button class="btn btn-sm btn-success" type="button" onclick="printStruk(<?php echo $row['id']; ?>)">
                                        <i class="bi bi-printer"></i>
                                    </button>
                                </td>                             
                            </tr>
                            <tr class="collapse no-print" id="detail-<?php echo $row['id']; ?>">
                                <td colspan="9">
                                    <div class="card card-body struk"id="struk-<?php echo $row['id']; ?>">
                                        <div>
                                        <h6>Detail Transaksi</h6>  
                                        ID Transaksi  #<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?> <br>
                                        No Transaksi  <?php echo str_pad($row['no_transaksi'], 5, '0', STR_PAD_LEFT); ?>
                                        </div>
                                        <table class="table table-sm table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Produk</th>
                                                    <th>Jumlah</th>
                                                    <th>Harga Satuan</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $detail_query = "SELECT dt.*, p.nama_produk 
                                                                FROM detail_transaksi dt 
                                                                JOIN produk p ON dt.produk_id = p.id 
                                                                WHERE dt.transaksi_id = ?";
                                                $detail_stmt = $conn->prepare($detail_query);
                                                
                                                if ($detail_stmt) {
                                                    $detail_stmt->bind_param("i", $row['id']);
                                                    $detail_stmt->execute();
                                                    $detail_result = $detail_stmt->get_result();
                                                    
                                                    while ($detail = $detail_result->fetch_assoc()):
                                                    ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($detail['nama_produk']); ?></td>
                                                        <td><?php echo $detail['jumlah']; ?></td>
                                                        <td>Rp <?php echo number_format($detail['harga'], 0, ',', '.'); ?></td>
                                                        <td>Rp <?php echo number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                                                    </tr>
                                                    <?php 
                                                    endwhile;
                                                }
                                                ?>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-end">Total:</th>
                                                    <th>Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            else: 
                            ?>
                            <tr>
                                <td colspan="9" class="text-center">Tidak ada data transaksi untuk periode ini</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto submit filter saat tanggal berubah
        document.querySelectorAll('input[type="date"]').forEach(input => {
            input.addEventListener('change', function() {
                this.form.submit();
            });
        });
    </script>
    <script>
function printStruk(id) {
    const strukContent = document.getElementById('struk-' + id);
    if (!strukContent) {
        alert('Tidak ada struk untuk dicetak');
        return;
    }

    const content = strukContent.cloneNode(true);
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
                .struk { background-color: white; }
                hr { border-top: 1px dashed #000; margin: 10px 0; }
                .text-center { text-align: center; }
                .text-end { text-align: right; }
                .small { font-size: 11px; }
                .table { width: 100%; border-collapse: collapse; }
                .table td, .table th { padding: 3px 0; }
            </style>
        </head>
        <body>
            ${content.outerHTML}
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
    </script>    
</body>
</html>