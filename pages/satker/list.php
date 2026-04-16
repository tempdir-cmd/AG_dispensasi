<?php
/**
 * Satker - Daftar Permohonan
 */
require_once __DIR__ . '/../../includes/layout.php';

$user = currentUser();
$db = getDB();

// Get filter
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT ds.*,
    (SELECT COUNT(*) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as jumlah_spm,
    (SELECT COALESCE(SUM(nilai),0) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as total_nilai
    FROM dispensasi_surat ds WHERE ds.created_by = ?";
$params = [$user['id']];

if ($filterStatus) {
    $sql .= " AND ds.status = ?";
    $params[] = $filterStatus;
}

$sql .= " ORDER BY ds.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

renderLayoutStart('Daftar Permohonan', 'satker-list');
?>

<div class="page-header d-flex justify-between align-center" style="flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 class="page-title">📂 Daftar Permohonan</h1>
        <p class="page-subtitle">Riwayat permohonan dispensasi SPM yang telah diajukan.</p>
    </div>
    <a href="index.php?page=satker-form" class="btn btn-primary">
        + Buat Permohonan Baru
    </a>
</div>

<?php renderFlash(); ?>

<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="page" value="satker-list">
        <select name="status" class="form-control" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="<?= STATUS_DIUSULKAN ?>" <?= $filterStatus === STATUS_DIUSULKAN ? 'selected' : '' ?>>Diusulkan</option>
            <option value="<?= STATUS_DIPROSES ?>" <?= $filterStatus === STATUS_DIPROSES ? 'selected' : '' ?>>Diproses</option>
            <option value="<?= STATUS_SELESAI ?>" <?= $filterStatus === STATUS_SELESAI ? 'selected' : '' ?>>Selesai</option>
            <option value="<?= STATUS_DITOLAK ?>" <?= $filterStatus === STATUS_DITOLAK ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <span style="font-size: 0.82rem; color: var(--text-muted);"><?= count($data) ?> data ditemukan</span>
    </form>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($data)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <div class="empty-state-title">Belum Ada Permohonan</div>
                <div class="empty-state-text">Klik tombol "Buat Permohonan Baru" untuk memulai.</div>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Usulan</th>
                            <th>Nomor Surat</th>
                            <th>Tanggal Surat</th>
                            <th>Jumlah SPM</th>
                            <th>Total Nilai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $i => $row): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></td>
                            <td><?= e($row['nomor_surat_satker']) ?></td>
                            <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($row['tanggal_surat_satker']))) ?></td>
                            <td class="text-center"><?= $row['jumlah_spm'] ?></td>
                            <td class="text-right text-nowrap"><?= formatRupiah($row['total_nilai']) ?></td>
                            <td><?= statusBadge($row['status']) ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?page=satker-detail&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline" title="Detail">
                                        👁 Detail
                                    </a>
                                    <?php if ($row['file_permohonan']): ?>
                                        <a href="index.php?page=download&type=permohonan&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline" title="Download Permohonan">
                                            📥
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($row['status'] === STATUS_SELESAI && $row['file_balasan']): ?>
                                        <a href="index.php?page=download&type=balasan&id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Download Balasan">
                                            📄 Balasan
                                        </a>
                                    <?php endif; ?>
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
