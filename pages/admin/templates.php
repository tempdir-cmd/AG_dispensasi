<?php
/**
 * Admin - Kelola Template Surat
 */
require_once __DIR__ . '/../../includes/layout.php';

$db = getDB();
$errors = [];

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $tid = (int)$_GET['id'];
    $tpl = $db->prepare("SELECT * FROM templates_surat WHERE id = ?");
    $tpl->execute([$tid]);
    $tplData = $tpl->fetch();
    if ($tplData) {
        // Delete file
        $filePath = TEMPLATE_PATH . '/' . $tplData['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $db->prepare("DELETE FROM templates_surat WHERE id = ?")->execute([$tid]);
        setFlash('success', 'Template berhasil dihapus.');
    }
    header('Location: index.php?page=admin-templates');
    exit;
}

// Handle toggle active
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $tid = (int)$_GET['id'];
    $db->prepare("UPDATE templates_surat SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = ?")->execute([$tid]);
    setFlash('success', 'Status template berhasil diubah.');
    header('Location: index.php?page=admin-templates');
    exit;
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_template'] ?? '');

    if (empty($nama)) $errors[] = 'Nama template wajib diisi.';

    if (!isset($_FILES['file_template']) || $_FILES['file_template']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'File template wajib diunggah.';
    } else {
        $allowedTypes = ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/msword'];
        $validation = validateUploadedFile($_FILES['file_template'], $allowedTypes);
        if ($validation !== true) {
            $errors[] = $validation;
        }
    }

    if (empty($errors)) {
        $filename = generateFilename($_FILES['file_template']['name']);
        move_uploaded_file(
            $_FILES['file_template']['tmp_name'],
            TEMPLATE_PATH . '/' . $filename
        );

        $db->prepare("INSERT INTO templates_surat (nama_template, file_path, is_active) VALUES (?, ?, 1)")
           ->execute([$nama, $filename]);

        setFlash('success', 'Template berhasil ditambahkan.');
        header('Location: index.php?page=admin-templates');
        exit;
    }
}

$templates = $db->query("SELECT * FROM templates_surat ORDER BY created_at DESC")->fetchAll();

renderLayoutStart('Kelola Template', 'admin-templates');
?>

<div class="page-header">
    <h1 class="page-title">📄 Kelola Template Surat</h1>
    <p class="page-subtitle">Upload dan kelola template surat balasan dalam format Word (.docx).</p>
</div>

<?php renderFlash(); ?>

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

<!-- Upload Form -->
<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">+ Upload Template Baru</h2>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama Template <span class="required">*</span></label>
                    <input type="text" class="form-control" name="nama_template"
                           placeholder="Contoh: Template Surat Balasan Dispensasi"
                           value="<?= e($nama ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">File Template <span class="required">*</span></label>
                    <div class="file-upload" style="padding: 15px;">
                        <input type="file" name="file_template" accept=".doc,.docx" required>
                        <div class="file-upload-text">📄 Pilih file Word (.doc / .docx)</div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">📤 Upload Template</button>
        </form>
    </div>
</div>

<div class="alert alert-info">
    <span class="alert-icon">ℹ</span>
    <div>
        <strong>Info Placeholder:</strong> Gunakan placeholder berikut di template Word:
        <code>{{kode_satker}}</code>, <code>{{nomor_surat_satker}}</code>, <code>{{tanggal_surat_satker}}</code>,
        <code>{{nomor_surat_balasan}}</code>, <code>{{tanggal_surat_balasan}}</code>,
        <code>{{spm.jenis_spm}}</code>, <code>{{spm.nomor_spm}}</code>, <code>{{spm.tanggal_spm}}</code>,
        <code>{{spm.nilai}}</code>, <code>{{spm.alasan}}</code>
    </div>
</div>

<!-- Template List -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Template (<?= count($templates) ?>)</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if (empty($templates)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📄</div>
                <div class="empty-state-title">Belum Ada Template</div>
                <div class="empty-state-text">Upload template Word di atas untuk memulai.</div>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Template</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Tanggal Upload</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($templates as $i => $tpl): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><strong><?= e($tpl['nama_template']) ?></strong></td>
                            <td><?= e($tpl['file_path']) ?></td>
                            <td>
                                <?php if ($tpl['is_active']): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($tpl['created_at']))) ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?page=admin-templates&action=toggle&id=<?= $tpl['id'] ?>"
                                       class="btn btn-sm <?= $tpl['is_active'] ? 'btn-warning' : 'btn-success' ?>">
                                        <?= $tpl['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </a>
                                    <a href="index.php?page=admin-templates&action=delete&id=<?= $tpl['id'] ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus template ini?');">🗑</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php renderLayoutEnd(); ?>
