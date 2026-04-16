<?php
/**
 * Kanwil - Monitoring Usulan
 */
require_once __DIR__ . '/../../includes/layout.php';

$db = getDB();

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterSearch = trim($_GET['search'] ?? '');
$sortBy = $_GET['sort'] ?? 'newest';

$sql = "SELECT ds.*, u.nama_lengkap,
    (SELECT COUNT(*) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as jumlah_spm,
    (SELECT COALESCE(SUM(nilai),0) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as total_nilai
    FROM dispensasi_surat ds
    LEFT JOIN users u ON ds.created_by = u.id
    WHERE 1=1";
$params = [];

if ($filterStatus) {
    $sql .= " AND ds.status = ?";
    $params[] = $filterStatus;
}

if ($filterSearch) {
    $sql .= " AND (ds.kode_satker LIKE ? OR ds.nomor_surat_satker LIKE ?)";
    $params[] = "%$filterSearch%";
    $params[] = "%$filterSearch%";
}

switch ($sortBy) {
    case 'oldest':
        $sql .= " ORDER BY ds.created_at ASC";
        break;
    case 'status':
        $sql .= " ORDER BY ds.status ASC, ds.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY ds.created_at DESC";
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

renderLayoutStart('Monitoring Usulan', 'kanwil-monitor');
?>

<div class="page-header">
    <h1 class="page-title">📊 Monitoring Usulan Dispensasi</h1>
    <p class="page-subtitle">Pantau dan proses permohonan dispensasi SPM dari Satker.</p>
</div>

<?php renderFlash(); ?>

<div class="filter-bar">
    <form method="GET" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap; width: 100%;">
        <input type="hidden" name="page" value="kanwil-monitor">
        <input type="text" name="search" class="form-control" placeholder="🔍 Cari kode satker / nomor surat..."
               value="<?= e($filterSearch) ?>" style="min-width: 240px;">
        <select name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="<?= STATUS_DIUSULKAN ?>" <?= $filterStatus === STATUS_DIUSULKAN ? 'selected' : '' ?>>Diusulkan</option>
            <option value="<?= STATUS_DIPROSES ?>" <?= $filterStatus === STATUS_DIPROSES ? 'selected' : '' ?>>Diproses</option>
            <option value="<?= STATUS_SELESAI ?>" <?= $filterStatus === STATUS_SELESAI ? 'selected' : '' ?>>Selesai</option>
            <option value="<?= STATUS_DITOLAK ?>" <?= $filterStatus === STATUS_DITOLAK ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <select name="sort" class="form-control">
            <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Terbaru</option>
            <option value="oldest" <?= $sortBy === 'oldest' ? 'selected' : '' ?>>Terlama</option>
            <option value="status" <?= $sortBy === 'status' ? 'selected' : '' ?>>Status</option>
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <a href="index.php?page=kanwil-monitor" class="btn btn-sm btn-outline">Reset</a>
        <span style="font-size: 0.82rem; color: var(--text-muted); margin-left: auto;"><?= count($data) ?> data</span>
    </form>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($data)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <div class="empty-state-title">Tidak Ada Usulan</div>
                <div class="empty-state-text">Belum ada permohonan yang sesuai filter.</div>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Usulan</th>
                            <th>Kode Satker</th>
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
                            <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($row['created_at']))) ?></td>
                            <td><strong><?= e($row['kode_satker']) ?></strong></td>
                            <td><?= e($row['nomor_surat_satker']) ?></td>
                            <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($row['tanggal_surat_satker']))) ?></td>
                            <td class="text-center"><?= $row['jumlah_spm'] ?></td>
                            <td class="text-right text-nowrap"><?= formatRupiah($row['total_nilai']) ?></td>
                            <td><?= statusBadge($row['status']) ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="index.php?page=kanwil-detail&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline" title="Detail">
                                        👁
                                    </a>
                                    <?php if ($row['file_permohonan']): ?>
                                        <a href="index.php?page=download&type=permohonan&id=<?= $row['id'] ?>" class="btn btn-sm btn-outline" title="Download Permohonan">
                                            📥
                                        </a>
                                    <?php endif; ?>
                                    <?php if (in_array($row['status'], [STATUS_DIUSULKAN, STATUS_DIPROSES])): ?>
                                        <a href="index.php?page=kanwil-export&id=<?= $row['id'] ?>" class="btn btn-sm btn-primary" title="Export Word">
                                            📝
                                        </a>
                                        <a href="index.php?page=kanwil-upload&id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Upload Balasan">
                                            📤
                                        </a>
                                        <a href="index.php?page=kanwil-reject&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" title="Tolak">
                                            ✕
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($row['status'] === STATUS_SELESAI && $row['file_balasan']): ?>
                                        <a href="index.php?page=download&type=balasan&id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Download Balasan">
                                            📄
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
