<?php
/**
 * Login page
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } elseif (login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <meta name="description" content="Login ke Aplikasi Penyampaian Surat Dispensasi SPM">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-logo">📋</div>
            <h1 class="login-title"><?= APP_NAME ?></h1>
            <p class="login-subtitle">Penyampaian Surat Dispensasi SPM</p>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">✗</span>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form" id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username"
                           placeholder="Masukkan username" required autofocus
                           value="<?= e($username ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" id="btnLogin">
                    Masuk
                </button>
            </form>

            <div style="margin-top: 32px; padding-top: 20px; border-top: 1px solid var(--border-color); text-align: center;">
                <p style="font-size: 0.72rem; color: var(--text-muted);">Demo Accounts</p>
                <div style="display: flex; gap: 8px; justify-content: center; margin-top: 8px; flex-wrap: wrap;">
                    <span class="badge badge-info">admin / admin123</span>
                    <span class="badge badge-success">satker / satker123</span>
                    <span class="badge badge-warning">kanwil / kanwil123</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
