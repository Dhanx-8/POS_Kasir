<?php
require_once 'config.php';

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';
$form_data = [
    'username' => '',
    'nama_toko' => '',
    'alamat' => '',
    'telepon' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil dan bersihkan input
    $form_data['username'] = trim($_POST['username'] ?? '');
    $form_data['nama_toko'] = trim($_POST['nama_toko'] ?? '');
    $form_data['alamat'] = trim($_POST['alamat'] ?? '');
    $form_data['telepon'] = trim($_POST['telepon'] ?? '');
    $form_data['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validasi input
    $errors = [];
    
    if (empty($form_data['username'])) {
        $errors[] = "Username harus diisi!";
    } elseif (strlen($form_data['username']) < 3) {
        $errors[] = "Username minimal 3 karakter!";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $form_data['username'])) {
        $errors[] = "Username hanya boleh huruf, angka, dan underscore!";
    }
    
    if (empty($form_data['nama_toko'])) {
        $errors[] = "Nama toko harus diisi!";
    }
    
    if (empty($form_data['alamat'])) {
        $errors[] = "Alamat harus diisi!";
    }
    
    if (empty($form_data['telepon'])) {
        $errors[] = "Telepon harus diisi!";
    } elseif (!preg_match('/^[0-9+\-\s]+$/', $form_data['telepon'])) {
        $errors[] = "Format telepon tidak valid!";
    }
    
    if (empty($form_data['email'])) {
        $errors[] = "Email harus diisi!";
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid!";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi!";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter!";
    }
    
    if ($password != $confirm_password) {
        $errors[] = "Konfirmasi password tidak cocok!";
    }
    
    // Jika tidak ada error, lanjutkan registrasi
    if (empty($errors)) {
        // Cek koneksi database
        if (!$conn) {
            $errors[] = "Koneksi database gagal: " . mysqli_connect_error();
        } else {
            // Cek username sudah ada atau belum
            $check_query = "SELECT id FROM users WHERE username = ?";
            $check_stmt = $conn->prepare($check_query);
            
            if ($check_stmt) {
                $check_stmt->bind_param("s", $form_data['username']);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $errors[] = "Username sudah digunakan!";
                } else {
                    // Cek email sudah ada atau belum
                    $check_email = "SELECT id FROM users WHERE email = ?";
                    $check_email_stmt = $conn->prepare($check_email);
                    
                    if ($check_email_stmt) {
                        $check_email_stmt->bind_param("s", $form_data['email']);
                        $check_email_stmt->execute();
                        $email_result = $check_email_stmt->get_result();
                        
                        if ($email_result->num_rows > 0) {
                            $errors[] = "Email sudah terdaftar!";
                        } else {
                            // Hash password
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Insert user baru
                            $query = "INSERT INTO users (username, password, nama_toko, alamat, telepon, email, role) 
                                      VALUES (?, ?, ?, ?, ?, ?, 'kasir')";
                            $stmt = $conn->prepare($query);
                            
                            if ($stmt) {
                                $stmt->bind_param("ssssss", 
                                    $form_data['username'], 
                                    $hashed_password, 
                                    $form_data['nama_toko'], 
                                    $form_data['alamat'], 
                                    $form_data['telepon'], 
                                    $form_data['email']
                                );
                                
                                if ($stmt->execute()) {
                                    $success = "Registrasi berhasil! Silakan login.";
                                    // Kosongkan form data
                                    $form_data = [
                                        'username' => '',
                                        'nama_toko' => '',
                                        'alamat' => '',
                                        'telepon' => '',
                                        'email' => ''
                                    ];
                                    
                                    // Redirect ke login setelah 2 detik
                                    header("refresh:2;url=login.php");
                                } else {
                                    $errors[] = "Gagal registrasi: " . $stmt->error;
                                }
                                $stmt->close();
                            } else {
                                $errors[] = "Gagal menyiapkan query insert: " . $conn->error;
                            }
                        }
                        $check_email_stmt->close();
                    } else {
                        $errors[] = "Gagal menyiapkan query cek email: " . $conn->error;
                    }
                }
                $check_stmt->close();
            } else {
                $errors[] = "Gagal menyiapkan query cek username: " . $conn->error;
            }
        }
    }
    
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - POS Kasir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            width: 100%;
            max-width: 600px;
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h3 {
            color: #333;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .register-header p {
            color: #666;
            font-size: 14px;
        }
        .register-header .logo {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .register-header .logo i {
            font-size: 35px;
            color: white;
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            border-radius: 10px;
            width: 100%;
            font-weight: bold;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
            color: white;
        }
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #eee;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.1);
        }
        .input-group-text {
            background: transparent;
            border: 2px solid #eee;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .password-requirements i {
            color: #28a745;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <div class="logo">
                <i class="bi bi-shop"></i>
            </div>
            <h3>Daftar Toko Baru</h3>
            <p>Isi data dengan lengkap untuk mendaftar</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="registerForm">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-person-circle me-1"></i> Username
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person"></i>
                            </span>
                            <input type="text" 
                                   name="username" 
                                   class="form-control" 
                                   placeholder="Minimal 3 karakter"
                                   value="<?php echo htmlspecialchars($form_data['username']); ?>"
                                   required 
                                   pattern="[a-zA-Z0-9_]+"
                                   title="Hanya huruf, angka, dan underscore">
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-shop me-1"></i> Nama Toko
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-building"></i>
                            </span>
                            <input type="text" 
                                   name="nama_toko" 
                                   class="form-control" 
                                   placeholder="Nama toko Anda"
                                   value="<?php echo htmlspecialchars($form_data['nama_toko']); ?>"
                                   required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">
                    <i class="bi bi-geo-alt-fill me-1"></i> Alamat
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="bi bi-geo-alt"></i>
                    </span>
                    <textarea name="alamat" 
                              class="form-control" 
                              rows="2"
                              placeholder="Alamat lengkap toko"
                              required><?php echo htmlspecialchars($form_data['alamat']); ?></textarea>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-telephone-fill me-1"></i> Telepon
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-telephone"></i>
                            </span>
                            <input type="tel" 
                                   name="telepon" 
                                   class="form-control" 
                                   placeholder="Contoh: 08123456789"
                                   value="<?php echo htmlspecialchars($form_data['telepon']); ?>"
                                   required>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-envelope-fill me-1"></i> Email
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <input type="email" 
                                   name="email" 
                                   class="form-control" 
                                   placeholder="contoh@email.com"
                                   value="<?php echo htmlspecialchars($form_data['email']); ?>"
                                   required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-lock-fill me-1"></i> Password
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Minimal 6 karakter"
                                   required 
                                   id="password"
                                   minlength="6">
                            <button class="btn btn-outline-secondary" 
                                    type="button" 
                                    onclick="togglePassword('password', 'toggleIcon1')"
                                    style="border: 2px solid #eee; border-left: none;">
                                <i class="bi bi-eye" id="toggleIcon1"></i>
                            </button>
                        </div>
                        <div class="password-requirements">
                            <i class="bi bi-check-circle-fill"></i> Minimal 6 karakter
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-lock-fill me-1"></i> Konfirmasi Password
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" 
                                   name="confirm_password" 
                                   class="form-control" 
                                   placeholder="Ulangi password"
                                   required 
                                   id="confirm_password"
                                   minlength="6">
                            <button class="btn btn-outline-secondary" 
                                    type="button" 
                                    onclick="togglePassword('confirm_password', 'toggleIcon2')"
                                    style="border: 2px solid #eee; border-left: none;">
                                <i class="bi bi-eye" id="toggleIcon2"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn btn-register">
                <i class="bi bi-person-plus me-2"></i> Daftar
            </button>
        </form>
        
        <div class="login-link">
            <p class="mb-0">Sudah punya akun? <a href="login.php"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }
        
        // Validasi form sebelum submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
            }
        });

        // Validasi realtime password match
        document.getElementById('confirm_password').addEventListener('keyup', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            
            if (password !== confirm) {
                this.setCustomValidity('Password tidak cocok!');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>