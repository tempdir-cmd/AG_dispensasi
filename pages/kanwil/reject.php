<?php
/**
 * Kanwil - Tolak Usulan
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

if (in_array($data['status'], [STATUS_SELESAI, STATUS_DITOLAK])) {
    setFlash('error', 'Usulan ini sudah ' . strtolower($data['status']) . '.');
    header('Location: index.php?page=kanwil-monitor');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan = trim($_POST['catatan_penolakan'] ?? '');

    if (empty($catatan)) {
        $errors[] = 'Catatan penolakan wajib diisi.';
    }

    if (empty($errors)) {
        $stmtUpdate = $db->prepare("UPDATE dispensasi_surat SET status = ?, catatan_penolakan = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmtUpdate->execute([STATUS_DITOLAK, $catatan, $id]);

        logStatusChange($id, $data['status'], STATUS_DITOLAK, $catatan);

        setFlash('success', 'Usulan telah ditolak.');
        header('Location: index.php?page=kanwil-detail&id=' . $id);
        exit;
    }
}

renderLayoutStart('Tolak Usulan', 'kanwil-monitor');
?>

<div class="page-header">
    <div class="d-flex align-center gap-2">
        <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-sm btn-outline">← Kembali</a>
        <div>
            <h1 class="page-title">✕ Tolak Usulan</h1>
            <p class="page-subtitle">Tolak permohonan dari Satker <?= e($data['kode_satker']) ?></p>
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

<form method="POST">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Penolakan Usulan #<?= $data['id'] ?></h2>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <span class="alert-icon">⚠</span>
                <span>Perhatian: Tindakan ini akan menolak permohonan dan tidak dapat dibatalkan. Satker akan melihat catatan penolakan ini.</span>
            </div>

            <div class="detail-grid mb-3">
                <div class="detail-item">
                    <div class="detail-label">Nomor Surat</div>
                    <div class="detail-value"><?= e($data['nomor_surat_satker']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Kode Satker</div>
                    <div class="detail-value"><?= e($data['kode_satker']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">Status Saat Ini</div>
                    <div class="detail-value"><?= statusBadge($data['status']) ?></div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="catatan_penolakan">Catatan Penolakan <span class="required">*</span></label>
                <textarea class="form-control" id="catatan_penolakan" name="catatan_penolakan" rows="4"
                          placeholder="Tuliskan alasan penolakan..." required><?= e($catatan ?? '') ?></textarea>
                <div class="form-text">Catatan ini akan ditampilkan kepada Satker.</div>
            </div>
        </div>
        <div class="card-footer">
            <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Yakin ingin menolak usulan ini?');">
                ✕ Tolak Usulan
            </button>
        </div>
    </div>
</form>

<?php renderLayoutEnd(); ?>
