<?php
/**
 * Layout helper - renders header with sidebar and wraps content
 */

function renderLayoutStart($pageTitle, $activeNav = '') {
    $user = currentUser();
    $role = $user['role'];
    $initials = strtoupper(substr($user['nama_lengkap'], 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= APP_NAME ?></title>
    <meta name="description" content="<?= e($pageTitle) ?> - Aplikasi Dispensasi SPM">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <button class="mobile-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">☰</button>

    <div class="app-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <div class="sidebar-logo-icon">📋</div>
                    <div>
                        <div class="sidebar-logo-text"><?= APP_NAME ?></div>
                        <div class="sidebar-logo-sub">Kanwil DJPb</div>
                    </div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-title">Menu Utama</div>
                <a href="index.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                    <span class="nav-link-icon">🏠</span>
                    Dashboard
                </a>

                <?php if ($role === ROLE_SATKER): ?>
                    <div class="nav-section-title">Satker</div>
                    <a href="index.php?page=satker-form" class="nav-link <?= $activeNav === 'satker-form' ? 'active' : '' ?>">
                        <span class="nav-link-icon">📝</span>
                        Buat Permohonan
                    </a>
                    <a href="index.php?page=satker-list" class="nav-link <?= $activeNav === 'satker-list' ? 'active' : '' ?>">
                        <span class="nav-link-icon">📂</span>
                        Daftar Permohonan
                    </a>
                <?php endif; ?>

                <?php if ($role === ROLE_KANWIL): ?>
                    <div class="nav-section-title">Kanwil</div>
                    <a href="index.php?page=kanwil-monitor" class="nav-link <?= $activeNav === 'kanwil-monitor' ? 'active' : '' ?>">
                        <span class="nav-link-icon">📊</span>
                        Monitoring Usulan
                    </a>
                <?php endif; ?>

                <?php if ($role === ROLE_ADMIN): ?>
                    <div class="nav-section-title">Admin</div>
                    <a href="index.php?page=admin-users" class="nav-link <?= $activeNav === 'admin-users' ? 'active' : '' ?>">
                        <span class="nav-link-icon">👥</span>
                        Kelola User
                    </a>
                    <a href="index.php?page=admin-templates" class="nav-link <?= $activeNav === 'admin-templates' ? 'active' : '' ?>">
                        <span class="nav-link-icon">📄</span>
                        Kelola Template
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="user-card">
                    <div class="user-avatar"><?= $initials ?></div>
                    <div class="user-info">
                        <div class="user-name"><?= e($user['nama_lengkap']) ?></div>
                        <div class="user-role"><?= e($role) ?><?= $user['kode_satker'] ? ' · ' . e($user['kode_satker']) : '' ?></div>
                    </div>
                </div>
                <a href="index.php?page=logout" class="nav-link" style="margin-top: 8px; color: var(--danger);">
                    <span class="nav-link-icon">🚪</span>
                    Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
<?php
}

function renderLayoutEnd() {
?>
        </main>
    </div>
</body>
</html>
<?php
}
