<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$page_title = "Profil Admin";
include '../includes/header.php';

// Ambil data user yang sedang login
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['error'] = "Pengguna tidak ditemukan.";
    header("Location: dashboard.php");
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
        // Update data
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$full_name, $phone, $address, $hashed_password, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$full_name, $phone, $address, $user_id]);
        }

        $_SESSION['success'] = "Profil berhasil diperbarui.";
        header("Location: profile.php");
        exit;
    } else {
        $error_message = implode("<br>", $errors);
        $_SESSION['error'] = $error_message;
    }
}
?>

<div class="container">
    <h1>Profil Admin</h1>

    <div class="profile-form">
        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                <small>Tidak dapat mengubah username</small>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                <small>Tidak dapat mengubah email</small>
            </div>

            <div class="form-group">
                <label for="full_name">Nama Lengkap *</label>
                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="phone">Telepon</label>
                <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
            </div>

            <div class="form-group">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="current_password">Password Saat Ini (hisi jika ingin mengubah password)</label>
                <input type="password" id="current_password" name="current_password">
            </div>

            <div class="form-group">
                <label for="new_password">Password Baru (minimal 6 karakter)</label>
                <input type="password" id="new_password" name="new_password">
            </div>

            <div class="form-group">
                <label for="confirm_password">Konfirmasi Password Baru</label>
                <input type="password" id="confirm_password" name="confirm_password">
            </div>

            <button type="submit" class="btn btn-primary">Perbarui Profil</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>