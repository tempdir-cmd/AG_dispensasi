<?php
/**
 * Main entry point / router
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

startSecureSession();

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? '';

// Public pages
if ($page === 'login') {
    require __DIR__ . '/pages/login.php';
    exit;
}

if ($page === 'logout') {
    logout();
    header('Location: index.php?page=login');
    exit;
}

// Download handler
if ($page === 'download') {
    requireLogin();
    require __DIR__ . '/pages/download.php';
    exit;
}

// Protected pages
requireLogin();
$role = $_SESSION['role'];

switch ($page) {
    case 'dashboard':
        require __DIR__ . '/pages/dashboard.php';
        break;

    // Satker pages
    case 'satker-form':
        requireRole([ROLE_SATKER]);
        require __DIR__ . '/pages/satker/form.php';
        break;
    case 'satker-list':
        requireRole([ROLE_SATKER]);
        require __DIR__ . '/pages/satker/list.php';
        break;
    case 'satker-detail':
        requireRole([ROLE_SATKER]);
        require __DIR__ . '/pages/satker/detail.php';
        break;

    // Kanwil pages
    case 'kanwil-monitor':
        requireRole([ROLE_KANWIL]);
        require __DIR__ . '/pages/kanwil/monitor.php';
        break;
    case 'kanwil-detail':
        requireRole([ROLE_KANWIL]);
        require __DIR__ . '/pages/kanwil/detail.php';
        break;
    case 'kanwil-export':
        requireRole([ROLE_KANWIL]);
        require __DIR__ . '/pages/kanwil/export.php';
        break;
    case 'kanwil-upload':
        requireRole([ROLE_KANWIL]);
        require __DIR__ . '/pages/kanwil/upload.php';
        break;
    case 'kanwil-reject':
        requireRole([ROLE_KANWIL]);
        require __DIR__ . '/pages/kanwil/reject.php';
        break;

    // Admin pages
    case 'admin-users':
        requireRole([ROLE_ADMIN]);
        require __DIR__ . '/pages/admin/users.php';
        break;
    case 'admin-templates':
        requireRole([ROLE_ADMIN]);
        require __DIR__ . '/pages/admin/templates.php';
        break;

    default:
        require __DIR__ . '/pages/dashboard.php';
        break;
}
