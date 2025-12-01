<?php
require_once '../includes/auth.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';

$page_title = "Profil Pengguna";

// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil data user yang sedang login
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = "Pengguna tidak ditemukan.";
    header("Location: " . (isAdmin() ? "dashboard.php" : "../user/dashboard.php"));
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi
    if (empty($full_name)) {
        $errors[] = "Nama lengkap harus diisi.";
    }

    // Jika ada perubahan password
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "Password saat ini harus diisi untuk mengubah password.";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "Password saat ini salah.";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "Password baru minimal 6 karakter.";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak sesuai.";
        }
    }

    if (empty($errors)) {
        try {
            // Update data
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$full_name, $phone, $address, $hashed_password, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$full_name, $phone, $address, $user_id]);
            }

            // Update session
            $_SESSION['full_name'] = $full_name;
            
            $_SESSION['success'] = "Profil berhasil diperbarui.";
            header("Location: profile.php");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $error_message = implode("<br>", $errors);
        $_SESSION['error'] = $error_message;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - FashionStore</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        /* Reset Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #fff;
        }
        
        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            margin: 0 0.5rem;
        }
        
        .nav-link:hover {
            color: white !important;
        }
        
        /* Profile Section */
        .profile-section {
            padding: 80px 0;
            background: #f8f9fa;
            min-height: calc(100vh - 160px);
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .profile-title {
            color: #333;
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 700;
        }
        
        .profile-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            align-items: start;
        }
        
        .profile-form {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .form-control:disabled {
            background-color: #f8f9fa;
            color: #6c757d;
        }
        
        .form-text {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.875rem;
            color: #6c757d;
        }
        
        .form-divider {
            margin: 2rem 0;
            border: none;
            border-top: 1px solid #eee;
        }
        
        .form-section-title {
            color: #333;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #545b62;
            color: white;
            transform: translateY(-2px);
        }
        
        .profile-sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .profile-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .profile-avatar {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .profile-info h3 {
            margin: 0 0 0.5rem 0;
            color: #333;
            font-weight: 700;
        }
        
        .profile-role {
            color: #667eea;
            font-weight: 600;
            margin: 0 0 0.5rem 0;
        }
        
        .profile-email, .profile-phone {
            color: #666;
            margin: 0.25rem 0;
        }
        
        .stats-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .stats-card h4 {
            margin: 0 0 1rem 0;
            color: #333;
            font-weight: 600;
        }
        
        .stats-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .stats-item:last-child {
            border-bottom: none;
        }
        
        .stats-label {
            color: #666;
        }
        
        .stats-value {
            font-weight: 600;
            color: #333;
        }
        
        /* Alert Styles */
        .alert {
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .alert-success {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
        }
        
        .alert-danger {
            background: linear-gradient(45deg, #dc3545, #e83e8c);
            color: white;
        }
        
        /* Footer */
        .footer {
            background: #333;
            color: white;
            padding: 3rem 0 2rem;
        }
        
        .footer h5 {
            margin-bottom: 1rem;
            color: #fff;
        }
        
        .footer a {
            color: #ccc;
            text-decoration: none;
        }
        
        .footer a:hover {
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .profile-content {
                grid-template-columns: 1fr;
            }
            
            .profile-section {
                padding: 40px 0;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-tshirt me-2"></i>FashionStore
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo isAdmin() ? 'dashboard.php' : '../user/dashboard.php'; ?>">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">Profil</a>
                        </li>
                        <?php if (isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="reports.php">Laporan</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../register.php">Daftar</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Section -->
    <section class="profile-section">
        <div class="container">
            <div class="profile-container">
                <h1 class="profile-title">Profil Pengguna</h1>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-content">
                    <div class="profile-form">
                        <form method="POST" class="form">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <small class="form-text">Tidak dapat mengubah username</small>
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <small class="form-text">Tidak dapat mengubah email</small>
                            </div>

                            <div class="form-group">
                                <label for="full_name">Nama Lengkap *</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="phone">Telepon</label>
                                <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label for="address">Alamat</label>
                                <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="role">Role</label>
                                <input type="text" id="role" class="form-control" value="<?php echo $user['role'] == 'admin' ? 'Administrator' : 'Pengguna'; ?>" disabled>
                            </div>

                            <div class="form-group">
                                <label for="created_at">Bergabung Sejak</label>
                                <input type="text" id="created_at" class="form-control" value="<?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?>" disabled>
                            </div>

                            <hr class="form-divider">

                            <h3 class="form-section-title">Ubah Password</h3>
                            <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password</small>

                            <div class="form-group">
                                <label for="current_password">Password Saat Ini</label>
                                <input type="password" id="current_password" name="current_password" class="form-control">
                            </div>

                            <div class="form-group">
                                <label for="new_password">Password Baru</label>
                                <input type="password" id="new_password" name="new_password" class="form-control">
                                <small class="form-text">Minimal 6 karakter</small>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Konfirmasi Password Baru</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>Perbarui Profil
                                </button>
                                <a href="<?php echo isAdmin() ? 'dashboard.php' : '../user/dashboard.php'; ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Kembali ke Dashboard
                                </a>
                            </div>
                        </form>
                    </div>

                    <div class="profile-sidebar">
                        <div class="profile-card">
                            <div class="profile-avatar">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <div class="profile-info">
                                <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                                <p class="profile-role"><?php echo $user['role'] == 'admin' ? 'Administrator' : 'Pengguna'; ?></p>
                                <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                                <?php if (!empty($user['phone'])): ?>
                                    <p class="profile-phone"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($user['phone']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($user['role'] == 'user'): ?>
                        <div class="stats-card">
                            <h4>Statistik Pesanan</h4>
                            <?php
                            // Hitung statistik pesanan
                            $order_stats = $pdo->prepare("
                                SELECT 
                                    COUNT(*) as total_orders,
                                    SUM(total_amount) as total_spent
                                FROM transactions 
                                WHERE user_id = ? AND status = 'completed'
                            ");
                            $order_stats->execute([$user_id]);
                            $stats = $order_stats->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <div class="stats-item">
                                <span class="stats-label">Total Pesanan:</span>
                                <span class="stats-value"><?php echo $stats['total_orders'] ?? 0; ?></span>
                            </div>
                            <div class="stats-item">
                                <span class="stats-label">Total Belanja:</span>
                                <span class="stats-value"><?php echo formatPrice($stats['total_spent'] ?? 0); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>FashionStore</h5>
                    <p>Toko pakaian online terpercaya dengan koleksi terlengkap dan kualitas terbaik.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="../index.php">Home</a></li>
                        <li><a href="../user/catalog.php">Katalog</a></li>
                        <li><a href="../about.php">Tentang Kami</a></li>
                        <li><a href="../contact.php">Kontak</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Kontak</h5>
                    <p>Email: info@fashionstore.com</p>
                    <p>Telepon: (021) 1234-5678</p>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> FashionStore. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Simple animation on load
        document.addEventListener('DOMContentLoaded', function() {
            // Animate profile cards
            const profileCards = document.querySelectorAll('.profile-card, .stats-card, .profile-form');
            profileCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>