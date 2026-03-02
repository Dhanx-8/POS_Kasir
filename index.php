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

// Ambil pesan dari session
$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;

// Hapus pesan dari session setelah diambil
unset($_SESSION['message'], $_SESSION['error'], $_SESSION['success']);


// Query transaksi hanya untuk toko ini
$query = "SELECT * FROM transaksi WHERE toko_id = ? ORDER BY id DESC LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $toko_id);
$stmt->execute();
$transaksi = $stmt->get_result();


// ==================== INISIALISASI KERANJANG ====================
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


// ==================== VALIDASI KERANJANG ====================
if (!empty($_SESSION['cart'])) {
    $valid_cart = [];
    foreach ($_SESSION['cart'] as $item) {
        // Cek apakah produk masih ada di database
        $check_query = "SELECT id, stok FROM produk WHERE id = ? AND toko_id = ?";
        $check_stmt = $conn->prepare($check_query);
        if ($check_stmt) {
            $check_stmt->bind_param("ii", $item['id'], $toko_id);
            if ($check_stmt->execute()) {
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $db_produk = $check_result->fetch_assoc();
                    $item['max_stok'] = $db_produk['stok'];
                    
                    // Validasi jumlah tidak melebihi stok
                    if ($item['jumlah'] > $db_produk['stok']) {
                        $item['jumlah'] = $db_produk['stok'];
                        $item['subtotal'] = $item['harga'] * $db_produk['stok'];
                    }
                    
                    if ($item['jumlah'] > 0) {
                        $valid_cart[] = $item;
                    }
                }
            }
            $check_stmt->close();
        }
    }
    $_SESSION['cart'] = $valid_cart;
}

// ==================== HANDLER ACTION ====================

/**
 * Hapus item dari keranjang
 */
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Filter out the item
    $new_cart = [];
    foreach ($_SESSION['cart'] as $item) {
        if ($item['id'] != $id) {
            $new_cart[] = $item;
        }
    }
    $_SESSION['cart'] = $new_cart;
    
    $_SESSION['success'] = "Item berhasil dihapus dari keranjang";
    header("Location: index.php");
    exit;
}

/**
 * Proses scan barcode
 */
if (isset($_POST['scan_barcode'])) {
    $barcode = trim($_POST['barcode'] ?? '');
    
    if (!empty($barcode)) {
        $query = "SELECT * FROM produk WHERE barcode = ? AND toko_id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("si", $barcode, $toko_id);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $produk = $result->fetch_assoc();
                    
                    if ($produk['stok'] <= 0) {
                        $_SESSION['error'] = "Stok produk {$produk['nama_produk']} habis!";
                    } else {
                        // Initialize cart if not exists
                        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                            $_SESSION['cart'] = [];
                        }
                        
                        $found = false;
                        foreach ($_SESSION['cart'] as &$item) {
                            if ($item['id'] == $produk['id']) {
                                if (($item['jumlah'] + 1) > $produk['stok']) {
                                    $_SESSION['error'] = "Stok produk {$produk['nama_produk']} tidak mencukupi! (Stok: {$produk['stok']})";
                                } else {
                                    $item['jumlah'] += 1;
                                    $item['subtotal'] = $item['jumlah'] * $item['harga'];
                                    $_SESSION['success'] = "Jumlah produk diperbarui";
                                }
                                $found = true;
                                break;
                            }
                        }
                        unset($item); // Important: break the reference
                        
                        if (!$found && !isset($_SESSION['error'])) {
                            $_SESSION['cart'][] = [
                                'id' => $produk['id'],
                                'barcode' => $produk['barcode'],
                                'nama' => $produk['nama_produk'],
                                'harga' => $produk['harga_jual'],
                                'jumlah' => 1,
                                'subtotal' => $produk['harga_jual'],
                                'max_stok' => $produk['stok']
                            ];
                            $_SESSION['success'] = "Produk berhasil ditambahkan ke keranjang";
                        }
                    }
                } else {
                    $_SESSION['error'] = "Produk dengan barcode $barcode tidak ditemukan!";
                }
            } else {
                $_SESSION['error'] = "Error eksekusi query: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Gagal menyiapkan query: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Barcode tidak boleh kosong!";
    }
    
    // Redirect untuk refresh halaman dan menampilkan pesan
    header("Location: index.php");
    exit;
}

/**
 * Tambah produk dari click tabel
 */
if (isset($_POST['tambah_tabel'])) {
    $produk_id = (int)($_POST['produk_id'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 1);

    if ($produk_id > 0 && $jumlah > 0) {
        $query = "SELECT * FROM produk WHERE id = ? AND toko_id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("ii", $produk_id, $toko_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $produk = $result->fetch_assoc();
                
                if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                // Cek stok
                if ($produk['stok'] < $jumlah) {
                    $_SESSION['error'] = "Stok produk {$produk['nama_produk']} tidak mencukupi!";
                } else {
                    $found = false;
                    foreach ($_SESSION['cart'] as &$item) {
                        if ($item['id'] == $produk['id']) {
                            $total_request = $item['jumlah'] + $jumlah;
                            if ($total_request > $produk['stok']) {
                                $_SESSION['error'] = "Stok produk {$produk['nama_produk']} tidak mencukupi! (Stok: {$produk['stok']}, Di keranjang: {$item['jumlah']})";
                            } else {
                                $item['jumlah'] = $total_request;
                                $item['subtotal'] = $item['jumlah'] * $item['harga'];
                                $_SESSION['success'] = "Jumlah produk diperbarui";
                            }
                            $found = true;
                            break;
                        }
                    }
                    unset($item); // Important: break the reference

                    if (!$found && !isset($_SESSION['error'])) {
                        $_SESSION['cart'][] = [
                            'id' => $produk['id'],
                            'barcode' => $produk['barcode'],
                            'nama' => $produk['nama_produk'],
                            'harga' => $produk['harga_jual'],
                            'jumlah' => $jumlah,
                            'subtotal' => $produk['harga_jual'] * $jumlah,
                            'max_stok' => $produk['stok']
                        ];
                        $_SESSION['success'] = "Produk berhasil ditambahkan ke keranjang";
                    }
                }
            } else {
                $_SESSION['error'] = "Produk tidak ditemukan!";
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "Gagal menyiapkan query: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Produk tidak valid!";
    }
    
    // Redirect untuk refresh halaman dan menampilkan pesan
    header("Location: index.php");
    exit;
}

/**
 * TAMBAHAN: Tambah produk baru dari halaman ini
 */
if (isset($_POST['tambah_produk_baru'])) {
    $barcode = trim($_POST['barcode_baru'] ?? '');
    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $harga_jual = (int)($_POST['harga_jual'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    $stok_minimal = (int)($_POST['stok_minimal'] ?? 5);
    $satuan = trim($_POST['satuan'] ?? 'pcs');
    $kategori_id = (int)($_POST['kategori_id'] ?? 0);
    
    // Validasi
    $errors = [];
    if (empty($nama_produk)) $errors[] = "Nama produk harus diisi";
    if ($harga_jual <= 0) $errors[] = "Harga jual harus lebih dari 0";
    if ($stok < 0) $errors[] = "Stok tidak boleh negatif";
    
    // Barcode boleh kosong, tapi jika diisi harus unik
    if (!empty($barcode)) {
        $check_query = "SELECT id FROM produk WHERE barcode = ? AND toko_id = ?";
        $check_stmt = $conn->prepare($check_query);
        if ($check_stmt) {
            $check_stmt->bind_param("si", $barcode, $toko_id);
            if ($check_stmt->execute()) {
                $check_result = $check_stmt->get_result();
                if ($check_result->num_rows > 0) {
                    $errors[] = "Barcode sudah digunakan";
                }
            }
            $check_stmt->close();
        }
    }
    
    if (empty($errors)) {
        // Jika barcode kosong, set jadi NULL
        $barcode_value = !empty($barcode) ? $barcode : null;
        
        $query = "INSERT INTO produk (toko_id,user_id, barcode, nama_produk, harga_jual, stok, stok_minimal, satuan,kategori_id) 
                  VALUES (?,?, ?, ?, ?, ?, ?, ?,?)";
        $stmt = $conn->prepare($query);
        if ($stmt) {
            $stmt->bind_param("issiiisii", $toko_id, $user_id, $barcode_value, $nama_produk, $harga_jual, $stok, $stok_minimal, $satuan,$kategori_id);
            
            if ($stmt->execute()) {
                $produk_id = $conn->insert_id;
                $success = "Produk berhasil ditambahkan!";
                
                // Auto tambah ke keranjang jika stok > 0
                if ($stok > 0) {
                    $_SESSION['cart'][] = [
                        'id' => $produk_id,
                        'barcode' => $barcode,
                        'nama' => $nama_produk,
                        'harga' => $harga_jual,
                        'jumlah' => 1,
                        'subtotal' => $harga_jual,
                        'max_stok' => $stok
                    ];
                    $message = "Produk berhasil ditambahkan ke keranjang!";
                }
            } else {
                $error = "Gagal menambahkan produk: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Gagal menyiapkan query: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

/**
 * AJAX update cart
 */
if (isset($_POST['ajax_update_cart'])) {
    $produk_id = (int)($_POST['produk_id'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);

    $response = [
        'success' => false, 
        'message' => '',
        'cart_items' => [],
        'new_total' => 0,
        'cart_count' => 0,
        'cart_empty' => true
    ];

    if ($produk_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM produk WHERE id=? AND toko_id=?");
        $stmt->bind_param("ii", $produk_id, $toko_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $produk = $result->fetch_assoc();
            $response['max_stok'] = $produk['stok'];

            if ($jumlah > $produk['stok']) {
                $response['message'] = "Stok {$produk['nama_produk']} tidak mencukupi (Stok: {$produk['stok']})";
            } else {
                if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                $found = false;
                foreach ($_SESSION['cart'] as &$item) {
                    if ($item['id'] == $produk_id) {
                        if ($jumlah == 0) {
                            $item = null;
                        } else {
                            $item['jumlah'] = $jumlah;
                            $item['subtotal'] = $jumlah * $item['harga'];
                        }
                        $found = true;
                        break;
                    }
                }
                unset($item);

                if (!$found && $jumlah > 0) {
                    $_SESSION['cart'][] = [
                        'id' => $produk['id'],
                        'barcode' => $produk['barcode'],
                        'nama' => $produk['nama_produk'],
                        'harga' => $produk['harga_jual'],
                        'jumlah' => $jumlah,
                        'subtotal' => $produk['harga_jual'] * $jumlah,
                        'max_stok' => $produk['stok']
                    ];
                }

                // Rebuild cart dan hitung ulang
                $new_cart = [];
                $new_total = 0;
                $cart_count = 0;
                
                foreach ($_SESSION['cart'] as $key => $item) {
                    if ($item !== null) {
                        $new_cart[] = $item;
                        $new_total += $item['subtotal'];
                        $cart_count += $item['jumlah'];
                        
                        // Kumpulkan data untuk response
                        $response['cart_items'][] = [
                            'id' => $item['id'],
                            'nama' => $item['nama'],
                            'harga' => $item['harga'],
                            'jumlah' => $item['jumlah'],
                            'subtotal' => $item['subtotal'],
                            'max_stok' => $item['max_stok']
                        ];
                    }
                }
                
                $_SESSION['cart'] = $new_cart;

                $response['success'] = true;
                $response['new_total'] = $new_total;
                $response['cart_count'] = $cart_count;
                $response['cart_empty'] = empty($new_cart);
                
                // Kirim juga subtotal untuk produk yang diupdate
                if ($found && $jumlah > 0) {
                    foreach ($new_cart as $item) {
                        if ($item['id'] == $produk_id) {
                            $response['new_subtotal'] = $item['subtotal'];
                            break;
                        }
                    }
                }
            }
        } else {
            $response['message'] = "Produk tidak ditemukan!";
        }
        $stmt->close();
    } else {
        $response['message'] = "Produk invalid!";
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

/**
 * Proses pembayaran
 */
if (isset($_POST['proses_bayar'])) {
    $jumlah_bayar = (int)($_POST['jumlah_bayar'] ?? 0);
    
    // Hitung total
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['subtotal'];
    }
    
    if ($jumlah_bayar >= $total && $total > 0) {
        $kembalian = $jumlah_bayar - $total;
        
        // Nonaktifkan foreign key check sementara
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $conn->begin_transaction();
        
        try {
            // Generate no transaksi
            $no_transaksi = 'TRX' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            // Insert ke tabel transaksi
            $query = "INSERT INTO transaksi (toko_id,no_transaksi, user_id, total_harga, jumlah_bayar, kembalian, metode_bayar, tanggal) 
                      VALUES (?,?, ?, ?, ?, ?, 'tunai', NOW())";
            $stmt = $conn->prepare($query);
            if (!$stmt) throw new Exception("Gagal prepare query transaksi: " . $conn->error);
            
            $stmt->bind_param("isiiii", $toko_id, $no_transaksi, $user_id, $total, $jumlah_bayar, $kembalian);
            if (!$stmt->execute()) throw new Exception("Gagal insert transaksi: " . $stmt->error);
            
            $transaksi_id = $conn->insert_id;
            
            // Insert detail transaksi
            foreach ($_SESSION['cart'] as $item) {
                // Cek stok lagi
                $query_cek = "SELECT stok, nama_produk FROM produk WHERE id = ? AND toko_id = ?";
                $stmt_cek = $conn->prepare($query_cek);
                if (!$stmt_cek) throw new Exception("Gagal prepare query cek stok");
                
                $stmt_cek->bind_param("ii", $item['id'], $toko_id);
                $stmt_cek->execute();
                $result_cek = $stmt_cek->get_result();
                $produk = $result_cek->fetch_assoc();
                $stmt_cek->close();
                
                if ($produk['stok'] < $item['jumlah']) {
                    throw new Exception("Stok {$produk['nama_produk']} tidak mencukupi!");
                }
                
                // Insert detail
                $query = "INSERT INTO detail_transaksi (toko_id,transaksi_id, produk_id, jumlah, harga, subtotal) 
                          VALUES (?,?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                if (!$stmt) throw new Exception("Gagal prepare query detail");
                
                $stmt->bind_param("iiiiii",$toko_id, $transaksi_id, $item['id'], $item['jumlah'], $item['harga'], $item['subtotal']);
                if (!$stmt->execute()) throw new Exception("Gagal insert detail: " . $stmt->error);
                $stmt->close();
                
                // Update stok
                $query = "UPDATE produk SET stok = stok - ? WHERE id = ? AND toko_id = ?";
                $stmt = $conn->prepare($query);
                if (!$stmt) throw new Exception("Gagal prepare query update stok");
                
                $stmt->bind_param("iii", $item['jumlah'], $item['id'], $toko_id);
                if (!$stmt->execute()) throw new Exception("Gagal update stok: " . $stmt->error);
                $stmt->close();
            }
            
            $conn->commit();
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            
            // Simpan data transaksi untuk struk
            $_SESSION['last_transaction'] = [
                'id' => $transaksi_id,
                'no_transaksi' => $no_transaksi,
                'tanggal' => date('Y-m-d H:i:s'),
                'total' => $total,
                'bayar' => $jumlah_bayar,
                'kembalian' => $kembalian,
                'items' => $_SESSION['cart'],
                'nama_toko' => $user_data['nama_toko'],
                'alamat' => $user_data['alamat'],
                'telepon' => $user_data['telepon']
            ];
            
            $_SESSION['cart'] = [];
            
            $success = "Transaksi berhasil! Kembalian: Rp " . number_format($kembalian, 0, ',', '.');
        } catch (Exception $e) {
            $conn->rollback();
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        if ($total == 0) {
            $error = "Keranjang belanja kosong!";
        } else {
            $error = "Jumlah bayar kurang!";
        }
    }
}

// Hitung total untuk ditampilkan
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['subtotal'];
}

// Ambil data produk untuk dropdown (bisa kosong)
$produk_result = null;
$total_produk = 0;

$produk_query = "SELECT * FROM produk WHERE toko_id = ? ORDER BY nama_produk";
$stmt_produk = $conn->prepare($produk_query);
if ($stmt_produk) {
    $stmt_produk->bind_param("i", $toko_id);
    if ($stmt_produk->execute()) {
        $produk_result = $stmt_produk->get_result();
        $total_produk = $produk_result->num_rows;
        
        // Reset pointer result untuk digunakan nanti
        if ($total_produk > 0) {
            $produk_result->data_seek(0);
        }
    }
    $stmt_produk->close();
} else {
    $error = "Gagal mengambil data produk: " . $conn->error;
}

// AMBIL DATA PRODUK UNTUK DITAMPILKAN
$kategori_filter = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

if ($kategori_filter > 0) {
    $query_produk = "SELECT p.*, k.nama_kategori 
                     FROM produk p
                     LEFT JOIN kategori k ON p.kategori_id = k.id
                     WHERE p.toko_id = ? AND p.kategori_id = ?
                     ORDER BY p.id DESC";
    $stmt_produk = $conn->prepare($query_produk);
    $stmt_produk->bind_param("ii", $toko_id, $kategori_filter);
} else {
    $query_produk = "SELECT p.*, k.nama_kategori 
                     FROM produk p
                     LEFT JOIN kategori k ON p.kategori_id = k.id
                     WHERE p.toko_id = ? 
                     ORDER BY p.id DESC";
    $stmt_produk = $conn->prepare($query_produk);
    $stmt_produk->bind_param("i", $toko_id);
}

$stmt_produk->execute();
$produk_result = $stmt_produk->get_result();

// Simpan hasil query ke array untuk digunakan berulang kali
$daftar_produk = [];
while ($row = $produk_result->fetch_assoc()) {
    $daftar_produk[] = $row;
}
$total_produk = count($daftar_produk);
$stmt_produk->close();

// Untuk dropdown manual, gunakan array yang sama
$produk_untuk_dropdown = $daftar_produk;
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Kasir - <?php echo htmlspecialchars($user_data['nama_toko']); ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    
    <!-- Style untuk scanner -->
<style>
    #barcode-video-container {
    min-height: 240px;
    background: #1a1a1a;
    border-radius: 8px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ddd;
}

#barcode-video-container video {
    width: 100%;
    height: auto;
    border-radius: 6px;
    object-fit: cover;
}

#barcode-video-container canvas {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.scanner-active {
    border-color: #28a745;
    box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
}

/* Style untuk scanner dengan visual guide */
#barcode-video-container {
    min-height: 300px;
    background: #1a1a1a;
    border-radius: 12px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ddd;
    overflow: hidden;
    margin-top: 15px;
}

#barcode-video-container video {
    width: 100%;
    height: auto;
    border-radius: 10px;
    object-fit: cover;
    transform: scaleX(-1); /* Mirror untuk preview lebih natural */
}

#barcode-video-container canvas {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

/* Overlay untuk guide scanning */
#barcode-video-container::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 80%;
    height: 30%;
    border: 2px solid rgba(255, 255, 255, 0.5);
    border-radius: 10px;
    box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.3);
    pointer-events: none;
    z-index: 10;
}

/* Animasi scan line */
@keyframes scan {
    0% {
        top: 20%;
    }
    100% {
        top: 80%;
    }
}

#barcode-video-container .scan-line {
    position: absolute;
    left: 10%;
    width: 80%;
    height: 2px;
    background: linear-gradient(90deg, transparent, #00ff00, transparent);
    animation: scan 2s linear infinite;
    z-index: 15;
    pointer-events: none;
}

/* Status indicator */
.scanner-status {
    position: absolute;
    bottom: 10px;
    left: 10px;
    right: 10px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 5px;
    border-radius: 5px;
    font-size: 12px;
    text-align: center;
    z-index: 20;
}

/* Debug info */
#debugInfo {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(0,0,0,0.8);
    color: #00ff00;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-family: monospace;
    z-index: 1000;
    max-width: 90%;
    word-break: break-all;
}

/* Tombol scanner */
#scanner-controls {
    margin-top: 15px;
}

#scanner-controls .btn {
    padding: 8px 20px;
    font-weight: 500;
    border-radius: 25px;
}

/* Highlight saat barcode terdeteksi */
#barcode-video-container.detected {
    border-color: #28a745;
    box-shadow: 0 0 30px rgba(40, 167, 69, 0.7);
}
</style>
<body>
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
                <span class="badge bg-secondary ms-1"><i class="bi bi-house-fill me-1"> Home</span></i>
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
        </div>
    </nav>

    <div class="container">
        <!-- ==================== ALERT MESSAGES ==================== -->
        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- ==================== MAIN CONTENT ==================== -->
        <div class="row g-4">
            <!-- Kolom Kiri -->
            <div class="col-lg-8">
                <!-- Scan Barcode -->
                    <div class="card">
                        <div class="card-header">
                            <i class="bi bi-upc-scan me-2"></i>Scan Barcode
                        </div>
                        <div class="card-body">
                            <form method="POST" id="scanForm">
                                <div class="input-group mb-3">
                                    <input type="text" 
                                        class="form-control barcode-input" 
                                        id="barcode" 
                                        name="barcode" 
                                        placeholder="Scan barcode di sini..." 
                                        autofocus>
                                    <button type="submit" name="scan_barcode" class="btn btn-primary">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah
                                    </button>
                                </div>
                                
                                <!-- Container untuk video scanner -->
                                <div id="scanner-container" style="position: relative; width: 100%; margin-top: 10px;">
                                    <div id="barcode-video-container" style="width: 100%; background: #f0f0f0; border-radius: 8px; overflow: hidden;">
                                        <!-- Quagga akan menempatkan video di sini -->
                                    </div>
                                    <div id="scanner-controls" class="mt-2 text-center">
                                        <button type="button" id="startScanner" class="btn btn-sm btn-success">
                                            <i class="bi bi-camera-video"></i> Mulai Scan
                                        </button>
                                        <button type="button" id="stopScanner" class="btn btn-sm btn-danger d-none">
                                            <i class="bi bi-camera-video-off"></i> Stop Scan
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                     
                    <!-- Daftar Produk -->
                    <div class="card">                    
                        <div class="card-header  d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box2-fill"></i> Daftar Produk</span>
                            <div class= "d-flex align-items-center">
                            <form method="GET" class="me-3 btn-light-soft">
                                <div class="input-group">
                                    <select name="kategori" class="form-select" style="padding: -4px;" onchange="this.form.submit()">
                                        <option value="0" >Semua Kategori</option>
                                        <?php
                                        $kategori_query = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
                                        while ($kat = $kategori_query->fetch_assoc()) {
                                            $selected = ($kategori_filter == $kat['id']) ? 'selected' : '';
                                            echo "<option value='{$kat['id']}' $selected>" . htmlspecialchars($kat['nama_kategori']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                    <noscript></noscript>
                                </div>
                            </form>                        
                            <button type="button" class="btn btn-light-soft" data-bs-toggle="modal" data-bs-target="#tambahProdukModal">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Produk
                            </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if ($total_produk > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead>
                                            <tr>
                                                <th>Barcode</th>
                                                <th>Nama Produk</th>
                                                <th>Harga Jual</th>
                                                <th>Stok</th>
                                                <th>Tambah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($daftar_produk as $produk): ?>
                                            <?php
                                            $stok_minimal = $produk['stok_minimal'] ?? 5;
                                            $stok_class = $produk['stok'] <= $stok_minimal ? 'text-danger fw-bold' : '';
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($produk['barcode'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($produk['nama_produk']); ?></td>
                                                <td>Rp <?php echo number_format($produk['harga_jual'], 0, ',', '.'); ?></td>
                                                <td class="<?php echo $stok_class; ?>">
                                                    <?php echo $produk['stok'] . ' ' . ($produk['satuan'] ?? 'pcs'); ?>
                                                </td>
                                                <td>
                                                    <form method="POST">
                                                        <input type="hidden" name="produk_id" value="<?php echo $produk['id']; ?>">
                                                        <input type="hidden" name="jumlah" value="1">
                                                        <button type="submit" name="tambah_tabel" class="btn btn-primary btn-sm">
                                                            <i class="bi bi-plus-circle"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <!-- Empty State -->
                                <div class="empty-state">
                                    <i class="bi bi-box"></i>
                                    <h5>Belum Ada Produk</h5>
                                    <p>Mulai dengan menambahkan produk pertama Anda ke dalam sistem.</p>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahProdukModal">
                                        <i class="bi bi-plus-circle me-2"></i>Tambah Produk Baru
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
        </div>   
            <!-- Kolom Kanan -->
            <div class="col-lg-4">
                <!-- Keranjang Belanja -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-cart me-2"></i>Keranjang Belanja</span>
                        <span class="cart-badge" id="cartCount"><?php echo isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; ?></span>
                    </div>
                    
                    <div class="card-body p-0">
                        <div class="p-3" id="cartItems" style="max-height: 400px; overflow-y: auto;">
                           <?php if (empty($_SESSION['cart'] ?? [])): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-cart-x fs-1 d-block mb-3"></i>
                                    <p>Keranjang belanja kosong</p>
                                    <?php if ($total_produk == 0): ?>
                                    <p class="small">Tambahkan produk terlebih dahulu</p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                                    <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>" data-produk-id="<?php echo $item['id']; ?>" data-id="<?php echo $item['id']; ?>">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['nama']); ?></strong><br>
                                                <small class="text-muted">Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></small>
                                            </div>
                                            <strong class="item-subtotal text-primary" id="subtotal-<?php echo $item['id']; ?>">
                                                Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>
                                            </strong>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                <label class="me-2 small text-muted">Jml:</label>
                                                <input type="number" 
                                                    class="form-control form-control-sm jumlah-input" 
                                                    value="<?php echo $item['jumlah']; ?>" 
                                                    min="0" 
                                                    max="<?php echo $item['max_stok']; ?>"
                                                    onchange="updateCart(<?php echo $item['id']; ?>, this.value)"
                                                    id="input-<?php echo $item['id']; ?>"
                                                    style="width: 70px;">
                                                <span class="ms-2 small text-muted">/<?php echo $item['max_stok']; ?></span>
                                            </div>
                                            <a href="?hapus=<?php echo intval($item['id']); ?>" 
                                                class="btn btn-sm bi bi-trash btn-outline-danger"
                                                onclick="return confirm('Hapus item ini?')"></a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="total-section" id="totalSection">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Total</h5>
                                <h4 class="mb-0" id="totalAmount">Rp <?php echo number_format($total, 0, ',', '.'); ?></h4>
                            </div>
                        </div>
                        
                        <?php if (!empty($_SESSION['cart'])): ?>
                        <div class="p-3">
                            <form method="POST" id="paymentForm">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Jumlah Bayar</label>
                                    <input type="number" 
                                           name="jumlah_bayar" 
                                           id="jumlahBayar" 
                                           class="form-control form-control-lg" 
                                           placeholder="Masukkan jumlah bayar"
                                           required 
                                           min="<?php echo $total; ?>" 
                                           step="100"
                                           onkeyup="hitungKembalian()"
                                           onchange="hitungKembalian()">
                                    <div class="mt-2 text-end" id="kembalianInfo"></div>
                                </div>
                                <button type="submit" name="proses_bayar" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-cash-stack me-2"></i>Proses Pembayaran
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Struk Transaksi Terakhir -->
                <?php if (isset($_SESSION['last_transaction'])): ?>
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <i class="bi bi-receipt me-2"></i>Struk Terakhir
                    </div>
                    <div class="card-body struk" id="strukContent">
                        <div class="text-center mb-3">
                            <h5 class="mb-1"><?php echo htmlspecialchars($_SESSION['last_transaction']['nama_toko']); ?></h5>
                            <small><?php echo htmlspecialchars($_SESSION['last_transaction']['alamat']); ?></small><br>
                            <small>Telp: <?php echo htmlspecialchars($_SESSION['last_transaction']['telepon']); ?></small>
                        </div>
                        
                        <div class="text-center mb-2">
                            <small><?php echo date('d/m/Y H:i', strtotime($_SESSION['last_transaction']['tanggal'])); ?></small><br>
                            <small>No. <?php echo htmlspecialchars($_SESSION['last_transaction']['no_transaksi']); ?></small><br>
                            <small>Kasir: <?php echo htmlspecialchars($_SESSION['username']); ?></small>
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
                                <?php foreach ($_SESSION['last_transaction']['items'] as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['nama']); ?></td>
                                    <td class="text-end"><?php echo $item['jumlah']; ?></td>
                                    <td class="text-end"><?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                                    <td class="text-end"><?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <hr class="my-2">
                        
                        <div class="row small">
                            <div class="col-8 text-end">Total :</div>
                            <div class="col-4 text-end">Rp <?php echo number_format($_SESSION['last_transaction']['total'], 0, ',', '.'); ?></div>
                            <div class="col-8 text-end">Bayar :</div>
                            <div class="col-4 text-end">Rp <?php echo number_format($_SESSION['last_transaction']['bayar'], 0, ',', '.'); ?></div>
                            <div class="col-8 text-end">Kembalian :</div>
                            <div class="col-4 text-end">Rp <?php echo number_format($_SESSION['last_transaction']['kembalian'], 0, ',', '.'); ?></div>
                        </div>
                        
                        <hr class="my-2">
                        
                        <div class="text-center small">
                            <p class="mb-1">Terima Kasih</p>
                            <p class="mb-0">Selamat Belanja Kembali</p>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <button class="btn btn-sm btn-primary" onclick="printStruk()">
                            <i class="bi bi-printer me-1"></i>Print Struk
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div> <!-- Tutup col-lg-4 -->
        </div> <!-- Tutup row -->
    </div> <!-- Tutup container -->

    <!-- ==================== MODAL TAMBAH PRODUK ==================== -->
    <div class="modal fade" id="tambahProdukModal" tabindex="-1" aria-labelledby="tambahProdukModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tambahProdukModalLabel">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Produk Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Barcode</label>
                            <input type="text" name="barcode_baru" class="form-control" 
                                   placeholder="Masukkan barcode produk (opsional)">
                            <small class="text-muted">Kosongkan jika tidak ada barcode</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="nama_produk" class="form-control" required 
                                   placeholder="Masukkan nama produk">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kategori</label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php
                                $kategori_query = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
                                while ($kat = $kategori_query->fetch_assoc()) {
                                    echo "<option value='{$kat['id']}'>" . htmlspecialchars($kat['nama_kategori']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>                       
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Harga Jual <span class="text-danger">*</span></label>
                                <input type="number" name="harga_jual" class="form-control" required 
                                       placeholder="0" min="100">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Stok Awal</label>
                                <input type="number" name="stok" class="form-control" 
                                       placeholder="0" min="0" value="0">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Stok Minimal</label>
                                <input type="number" name="stok_minimal" class="form-control" 
                                       placeholder="5" min="1" value="5">
                                <small class="text-muted">Peringatan jika stok di bawah ini</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Satuan</label>
                                <select name="satuan" class="form-select">
                                    <option value="pcs">Pcs</option>
                                    <option value="unit">Unit</option>
                                    <option value="box">Box</option>
                                    <option value="pack">Pack</option>
                                    <option value="kg">Kg</option>
                                    <option value="liter">Liter</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Produk akan otomatis masuk ke keranjang jika stok > 0
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_produk_baru" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- ==================== SCRIPTS ==================== -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ==================== GLOBAL VARIABLES ====================
        let updateTimeout = null;
        
        // ==================== DOCUMENT READY ====================
        document.addEventListener('DOMContentLoaded', function() {
                        
            // Auto focus barcode
            const barcodeInput = document.getElementById('barcode');
            if (barcodeInput) {
                barcodeInput.focus();
                
                // Submit form saat enter
                barcodeInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        document.getElementById('scanForm').submit();
                    }
                });
            }
            
            // Auto focus di modal ketika dibuka
            const tambahProdukModal = document.getElementById('tambahProdukModal');
            if (tambahProdukModal) {
                tambahProdukModal.addEventListener('shown.bs.modal', function () {
                    document.querySelector('[name="barcode_baru"]').focus();
                });
            }
        });
        
        

/**
 * Update cart dengan AJAX
 * @param {number} produkId - ID produk
 * @param {number} jumlah - Jumlah baru
 */
function updateCart(produkId, jumlah) {
    clearTimeout(updateTimeout);
    
    updateTimeout = setTimeout(() => {
        // Validasi jumlah
        jumlah = parseInt(jumlah);
        if (isNaN(jumlah) || jumlah < 0) jumlah = 0;
        
        const currentInput = document.getElementById('input-' + produkId);
        const currentValue = currentInput ? currentInput.value : jumlah;
        
        // Tampilkan loading
        if (currentInput) {
            currentInput.disabled = true;
            currentInput.style.opacity = '0.5';
        }

        fetch('index.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'ajax_update_cart=1&produk_id=' + produkId + '&jumlah=' + jumlah
        })
        .then(response => response.json())
        .then(data => {
            if (currentInput) {
                currentInput.disabled = false;
                currentInput.style.opacity = '1';
            }
            
            if (data.success) {
                // Render ulang seluruh keranjang untuk menghindari inkonsistensi
                renderCart(data.cart_items, data.new_total, data.cart_count);
                
                // Update total
                updateTotalDisplay(data.new_total);
                updateCartCount(data.cart_count);
                updatePaymentForm(data.cart_empty, data.new_total);
                hitungKembalian();
            } else {
                alert(data.message || 'Terjadi kesalahan');
                if (currentInput) {
                    currentInput.value = currentValue;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (currentInput) {
                currentInput.disabled = false;
                currentInput.style.opacity = '1';
            }
            alert('Terjadi kesalahan koneksi. Silakan coba lagi.');
        });
    }, 500);
}

/**
 * Render ulang keranjang belanja
 */
function renderCart(cartItems, total, count) {
    const cartContainer = document.getElementById('cartItems');
    if (!cartContainer) return;
    
    if (!cartItems || cartItems.length === 0) {
        cartContainer.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="bi bi-cart-x fs-1 d-block mb-3"></i>
                <p>Keranjang belanja kosong</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    cartItems.forEach(item => {
        html += `
            <div class="cart-item" id="cart-item-${item.id}" data-produk-id="${item.id}">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <strong>${escapeHtml(item.nama)}</strong><br>
                        <small class="text-muted">Rp ${formatRupiah(item.harga)}</small>
                    </div>
                    <strong class="item-subtotal text-primary" id="subtotal-${item.id}">
                        Rp ${formatRupiah(item.subtotal)}
                    </strong>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <label class="me-2 small text-muted">Jml:</label>
                        <input type="number" 
                            class="form-control form-control-sm jumlah-input" 
                            value="${item.jumlah}" 
                            min="0" 
                            max="${item.max_stok}"
                            onchange="updateCart(${item.id}, this.value)"
                            id="input-${item.id}"
                            style="width: 70px;">
                        <span class="ms-2 small text-muted">/${item.max_stok}</span>
                    </div>
                    <a href="?hapus=${item.id}" 
                        class="btn btn-sm bi bi-trash btn-outline-danger"
                        onclick="return confirm('Hapus item ini?')"></a>
                </div>
            </div>
        `;
    });
    
    cartContainer.innerHTML = html;
}

/**
 * Escape HTML untuk keamanan
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Update tampilan total
 * @param {number} total - Total baru
 */
function updateTotalDisplay(total) {
    const totalElement = document.getElementById('totalAmount');
    if (totalElement) {
        totalElement.textContent = 'Rp ' + formatRupiah(total);
        // Update data attribute
        totalElement.setAttribute('data-total', total);
    }
}
/**
 * Cek apakah keranjang kosong
 */
function checkCartEmpty() {
    const cartItems = document.querySelectorAll('.cart-item');
    if (cartItems.length === 0) {
        const cartContainer = document.getElementById('cartItems');
        if (cartContainer) {
            cartContainer.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-cart-x fs-1 d-block mb-3"></i>
                    <p>Keranjang belanja kosong</p>
                </div>
            `;
        }
        
        // Sembunyikan form pembayaran
        const paymentForm = document.getElementById('paymentForm');
        if (paymentForm) {
            paymentForm.style.display = 'none';
        }
        
        // Update total menjadi 0
        updateTotalDisplay(0);
        updateCartCount(0);
    }
}

/**
 * Update counter cart
 * @param {number} count - Jumlah item
 */
function updateCartCount(count) {
    const cartCount = document.getElementById('cartCount');
    if (cartCount) {
        cartCount.textContent = count;
        // Update class badge jika perlu
        if (count > 0) {
            cartCount.classList.add('badge-active');
        } else {
            cartCount.classList.remove('badge-active');
        }
    }
}

/**
 * Update form pembayaran berdasarkan status cart
 * @param {boolean} cartEmpty - Apakah cart kosong
 * @param {number} total - Total belanja
 */
function updatePaymentForm(cartEmpty, total) {
    const paymentForm = document.getElementById('paymentForm');
    const totalSection = document.getElementById('totalSection');
    
    if (cartEmpty) {
        // Sembunyikan form pembayaran
        if (paymentForm) {
            paymentForm.style.display = 'none';
        }
        // Tampilkan pesan keranjang kosong
        const cartItems = document.getElementById('cartItems');
        if (cartItems && !document.querySelector('.cart-item')) {
            cartItems.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-cart-x fs-1 d-block mb-3"></i>
                    <p>Keranjang belanja kosong</p>
                </div>
            `;
        }
        // Reload setelah beberapa saat untuk membersihkan session
        setTimeout(() => location.reload(), 1000);
    } else {
        // Tampilkan form pembayaran
        if (paymentForm) {
            paymentForm.style.display = 'block';
        }
        // Update min attribute pada input bayar
        const bayarInput = document.getElementById('jumlahBayar');
        if (bayarInput) {
            bayarInput.min = total;
            // Jika nilai bayar lebih besar dari total baru, sesuaikan
            if (parseInt(bayarInput.value) > total) {
                bayarInput.value = total;
            }
        }
    }
}


/**
 * Format angka ke format rupiah
 * @param {number} angka - Angka yang akan diformat
 * @returns {string} Angka dalam format rupiah
 */
function formatRupiah(angka) {
    if (!angka && angka !== 0) return '0';
    return angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

/**
 * Hitung kembalian
 */
function hitungKembalian() {
    const totalElement = document.getElementById('totalAmount');
    if (!totalElement) return;
    
    // Ambil angka dari format Rp 1.000.000
    const totalText = totalElement.textContent;
    const total = parseInt(totalText.replace(/[^0-9]/g, '')) || 0;
    
    const bayarInput = document.getElementById('jumlahBayar');
    if (!bayarInput) return;
    
    const bayar = parseInt(bayarInput.value) || 0;
    const kembalian = bayar - total;
    
    const info = document.getElementById('kembalianInfo');
    if (!info) return;
    
    if (bayar > 0) {
        if (kembalian >= 0) {
            info.innerHTML = '<span class="text-success fw-bold">Kembalian: Rp ' + formatRupiah(kembalian) + '</span>';
        } else {
            info.innerHTML = '<span class="text-danger fw-bold">Kurang: Rp ' + formatRupiah(Math.abs(kembalian)) + '</span>';
        }
    } else {
        info.innerHTML = '';
    }
}

/**
 * Hapus item dari cart (alternatif)
 * @param {number} produkId - ID produk
 */
function hapusItem(produkId) {
    if (confirm('Hapus item ini?')) {
        updateCart(produkId, 0);
    }
}
        
        /**
         * Print struk
         */
        function printStruk() {
            const strukContent = document.getElementById('strukContent');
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
                        .mb-1 { margin-bottom: 3px; }
                        .mb-2 { margin-bottom: 6px; }
                        .mb-3 { margin-bottom: 10px; }
                        .mt-2 { margin-top: 6px; }
                        .fw-bold { font-weight: bold; }
                    </style>
                </head>
                <body>
                    ${content.outerHTML}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            
            // Print setelah semua load
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }
        
        /**
         * Validasi form pembayaran
         */
        document.addEventListener('DOMContentLoaded', function() {
            const paymentForm = document.getElementById('paymentForm');
            if (paymentForm) {
                paymentForm.addEventListener('submit', function(e) {
                    const totalElement = document.getElementById('totalAmount');
                    const bayarInput = document.getElementById('jumlahBayar');
                    
                    if (!totalElement || !bayarInput) return;
                    
                    const total = parseInt(totalElement.textContent.replace(/[^0-9]/g, '')) || 0;
                    const bayar = parseInt(bayarInput.value) || 0;
                    
                    if (bayar < total) {
                        e.preventDefault();
                        alert('Jumlah bayar kurang dari total belanja!');
                        bayarInput.focus();
                    }
                });
            }
        });
    </script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const startBtn = document.getElementById('startScanner');
    const stopBtn = document.getElementById('stopScanner');
    const videoContainer = document.getElementById('barcode-video-container');
    const barcodeInput = document.getElementById('barcode');
    const scanForm = document.getElementById('scanForm');
    
    let scannerActive = false;
    let lastCode = '';
    let scanTimeout = null;

    // Fungsi untuk memulai scanner
    function startScanner() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert("Browser Anda tidak mendukung akses kamera. Gunakan Chrome, Firefox, atau Edge terbaru.");
            return;
        }

        // Bersihkan container
        videoContainer.innerHTML = '';
        
        // Tambahkan elemen untuk informasi debug
        const debugInfo = document.createElement('div');
        debugInfo.id = 'debugInfo';
        debugInfo.style.cssText = 'position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.7); color: white; padding: 5px; border-radius: 3px; font-size: 12px; z-index: 1000;';
        videoContainer.appendChild(debugInfo);

        // Tambahkan scan line animasi
            const scanLine = document.createElement('div');
            scanLine.className = 'scan-line';
            videoContainer.appendChild(scanLine);

            // Tambahkan status indicator
            const statusDiv = document.createElement('div');
            statusDiv.className = 'scanner-status';
            statusDiv.textContent = 'Arahkan kamera ke barcode';
            videoContainer.appendChild(statusDiv);

        // Konfigurasi Quagga yang lebih optimal
        Quagga.init({
            inputStream: {
                name: "Live",
                type: "LiveStream",
                target: videoContainer,
                constraints: {
                    width: { min: 640, ideal: 800, max: 1920 },
                    height: { min: 480, ideal: 600, max: 1080 },
                    facingMode: "environment", //优先使用后置摄像头
                    aspectRatio: { min: 1, max: 2 }
                },
                area: { // Fokus ke area tengah untuk scanning lebih cepat
                    top: "20%",
                    right: "20%",
                    left: "20%",
                    bottom: "20%"
                },
                singleChannel: false // Better detection
            },
            decoder: {
                readers: [
                    "ean_reader",
                    "ean_8_reader",
                    "code_128_reader",
                    "code_39_reader",
                    "code_39_vin_reader",
                    "codabar_reader",
                    "upc_reader",
                    "upc_e_reader",
                    "i2of5_reader",
                    "2of5_reader",
                    "code_93_reader"
                ],
                debug: {
                    drawBoundingBox: true,
                    showFrequency: true,
                    drawScanline: true,
                    showPattern: true
                },
                multiple: false
            },
            locate: true,
            numOfWorkers: navigator.hardwareConcurrency || 4,
            frequency: 5, // Scan frequency in Hz
            maxScans: 500, // Increased for better detection
            patchSize: "medium" // medium or large for better detection
        }, function(err) {
            if (err) {
                console.error("Quagga init error:", err);
                debugInfo.innerHTML = "Error: " + err.message;
                alert("Gagal menginisialisasi kamera: " + err.message);
                return;
            }
            
            Quagga.start();
            scannerActive = true;
            
            // Update tombol
            startBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
            
            debugInfo.innerHTML = "Scanner aktif - Arahkan ke barcode";
            console.log("Scanner started with config:", Quagga.Config);
        });

        // Event ketika barcode terdeteksi
        Quagga.onDetected(function(result) {
            if (result && result.codeResult && result.codeResult.code) {
                const code = result.codeResult.code;
                
                // Hindari duplicate scan dalam waktu dekat
                if (code === lastCode) {
                    return;
                }
                
                lastCode = code;
                console.log("Barcode terdeteksi:", code, "Format:", result.codeResult.format);
                
                // Update debug info
                const debugInfo = document.getElementById('debugInfo');
                if (debugInfo) {
                    debugInfo.innerHTML = `Terdeteksi: ${code} (${result.codeResult.format})`;
                }
                
                // Isi input dengan barcode
                barcodeInput.value = code;
                
                // Beri feedback visual
                videoContainer.style.border = '3px solid #28a745';
                videoContainer.style.boxShadow = '0 0 20px rgba(40, 167, 69, 0.5)';
                
                // Getar jika support (untuk HP)
                if (navigator.vibrate) {
                    navigator.vibrate(200);
                }
                
                // Mainkan suara beep (jika ada)
                playBeep();
                
                // Auto submit setelah delay (beri waktu user melihat hasil)
                clearTimeout(scanTimeout);
                scanTimeout = setTimeout(() => {
                    // Reset visual
                    videoContainer.style.border = '2px solid #ddd';
                    videoContainer.style.boxShadow = 'none';
                    
                    // Submit form
                    scanForm.submit();
                }, 500);
            }
        });

        // Event untuk tracking proses scanning
        Quagga.onProcessed(function(result) {
            const debugInfo = document.getElementById('debugInfo');
            if (!debugInfo) return;
            
            if (result) {
                if (result.codeResult) {
                    // Kode terdeteksi
                    debugInfo.innerHTML = `Mendeteksi: ${result.codeResult.code} (${result.codeResult.format})`;
                } else if (result.boxes && result.boxes.length > 0) {
                    // Ada box yang terdeteksi tapi belum jadi barcode
                    debugInfo.innerHTML = `Mencari: ${result.boxes.length} box terdeteksi`;
                } else {
                    debugInfo.innerHTML = "Mencari barcode...";
                }
            }
        });

        // Error handling
        Quagga.onError(function(err) {
            console.error("Quagga error:", err);
            const debugInfo = document.getElementById('debugInfo');
            if (debugInfo) {
                debugInfo.innerHTML = "Error: " + err.message;
            }
        });
    }

    // Fungsi untuk membuat suara beep
    function playBeep() {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            gainNode.gain.value = 0.5;
            
            oscillator.start();
            oscillator.stop(audioContext.currentTime + 0.1);
        } catch (e) {
            console.log("Beep tidak bisa dimainkan:", e);
        }
    }

    // Fungsi untuk menghentikan scanner
    function stopScanner() {
        if (scannerActive) {
            try {
                Quagga.stop();
            } catch (e) {
                console.log("Error stopping Quagga:", e);
            }
            
            scannerActive = false;
            
            // Update tombol
            startBtn.classList.remove('d-none');
            stopBtn.classList.add('d-none');
            
            // Bersihkan container video
            videoContainer.innerHTML = '';
            
            // Reset last code
            lastCode = '';
            
            console.log("Scanner stopped");
        }
    }

    // Test kamera sebelum memulai
    async function testCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: "environment" } 
            });
            
            // Jika berhasil, stop semua track
            stream.getTracks().forEach(track => track.stop());
            
            return true;
        } catch (err) {
            console.error("Camera test failed:", err);
            alert("Tidak dapat mengakses kamera. Pastikan izin kamera diberikan.");
            return false;
        }
    }

    // Event listeners untuk tombol
    startBtn.addEventListener('click', async function(e) {
        e.preventDefault();
        
        // Test kamera dulu
        const cameraOk = await testCamera();
        if (cameraOk) {
            startScanner();
        }
    });

    stopBtn.addEventListener('click', function(e) {
        e.preventDefault();
        stopScanner();
    });

    // Option: Auto-start dengan delay (uncomment jika ingin auto-start)
    // setTimeout(async () => {
    //     if (await testCamera()) {
    //         startScanner();
    //     }
    // }, 1000);

    // Cleanup saat page unload
    window.addEventListener('beforeunload', function() {
        if (scannerActive) {
            Quagga.stop();
        }
    });
});
</script>  
</body>
</html>