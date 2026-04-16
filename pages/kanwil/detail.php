<?php
/**
 * Kanwil - Detail Usulan
 */
require_once __DIR__ . '/../../includes/layout.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT ds.*, u.nama_lengkap FROM dispensasi_surat ds LEFT JOIN users u ON ds.created_by = u.id WHERE ds.id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    setFlash('error', 'Data tidak ditemukan.');
    header('Location: index.php?page=kanwil-monitor');
    exit;
}

$stmtDetail = $db->prepare("SELECT * FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ?");
$stmtDetail->execute([$id]);
$details = $stmtDetail->fetchAll();

$stmtLog = $db->prepare("SELECT sl.*, u.nama_lengkap FROM status_log sl LEFT JOIN users u ON sl.changed_by = u.id WHERE sl.dispensasi_surat_id = ? ORDER BY sl.created_at DESC");
$stmtLog->execute([$id]);
$logs = $stmtLog->fetchAll();

renderLayoutStart('Detail Usulan', 'kanwil-monitor');
?>

<div class="page-header">
    <div class="d-flex align-center gap-2" style="flex-wrap: wrap;">
        <a href="index.php?page=kanwil-monitor" class="btn btn-sm btn-outline">← Kembali</a>
        <div>
            <h1 class="page-title">Detail Usulan #<?= $data['id'] ?></h1>
            <p class="page-subtitle">Dari Satker <?= e($data['kode_satker']) ?> — <?= e($data['nama_lengkap']) ?></p>
        </div>
    </div>
</div>

<?php renderFlash(); ?>

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Informasi Surat</h2>
        <div class="d-flex gap-2 align-center">
            <?= statusBadge($data['status']) ?>
            <?php if (in_array($data['status'], [STATUS_DIUSULKAN, STATUS_DIPROSES])): ?>
                <a href="index.php?page=kanwil-export&id=<?= $data['id'] ?>" class="btn btn-sm btn-primary">📝 Export Word</a>
                <a href="index.php?page=kanwil-upload&id=<?= $data['id'] ?>" class="btn btn-sm btn-success">📤 Upload Balasan</a>
                <a href="index.php?page=kanwil-reject&id=<?= $data['id'] ?>" class="btn btn-sm btn-danger">✕ Tolak</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Kode Satker</div>
                <div class="detail-value"><?= e($data['kode_satker']) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Nomor Surat Satker</div>
                <div class="detail-value"><?= e($data['nomor_surat_satker']) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Tanggal Surat</div>
                <div class="detail-value"><?= formatTanggal($data['tanggal_surat_satker']) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Diajukan Oleh</div>
                <div class="detail-value"><?= e($data['nama_lengkap']) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Tanggal Diajukan</div>
                <div class="detail-value"><?= formatTanggal($data['created_at']) ?></div>
            </div>
            <?php if ($data['file_permohonan']): ?>
            <div class="detail-item">
                <div class="detail-label">File Permohonan</div>
                <div class="detail-value">
                    <a href="index.php?page=download&type=permohonan&id=<?= $data['id'] ?>" class="btn btn-sm btn-outline">📥 Download</a>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($data['nomor_surat_balasan']): ?>
            <div class="detail-item">
                <div class="detail-label">Nomor Surat Balasan</div>
                <div class="detail-value"><?= e($data['nomor_surat_balasan']) ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Tanggal Surat Balasan</div>
                <div class="detail-value"><?= formatTanggal($data['tanggal_surat_balasan']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($data['file_balasan']): ?>
            <div class="detail-item">
                <div class="detail-label">File Balasan</div>
                <div class="detail-value">
                    <a href="index.php?page=download&type=balasan&id=<?= $data['id'] ?>" class="btn btn-sm btn-success">📄 Download Balasan</a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($data['status'] === STATUS_DITOLAK && $data['catatan_penolakan']): ?>
        <div class="alert alert-error mt-2">
            <span class="alert-icon">⚠</span>
            <div>
                <strong>Catatan Penolakan:</strong><br>
                <?= e($data['catatan_penolakan']) ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Detail SPM (<?= count($details) ?> item)</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Jenis SPM</th>
                        <th>Nomor SPM</th>
                        <th>Tanggal SPM</th>
                        <th>Nilai</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $totalNilai = 0; ?>
                    <?php foreach ($details as $i => $det): ?>
                    <?php $totalNilai += $det['nilai']; ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><span class="badge badge-info"><?= e($det['jenis_spm']) ?></span></td>
                        <td><?= e($det['nomor_spm']) ?></td>
                        <td class="text-nowrap"><?= formatTanggal($det['tanggal_spm']) ?></td>
                        <td class="text-right text-nowrap"><?= formatRupiah($det['nilai']) ?></td>
                        <td><?= e($det['alasan']) ?: '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight: 700; background: var(--bg-glass);">
                        <td colspan="4" class="text-right">Total</td>
                        <td class="text-right text-nowrap"><?= formatRupiah($totalNilai) ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (!empty($logs)): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Status</h2>
    </div>
    <div class="card-body">
        <div class="timeline">
            <?php foreach ($logs as $log): ?>
            <div class="timeline-item">
                <div class="timeline-date"><?= e(date('d/m/Y H:i', strtotime($log['created_at']))) ?></div>
                <div class="timeline-content">
                    <?php if ($log['status_lama']): ?>
                        <?= statusBadge($log['status_lama']) ?> → <?= statusBadge($log['status_baru']) ?>
                    <?php else: ?>
                        <?= statusBadge($log['status_baru']) ?>
                    <?php endif; ?>
                    <?php if ($log['catatan']): ?>
                        <br><small style="color: var(--text-muted);"><?= e($log['catatan']) ?></small>
                    <?php endif; ?>
                    <br><small style="color: var(--text-muted);">oleh <?= e($log['nama_lengkap'] ?? 'System') ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php renderLayoutEnd(); ?>
