<?php
/**
 * Satker - Form Permohonan Dispensasi
 */
require_once __DIR__ . '/../../includes/layout.php';

$user = currentUser();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    // Validate header fields
    $kode_satker = trim($_POST['kode_satker'] ?? '');
    $nomor_surat = trim($_POST['nomor_surat'] ?? '');
    $tanggal_surat = $_POST['tanggal_surat'] ?? '';

    if (empty($kode_satker)) $errors[] = 'Kode Satker wajib diisi.';
    if (empty($nomor_surat)) $errors[] = 'Nomor Surat wajib diisi.';
    if (empty($tanggal_surat)) $errors[] = 'Tanggal Surat wajib diisi.';

    // Validate file upload
    $filename = null;
    if (isset($_FILES['file_permohonan']) && $_FILES['file_permohonan']['error'] !== UPLOAD_ERR_NO_FILE) {
        $validation = validateUploadedFile($_FILES['file_permohonan'], ALLOWED_PERMOHONAN_TYPES);
        if ($validation !== true) {
            $errors[] = $validation;
        } else {
            $filename = generateFilename($_FILES['file_permohonan']['name']);
        }
    } else {
        $errors[] = 'File permohonan wajib diunggah.';
    }

    // Validate SPM details
    $jenis_spm = $_POST['jenis_spm'] ?? [];
    $nomor_spm = $_POST['nomor_spm'] ?? [];
    $tanggal_spm = $_POST['tanggal_spm'] ?? [];
    $nilai_spm = $_POST['nilai_spm'] ?? [];
    $alasan_spm = $_POST['alasan_spm'] ?? [];

    if (empty($jenis_spm) || count(array_filter($jenis_spm)) === 0) {
        $errors[] = 'Minimal satu detail SPM harus diisi.';
    }

    // Check each SPM row
    $validRows = 0;
    foreach ($jenis_spm as $i => $jenis) {
        if (!empty($jenis) || !empty($nomor_spm[$i])) {
            $validRows++;
            if (empty($jenis)) $errors[] = "Baris SPM #" . ($i+1) . ": Jenis SPM wajib diisi.";
            if (empty($nomor_spm[$i])) $errors[] = "Baris SPM #" . ($i+1) . ": Nomor SPM wajib diisi.";
            if (empty($tanggal_spm[$i])) $errors[] = "Baris SPM #" . ($i+1) . ": Tanggal SPM wajib diisi.";
            if (empty($nilai_spm[$i]) || !is_numeric(str_replace(['.', ','], ['', '.'], $nilai_spm[$i]))) {
                $errors[] = "Baris SPM #" . ($i+1) . ": Nilai SPM wajib diisi dan harus berupa angka.";
            }
        }
    }

    if ($validRows === 0) {
        $errors[] = 'Minimal satu baris detail SPM harus diisi.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Upload file
            move_uploaded_file(
                $_FILES['file_permohonan']['tmp_name'],
                UPLOAD_PATH . '/permohonan/' . $filename
            );

            // Insert header
            $stmt = $db->prepare("INSERT INTO dispensasi_surat (kode_satker, nomor_surat_satker, tanggal_surat_satker, file_permohonan, status, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$kode_satker, $nomor_surat, $tanggal_surat, $filename, STATUS_DIUSULKAN, $user['id']]);
            $dispensasiId = $db->lastInsertId();

            // Insert SPM details
            $stmtDetail = $db->prepare("INSERT INTO dispensasi_spm_detail (dispensasi_surat_id, jenis_spm, nomor_spm, tanggal_spm, nilai, alasan) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($jenis_spm as $i => $jenis) {
                if (!empty($jenis) || !empty($nomor_spm[$i])) {
                    $nilaiClean = (float)str_replace(['.', ','], ['', '.'], $nilai_spm[$i]);
                    $stmtDetail->execute([
                        $dispensasiId,
                        $jenis,
                        $nomor_spm[$i],
                        $tanggal_spm[$i],
                        $nilaiClean,
                        $alasan_spm[$i] ?? ''
                    ]);
                }
            }

            // Log status
            logStatusChange($dispensasiId, null, STATUS_DIUSULKAN, 'Permohonan baru diajukan');

            $db->commit();
            setFlash('success', 'Permohonan dispensasi berhasil diajukan.');
            header('Location: index.php?page=satker-list');
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

renderLayoutStart('Buat Permohonan Dispensasi', 'satker-form');
?>

<div class="page-header">
    <h1 class="page-title">📝 Buat Permohonan Dispensasi</h1>
    <p class="page-subtitle">Isi formulir berikut untuk mengajukan permohonan dispensasi SPM.</p>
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

<form method="POST" enctype="multipart/form-data" id="formDispensasi">
    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Data Surat Permohonan</h2>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="kode_satker">Kode Satker <span class="required">*</span></label>
                    <input type="text" class="form-control" id="kode_satker" name="kode_satker"
                           value="<?= e($kode_satker ?? $user['kode_satker'] ?? '') ?>"
                           placeholder="Masukkan kode satker" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="nomor_surat">Nomor Surat <span class="required">*</span></label>
                    <input type="text" class="form-control" id="nomor_surat" name="nomor_surat"
                           value="<?= e($nomor_surat ?? '') ?>"
                           placeholder="Masukkan nomor surat" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="tanggal_surat">Tanggal Surat <span class="required">*</span></label>
                    <input type="date" class="form-control" id="tanggal_surat" name="tanggal_surat"
                           value="<?= e($tanggal_surat ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">File Permohonan <span class="required">*</span></label>
                <div class="file-upload" id="dropzone">
                    <input type="file" name="file_permohonan" id="file_permohonan"
                           accept=".pdf,.zip,.rar" required>
                    <div class="file-upload-icon">📎</div>
                    <div class="file-upload-text" id="fileLabel">Klik atau seret file ke sini</div>
                    <div class="file-upload-hint">PDF, ZIP, atau RAR (maks. 10 MB)</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Detail SPM</h2>
            <button type="button" class="btn btn-sm btn-primary" onclick="addSpmRow()">
                + Tambah Baris
            </button>
        </div>
        <div class="card-body spm-table-container" style="padding: 0;">
            <div class="table-wrapper">
                <table id="spmTable">
                    <thead>
                        <tr>
                            <th style="width:40px">#</th>
                            <th>Jenis SPM</th>
                            <th>Nomor SPM</th>
                            <th>Tanggal SPM</th>
                            <th>Nilai (Rp)</th>
                            <th>Alasan Keterlambatan</th>
                            <th style="width:50px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="spmBody">
                        <tr>
                            <td class="text-center">1</td>
                            <td>
                                <select name="jenis_spm[]" class="form-control" required>
                                    <option value="">Pilih...</option>
                                    <option value="SPM-LS">SPM-LS</option>
                                    <option value="SPM-UP">SPM-UP</option>
                                    <option value="SPM-TUP">SPM-TUP</option>
                                    <option value="SPM-GUP">SPM-GUP</option>
                                    <option value="SPM-PTUP">SPM-PTUP</option>
                                </select>
                            </td>
                            <td><input type="text" name="nomor_spm[]" class="form-control" placeholder="Nomor SPM" required></td>
                            <td><input type="date" name="tanggal_spm[]" class="form-control" required></td>
                            <td><input type="text" name="nilai_spm[]" class="form-control" placeholder="0" required oninput="formatNumber(this)"></td>
                            <td><input type="text" name="alasan_spm[]" class="form-control" placeholder="Alasan keterlambatan"></td>
                            <td class="text-center">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary btn-lg">
            📤 Ajukan Permohonan
        </button>
        <a href="index.php?page=satker-list" class="btn btn-outline btn-lg">Batal</a>
    </div>
</form>

<script>
let rowCount = 1;

function addSpmRow() {
    rowCount++;
    const tbody = document.getElementById('spmBody');
    const row = document.createElement('tr');
    row.innerHTML = `
        <td class="text-center">${rowCount}</td>
        <td>
            <select name="jenis_spm[]" class="form-control" required>
                <option value="">Pilih...</option>
                <option value="SPM-LS">SPM-LS</option>
                <option value="SPM-UP">SPM-UP</option>
                <option value="SPM-TUP">SPM-TUP</option>
                <option value="SPM-GUP">SPM-GUP</option>
                <option value="SPM-PTUP">SPM-PTUP</option>
            </select>
        </td>
        <td><input type="text" name="nomor_spm[]" class="form-control" placeholder="Nomor SPM" required></td>
        <td><input type="date" name="tanggal_spm[]" class="form-control" required></td>
        <td><input type="text" name="nilai_spm[]" class="form-control" placeholder="0" required oninput="formatNumber(this)"></td>
        <td><input type="text" name="alasan_spm[]" class="form-control" placeholder="Alasan keterlambatan"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-danger btn-icon" onclick="removeSpmRow(this)" title="Hapus baris">✕</button>
        </td>
    `;
    tbody.appendChild(row);
    renumberRows();
}

function removeSpmRow(btn) {
    const tbody = document.getElementById('spmBody');
    if (tbody.rows.length > 1) {
        btn.closest('tr').remove();
        renumberRows();
    }
}

function renumberRows() {
    const rows = document.getElementById('spmBody').rows;
    for (let i = 0; i < rows.length; i++) {
        rows[i].cells[0].textContent = i + 1;
    }
    rowCount = rows.length;
}

function formatNumber(input) {
    let value = input.value.replace(/[^0-9]/g, '');
    if (value) {
        input.value = parseInt(value).toLocaleString('id-ID');
    }
}

// File upload label
document.getElementById('file_permohonan').addEventListener('change', function() {
    const label = document.getElementById('fileLabel');
    if (this.files.length > 0) {
        label.textContent = this.files[0].name;
        label.style.color = 'var(--accent-primary)';
    }
});

// Drag & drop
const dropzone = document.getElementById('dropzone');
['dragenter', 'dragover'].forEach(e => {
    dropzone.addEventListener(e, (ev) => {
        ev.preventDefault();
        dropzone.classList.add('dragover');
    });
});
['dragleave', 'drop'].forEach(e => {
    dropzone.addEventListener(e, (ev) => {
        ev.preventDefault();
        dropzone.classList.remove('dragover');
    });
});
</script>

<?php renderLayoutEnd(); ?>
