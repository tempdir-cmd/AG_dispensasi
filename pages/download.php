<?php
/**
 * Download handler - controlled file access
 */

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if (!$id || !in_array($type, ['permohonan', 'balasan'])) {
    http_response_code(400);
    echo 'Parameter tidak valid.';
    exit;
}

$db = getDB();
$dispensasi = $db->prepare("SELECT * FROM dispensasi_surat WHERE id = ?");
$dispensasi->execute([$id]);
$row = $dispensasi->fetch();

if (!$row) {
    http_response_code(404);
    echo 'Data tidak ditemukan.';
    exit;
}

// Access control
$user = currentUser();
if ($user['role'] === ROLE_SATKER && $row['created_by'] != $user['id']) {
    http_response_code(403);
    echo 'Akses ditolak.';
    exit;
}

$filename = $type === 'permohonan' ? $row['file_permohonan'] : $row['file_balasan'];
if (!$filename) {
    http_response_code(404);
    echo 'File tidak ditemukan.';
    exit;
}

$filepath = UPLOAD_PATH . '/' . $type . '/' . $filename;
if (!file_exists($filepath)) {
    http_response_code(404);
    echo 'File tidak ditemukan di server.';
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filepath);
finfo_close($finfo);

header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: no-cache');

readfile($filepath);
exit;
