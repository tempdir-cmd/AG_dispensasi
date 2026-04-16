<?php
/**
 * Kanwil - Export Surat Balasan ke Word
 * Uses PHPWord if available, otherwise generates a basic HTML-based .doc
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
    setFlash('error', 'Usulan ini tidak dapat di-export.');
    header('Location: index.php?page=kanwil-monitor');
    exit;
}

$stmtDetail = $db->prepare("SELECT * FROM dispensasi_spm_detail WHERE dispensasi_surat_id = ?");
$stmtDetail->execute([$id]);
$details = $stmtDetail->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_balasan = trim($_POST['nomor_surat_balasan'] ?? '');
    $tanggal_balasan = $_POST['tanggal_surat_balasan'] ?? '';

    if (empty($nomor_balasan)) $errors[] = 'Nomor surat balasan wajib diisi.';
    if (empty($tanggal_balasan)) $errors[] = 'Tanggal surat balasan wajib diisi.';

    if (empty($errors)) {
        // Update dispensasi with balasan info
        $stmtUpdate = $db->prepare("UPDATE dispensasi_surat SET nomor_surat_balasan = ?, tanggal_surat_balasan = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmtUpdate->execute([$nomor_balasan, $tanggal_balasan, STATUS_DIPROSES, $id]);

        logStatusChange($id, $data['status'], STATUS_DIPROSES, 'Surat balasan di-export');

        // Generate Word document (HTML-based .doc for compatibility without PHPWord)
        $totalNilai = 0;
        $spmRows = '';
        foreach ($details as $i => $det) {
            $totalNilai += $det['nilai'];
            $spmRows .= '<tr>
                <td style="text-align:center;">' . ($i+1) . '</td>
                <td>' . e($det['jenis_spm']) . '</td>
                <td>' . e($det['nomor_spm']) . '</td>
                <td>' . formatTanggal($det['tanggal_spm']) . '</td>
                <td style="text-align:right;">' . formatRupiah($det['nilai']) . '</td>
                <td>' . e($det['alasan'] ?: '-') . '</td>
            </tr>';
        }

        $html = '<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: "Times New Roman", serif; font-size: 12pt; }
    .header { text-align: center; margin-bottom: 20px; }
    .header h2 { font-size: 14pt; margin: 0; }
    .header p { margin: 2px 0; font-size: 11pt; }
    .content { margin: 20px 40px; line-height: 1.8; }
    table { border-collapse: collapse; width: 100%; margin: 15px 0; }
    th, td { border: 1px solid #000; padding: 6px 10px; font-size: 11pt; }
    th { background-color: #f0f0f0; font-weight: bold; text-align: center; }
    .signature { margin-top: 40px; }
    .signature-right { float: right; text-align: center; width: 300px; }
</style>
</head>
<body>
<div class="header">
    <h2>KEMENTERIAN KEUANGAN REPUBLIK INDONESIA</h2>
    <h2>DIREKTORAT JENDERAL PERBENDAHARAAN</h2>
    <p>KANTOR WILAYAH</p>
    <hr style="border: 2px solid #000;">
</div>

<div class="content">
    <table style="border: none; width: 100%; margin-bottom: 20px;">
        <tr style="border: none;">
            <td style="border: none; width: 120px;">Nomor</td>
            <td style="border: none; width: 10px;">:</td>
            <td style="border: none;">' . e($nomor_balasan) . '</td>
        </tr>
        <tr style="border: none;">
            <td style="border: none;">Tanggal</td>
            <td style="border: none;">:</td>
            <td style="border: none;">' . formatTanggal($tanggal_balasan) . '</td>
        </tr>
        <tr style="border: none;">
            <td style="border: none;">Hal</td>
            <td style="border: none;">:</td>
            <td style="border: none;">Dispensasi Penerimaan SPM</td>
        </tr>
    </table>

    <p>Yth. Satker ' . e($data['kode_satker']) . '</p>

    <p>Menunjuk surat Saudara Nomor ' . e($data['nomor_surat_satker']) . ' tanggal ' . formatTanggal($data['tanggal_surat_satker']) . '
    hal Permohonan Dispensasi Keterlambatan Penyampaian SPM, dengan ini kami sampaikan bahwa permohonan dispensasi
    untuk SPM sebagai berikut:</p>

    <table>
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th>Jenis SPM</th>
                <th>Nomor SPM</th>
                <th>Tanggal SPM</th>
                <th>Nilai</th>
                <th>Alasan</th>
            </tr>
        </thead>
        <tbody>
            ' . $spmRows . '
            <tr>
                <td colspan="4" style="text-align:right; font-weight:bold;">Total</td>
                <td style="text-align:right; font-weight:bold;">' . formatRupiah($totalNilai) . '</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <p>dapat kami proses sesuai ketentuan yang berlaku.</p>

    <p>Demikian disampaikan, atas perhatian Saudara kami ucapkan terima kasih.</p>

    <div class="signature">
        <div class="signature-right">
            <p>Kepala Kantor Wilayah,</p>
            <br><br><br><br>
            <p>____________________________</p>
            <p>NIP.</p>
        </div>
    </div>
</div>
</body>
</html>';

        // Send as Word download
        $filename = 'Surat_Balasan_' . $data['kode_satker'] . '_' . date('Ymd') . '.doc';
        header('Content-Type: application/msword');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache');
        echo $html;
        exit;
    }
}

renderLayoutStart('Export Surat Balasan', 'kanwil-monitor');
?>

<div class="page-header">
    <div class="d-flex align-center gap-2">
        <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-sm btn-outline">← Kembali</a>
        <div>
            <h1 class="page-title">📝 Export Surat Balasan</h1>
            <p class="page-subtitle">Generate surat balasan untuk Satker <?= e($data['kode_satker']) ?></p>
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

<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Ringkasan Usulan</h2>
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
                <div class="detail-label">Jumlah SPM</div>
                <div class="detail-value"><?= count($details) ?> item</div>
            </div>
        </div>
    </div>
</div>

<form method="POST">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Data Surat Balasan</h2>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="nomor_surat_balasan">Nomor Surat Balasan <span class="required">*</span></label>
                    <input type="text" class="form-control" id="nomor_surat_balasan" name="nomor_surat_balasan"
                           placeholder="Masukkan nomor surat balasan" required
                           value="<?= e($nomor_balasan ?? $data['nomor_surat_balasan'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="tanggal_surat_balasan">Tanggal Surat Balasan <span class="required">*</span></label>
                    <input type="date" class="form-control" id="tanggal_surat_balasan" name="tanggal_surat_balasan"
                           value="<?= e($tanggal_balasan ?? $data['tanggal_surat_balasan'] ?? date('Y-m-d')) ?>" required>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <a href="index.php?page=kanwil-detail&id=<?= $id ?>" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">
                📥 Generate & Download Word
            </button>
        </div>
    </div>
</form>

<?php renderLayoutEnd(); ?>
