<?php
/**
 * Admin - Kelola User
 */
require_once __DIR__ . '/../../includes/layout.php';

$db = getDB();
$action = $_GET['action'] ?? 'list';
$errors = [];

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    $uid = (int)$_GET['id'];
    if ($uid == $_SESSION['user_id']) {
        setFlash('error', 'Tidak dapat menghapus akun sendiri.');
    } else {
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        setFlash('success', 'User berhasil dihapus.');
    }
    header('Location: index.php?page=admin-users');
    exit;
}

// Handle create/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $role = $_POST['role'] ?? '';
    $kode_satker = trim($_POST['kode_satker'] ?? '') ?: null;
    $password = $_POST['password'] ?? '';

    if (empty($username)) $errors[] = 'Username wajib diisi.';
    if (empty($nama_lengkap)) $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($role) || !in_array($role, [ROLE_SATKER, ROLE_KANWIL, ROLE_ADMIN])) $errors[] = 'Role tidak valid.';
    if ($editId === 0 && empty($password)) $errors[] = 'Password wajib diisi untuk user baru.';

    // Check unique username
    if (empty($errors)) {
        $checkSql = "SELECT id FROM users WHERE username = ?";
        $checkParams = [$username];
        if ($editId > 0) {
            $checkSql .= " AND id != ?";
            $checkParams[] = $editId;
        }
        $check = $db->prepare($checkSql);
        $check->execute($checkParams);
        if ($check->fetch()) {
            $errors[] = 'Username sudah digunakan.';
        }
    }

    if (empty($errors)) {
        if ($editId > 0) {
            // Update
            $sql = "UPDATE users SET username = ?, nama_lengkap = ?, role = ?, kode_satker = ?";
            $params = [$username, $nama_lengkap, $role, $kode_satker];
            if (!empty($password)) {
                $sql .= ", password_hash = ?";
                $params[] = password_hash($password, PASSWORD_BCRYPT);
            }
            $sql .= " WHERE id = ?";
            $params[] = $editId;
            $db->prepare($sql)->execute($params);
            setFlash('success', 'User berhasil diperbarui.');
        } else {
            // Create
            $db->prepare("INSERT INTO users (username, password_hash, nama_lengkap, role, kode_satker) VALUES (?, ?, ?, ?, ?)")
               ->execute([$username, password_hash($password, PASSWORD_BCRYPT), $nama_lengkap, $role, $kode_satker]);
            setFlash('success', 'User berhasil ditambahkan.');
        }
        header('Location: index.php?page=admin-users');
        exit;
    }
}

// Get user for edit
$editUser = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editUser = $db->prepare("SELECT * FROM users WHERE id = ?")->execute([(int)$_GET['id']]);
    $editUser = $db->prepare("SELECT * FROM users WHERE id = ?");
    $editUser->execute([(int)$_GET['id']]);
    $editUser = $editUser->fetch();
}

// Get all users
$users = $db->query("SELECT * FROM users ORDER BY role, username")->fetchAll();

renderLayoutStart('Kelola User', 'admin-users');
?>

<div class="page-header d-flex justify-between align-center" style="flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 class="page-title">👥 Kelola User</h1>
        <p class="page-subtitle">Tambah, edit, dan hapus pengguna aplikasi.</p>
    </div>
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

<!-- Add/Edit Form -->
<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title"><?= $editUser ? '✏ Edit User' : '+ Tambah User Baru' ?></h2>
        <?php if ($editUser): ?>
            <a href="index.php?page=admin-users" class="btn btn-sm btn-outline">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="id" value="<?= $editUser['id'] ?? 0 ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" class="form-control" name="username"
                           value="<?= e($editUser['username'] ?? $username ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" class="form-control" name="nama_lengkap"
                           value="<?= e($editUser['nama_lengkap'] ?? $nama_lengkap ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Role <span class="required">*</span></label>
                    <select class="form-control" name="role" required>
                        <option value="">Pilih Role...</option>
                        <option value="SATKER" <?= ($editUser['role'] ?? $role ?? '') === 'SATKER' ? 'selected' : '' ?>>SATKER</option>
                        <option value="KANWIL" <?= ($editUser['role'] ?? $role ?? '') === 'KANWIL' ? 'selected' : '' ?>>KANWIL</option>
                        <option value="ADMIN" <?= ($editUser['role'] ?? $role ?? '') === 'ADMIN' ? 'selected' : '' ?>>ADMIN</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password <?= $editUser ? '' : '<span class="required">*</span>' ?></label>
                    <input type="password" class="form-control" name="password"
                           placeholder="<?= $editUser ? 'Kosongkan jika tidak diubah' : 'Masukkan password' ?>"
                           <?= $editUser ? '' : 'required' ?>>
                </div>
                <div class="form-group">
                    <label class="form-label">Kode Satker</label>
                    <input type="text" class="form-control" name="kode_satker"
                           value="<?= e($editUser['kode_satker'] ?? $kode_satker ?? '') ?>"
                           placeholder="Isi jika role SATKER">
                    <div class="form-text">Wajib diisi jika role adalah SATKER.</div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <?= $editUser ? '💾 Simpan Perubahan' : '+ Tambah User' ?>
            </button>
        </form>
    </div>
</div>

<!-- User List -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar User (<?= count($users) ?>)</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Kode Satker</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><strong><?= e($u['username']) ?></strong></td>
                        <td><?= e($u['nama_lengkap']) ?></td>
                        <td>
                            <?php
                            $roleBadge = ['ADMIN' => 'badge-danger', 'KANWIL' => 'badge-warning', 'SATKER' => 'badge-info'];
                            ?>
                            <span class="badge <?= $roleBadge[$u['role']] ?? 'badge-info' ?>"><?= e($u['role']) ?></span>
                        </td>
                        <td><?= e($u['kode_satker'] ?: '-') ?></td>
                        <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="index.php?page=admin-users&action=edit&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline">✏ Edit</a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="index.php?page=admin-users&action=delete&id=<?= $u['id'] ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus user ini?');">🗑</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderLayoutEnd(); ?>
