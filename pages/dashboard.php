<?php
/**
 * Dashboard - role-based landing page
 */
require_once __DIR__ . '/../includes/layout.php';

$user = currentUser();
$db = getDB();

// Get statistics based on role
if ($user['role'] === ROLE_SATKER) {
    $stmtAll = $db->prepare("SELECT COUNT(*) as cnt FROM dispensasi_surat WHERE created_by = ?");
    $stmtAll->execute([$user['id']]);
    $totalAll = $stmtAll->fetch()['cnt'];

    $stmtByStatus = $db->prepare("SELECT status, COUNT(*) as cnt FROM dispensasi_surat WHERE created_by = ? GROUP BY status");
    $stmtByStatus->execute([$user['id']]);
} elseif ($user['role'] === ROLE_KANWIL) {
    $stmtAll = $db->query("SELECT COUNT(*) as cnt FROM dispensasi_surat");
    $totalAll = $stmtAll->fetch()['cnt'];

    $stmtByStatus = $db->query("SELECT status, COUNT(*) as cnt FROM dispensasi_surat GROUP BY status");
} else {
    $stmtAll = $db->query("SELECT COUNT(*) as cnt FROM dispensasi_surat");
    $totalAll = $stmtAll->fetch()['cnt'];

    $stmtByStatus = $db->query("SELECT status, COUNT(*) as cnt FROM dispensasi_surat GROUP BY status");

    $stmtUsers = $db->query("SELECT COUNT(*) as cnt FROM users");
    $totalUsers = $stmtUsers->fetch()['cnt'];
}

$statusCounts = [];
while ($row = $stmtByStatus->fetch()) {
    $statusCounts[$row['status']] = $row['cnt'];
}

renderLayoutStart('Dashboard', 'dashboard');
?>

<div class="page-header">
    <h1 class="page-title">Selamat Datang, <?= e($user['nama_lengkap']) ?> 👋</h1>
    <p class="page-subtitle">
        <?php if ($user['role'] === ROLE_SATKER): ?>
            Panel Satker — Ajukan dan pantau permohonan dispensasi SPM Anda.
        <?php elseif ($user['role'] === ROLE_KANWIL): ?>
            Panel Kanwil — Monitor dan proses permohonan dispensasi dari Satker.
        <?php else: ?>
            Panel Admin — Kelola pengguna dan template surat.
        <?php endif; ?>
    </p>
</div>

<?php renderFlash(); ?>

<div class="stats-grid">
    <div class="stat-card stat-info">
        <div class="stat-label">Total Usulan</div>
        <div class="stat-value"><?= $totalAll ?></div>
        <div class="stat-icon">📋</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-label">Diusulkan</div>
        <div class="stat-value"><?= $statusCounts[STATUS_DIUSULKAN] ?? 0 ?></div>
        <div class="stat-icon">📨</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label">Diproses</div>
        <div class="stat-value"><?= $statusCounts[STATUS_DIPROSES] ?? 0 ?></div>
        <div class="stat-icon">⏳</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-label">Selesai</div>
        <div class="stat-value"><?= $statusCounts[STATUS_SELESAI] ?? 0 ?></div>
        <div class="stat-icon">✅</div>
    </div>
    <?php if (isset($statusCounts[STATUS_DITOLAK]) && $statusCounts[STATUS_DITOLAK] > 0): ?>
    <div class="stat-card stat-danger">
        <div class="stat-label">Ditolak</div>
        <div class="stat-value"><?= $statusCounts[STATUS_DITOLAK] ?? 0 ?></div>
        <div class="stat-icon">❌</div>
    </div>
    <?php endif; ?>
    <?php if ($user['role'] === ROLE_ADMIN): ?>
    <div class="stat-card stat-info">
        <div class="stat-label">Total User</div>
        <div class="stat-value"><?= $totalUsers ?></div>
        <div class="stat-icon">👥</div>
    </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Aksi Cepat</h2>
    </div>
    <div class="card-body">
        <div class="d-flex gap-2" style="flex-wrap: wrap;">
            <?php if ($user['role'] === ROLE_SATKER): ?>
                <a href="index.php?page=satker-form" class="btn btn-primary">
                    📝 Buat Permohonan Baru
                </a>
                <a href="index.php?page=satker-list" class="btn btn-outline">
                    📂 Lihat Daftar Permohonan
                </a>
            <?php elseif ($user['role'] === ROLE_KANWIL): ?>
                <a href="index.php?page=kanwil-monitor" class="btn btn-primary">
                    📊 Monitor Usulan
                </a>
            <?php else: ?>
                <a href="index.php?page=admin-users" class="btn btn-primary">
                    👥 Kelola User
                </a>
                <a href="index.php?page=admin-templates" class="btn btn-outline">
                    📄 Kelola Template
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Recent submissions for Kanwil/Admin
if ($user['role'] === ROLE_KANWIL || $user['role'] === ROLE_ADMIN):
    $recent = $db->query("SELECT ds.*, u.nama_lengkap,
        (SELECT COUNT(*) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as jumlah_spm,
        (SELECT COALESCE(SUM(nilai),0) FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ds.id) as total_nilai
        FROM dispensasi_surat ds
        LEFT JOIN users u ON ds.created_by = u.id
        ORDER BY ds.created_at DESC LIMIT 5")->fetchAll();

    if (count($recent) > 0):
?>
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title">Usulan Terbaru</h2>
        <?php if ($user['role'] === ROLE_KANWIL): ?>
            <a href="index.php?page=kanwil-monitor" class="btn btn-sm btn-outline">Lihat Semua →</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kode Satker</th>
                        <th>Nomor Surat</th>
                        <th>Jumlah SPM</th>
                        <th>Total Nilai</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                    <tr>
                        <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($row['created_at']))) ?></td>
                        <td><?= e($row['kode_satker']) ?></td>
                        <td><?= e($row['nomor_surat_satker']) ?></td>
                        <td class="text-center"><?= $row['jumlah_spm'] ?></td>
                        <td class="text-right text-nowrap"><?= formatRupiah($row['total_nilai']) ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
    endif;
endif;
?>

<?php renderLayoutEnd(); ?>
