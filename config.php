<?php
/**
 * Konfigurasi aplikasi & inisialisasi database
 */

// App config
define('APP_NAME', 'Dispensasi SPM');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', __DIR__);
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('TEMPLATE_PATH', BASE_PATH . '/templates');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('ALLOWED_PERMOHONAN_TYPES', ['application/pdf', 'application/zip', 'application/x-rar-compressed', 'application/x-rar', 'application/vnd.rar']);
define('ALLOWED_BALASAN_TYPES', ['application/pdf']);

// Status constants
define('STATUS_DIUSULKAN', 'Diusulkan');
define('STATUS_DIPROSES', 'Diproses');
define('STATUS_SELESAI', 'Selesai');
define('STATUS_DITOLAK', 'Ditolak');

// Role constants
define('ROLE_SATKER', 'SATKER');
define('ROLE_KANWIL', 'KANWIL');
define('ROLE_ADMIN', 'ADMIN');

// Create directories if not exist
$dirs = [
    UPLOAD_PATH . '/permohonan',
    UPLOAD_PATH . '/balasan',
    STORAGE_PATH,
    TEMPLATE_PATH,
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Database connection (SQLite)
function getDB() {
    static $db = null;
    if ($db === null) {
        $dbPath = STORAGE_PATH . '/dispensasi.db';
        $db = new PDO('sqlite:' . $dbPath);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA journal_mode=WAL');
        $db->exec('PRAGMA foreign_keys=ON');
    }
    return $db;
}

// Initialize database schema
function initDatabase() {
    $db = getDB();

    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        nama_lengkap TEXT NOT NULL,
        role TEXT NOT NULL CHECK(role IN ('SATKER','KANWIL','ADMIN')),
        kode_satker TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS dispensasi_surat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kode_satker TEXT NOT NULL,
        nomor_surat_satker TEXT NOT NULL,
        tanggal_surat_satker DATE NOT NULL,
        file_permohonan TEXT,
        status TEXT NOT NULL DEFAULT 'Diusulkan',
        catatan_penolakan TEXT,
        nomor_surat_balasan TEXT,
        tanggal_surat_balasan DATE,
        file_balasan TEXT,
        created_by INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS dispensasi_spm_detail (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        dispensasi_surat_id INTEGER NOT NULL,
        jenis_spm TEXT NOT NULL,
        nomor_spm TEXT NOT NULL,
        tanggal_spm DATE NOT NULL,
        nilai REAL NOT NULL,
        alasan TEXT,
        FOREIGN KEY (dispensasi_surat_id) REFERENCES dispensasi_surat(id) ON DELETE CASCADE
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS status_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        dispensasi_surat_id INTEGER NOT NULL,
        status_lama TEXT,
        status_baru TEXT NOT NULL,
        catatan TEXT,
        changed_by INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (dispensasi_surat_id) REFERENCES dispensasi_surat(id) ON DELETE CASCADE,
        FOREIGN KEY (changed_by) REFERENCES users(id)
    )");

    $db->exec("CREATE TABLE IF NOT EXISTS templates_surat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nama_template TEXT NOT NULL,
        file_path TEXT NOT NULL,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed default users
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users");
    $row = $stmt->fetch();
    if ($row['cnt'] == 0) {
        $users = [
            ['admin', password_hash('admin123', PASSWORD_BCRYPT), 'Administrator', 'ADMIN', null],
            ['satker', password_hash('satker123', PASSWORD_BCRYPT), 'User Satker Demo', 'SATKER', '012345'],
            ['kanwil', password_hash('kanwil123', PASSWORD_BCRYPT), 'User Kanwil Demo', 'KANWIL', null],
        ];
        $insert = $db->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role, kode_satker) VALUES (?, ?, ?, ?, ?)");
        foreach ($users as $u) {
            $insert->execute($u);
        }
    }
}

// Run initialization
initDatabase();
