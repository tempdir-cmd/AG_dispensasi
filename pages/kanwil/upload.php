<?php
/**
 * Kanwil - Upload Surat Balasan
 */
require_once __DIR__ . '/../../includes/layout.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM dispensasi_surat WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    setFlash('error', 'Data tidak ditemukan.');
    header('Location: index.php?page=kanwil-monitor');
    exit;
}

if (!in_array($data['status'], [STATUS_DIUSULKAN, STATUS_DIPROSES])) {
    setFlash('error', 'Usulan ini tidak dapat di-upload balasan.');
    header('Location: index.php?page=kanwil-monitor');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate file
    if (!isset($_FILES['file_balasan']) || $_FILES['file_balasan']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'File balasan wajib diunggah.';
    } else {
        $validation = validateUploadedFile($_FILES['file_balasan'], ALLOWED_BALASAN_TYPES);
        if ($validation !== true) {
            $errors[] = $validation;
        }
    }

    if (empty($errors)) {
        $filename = generateFilename($_FILES['file_balasan']['name']);
        move_uploaded_file(
            $_FILES['file_balasan']['tmp_name'],
            UPLOAD_PATH . '/balasan/' . $filename
        );

        $stmtUpdate = $db->prepare("UPDATE dispensasi_surat SET file_balasan = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmtUpdate->execute([$filename, STATUS_SELESAI, $id]);

        logStatusChange($id, $data['status'], STATUS_SELESAI, 'Surat balasan di-upload');

        setFlash('success', 'Surat balasan berhasil di-upload. Status diubah ke Selesai.');
        header('Location: index.php?page=kanwil-detail&id=' . $id);
        exit;
    }
}

renderLayoutStart('Upload Balasan', 'kanwil-monitor');
?>

<div class="page-header">
    <div class="d-flex align-center gap-2">
        <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-sm btn-outline">← Kembali</a>
        <div>
            <h1 class="page-title">📤 Upload Surat Balasan</h1>
            <p class="page-subtitle">Upload surat balasan untuk Satker <?= e($data['kode_satker']) ?> — Surat <?= e($data['nomor_surat_satker']) ?></p>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <span class="alert-icon">✗</span>
        <div>
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Upload File Balasan</h2>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <span class="alert-icon">ℹ</span>
                <span>Setelah upload berhasil, status permohonan akan otomatis berubah menjadi <strong>Selesai</strong>.</span>
            </div>

            <div class="form-group">
                <label class="form-label">File Surat Balasan <span class="required">*</span></label>
                <div class="file-upload" id="dropzone">
                    <input type="file" name="file_balasan" id="file_balasan" accept=".pdf" required>
                    <div class="file-upload-icon">📄</div>
                    <div class="file-upload-text" id="fileLabel">Klik atau seret file PDF ke sini</div>
                    <div class="file-upload-hint">Format: PDF (maks. 10 MB)</div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-success">
                📤 Upload & Selesaikan
            </button>
        </div>
    </div>
</form>

<script>
document.getElementById('file_balasan').addEventListener('change', function() {
    const label = document.getElementById('fileLabel');
    if (this.files.length > 0) {
        label.textContent = this.files[0].name;
        label.style.color = 'var(--accent-primary)';
    }
});
</script>

<?php renderLayoutEnd(); ?>
