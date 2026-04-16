<?php
/**
 * Utility functions
 */

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function formatRupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 2, ',', '.');
}

function formatTanggal($date) {
    if (!$date) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $bulan[(int)$d->format('m')] . ' ' . $d->format('Y');
}

function statusBadge($status) {
    $classes = [
        STATUS_DIUSULKAN => 'badge-info',
        STATUS_DIPROSES  => 'badge-warning',
        STATUS_SELESAI   => 'badge-success',
        STATUS_DITOLAK   => 'badge-danger',
    ];
    $class = $classes[$status] ?? 'badge-info';
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

function generateFilename($originalName) {
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    return uniqid('file_', true) . '.' . strtolower($ext);
}

function validateUploadedFile($file, $allowedTypes, $maxSize = null) {
    if ($maxSize === null) $maxSize = MAX_UPLOAD_SIZE;

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload gagal. Error code: ' . $file['error'];
    }
    if ($file['size'] > $maxSize) {
        return 'Ukuran file melebihi batas (' . ($maxSize / 1024 / 1024) . ' MB).';
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return 'Tipe file tidak diizinkan (' . $mimeType . ').';
    }

    return true;
}

function logStatusChange($dispensasiId, $statusLama, $statusBaru, $catatan = null, $changedBy = null) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO status_log (dispensasi_surat_id, status_lama, status_baru, catatan, changed_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$dispensasiId, $statusLama, $statusBaru, $catatan, $changedBy ?? ($_SESSION['user_id'] ?? null)]);
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash() {
    $flash = getFlash();
    if ($flash) {
        $icon = $flash['type'] === 'success' ? '✓' : ($flash['type'] === 'error' ? '✗' : 'ℹ');
        echo '<div class="alert alert-' . e($flash['type']) . '">';
        echo '<span class="alert-icon">' . $icon . '</span>';
        echo '<span>' . e($flash['message']) . '</span>';
        echo '</div>';
    }
}
