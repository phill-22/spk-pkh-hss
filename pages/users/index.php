<?php
// pages/users/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

$db = Database::getInstance();

// Handle messages from URL
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') {
        $msg = "Pengguna berhasil dihapus.";
    } elseif ($_GET['msg'] === 'created') {
        $msg = "Pengguna baru berhasil ditambahkan.";
    } elseif ($_GET['msg'] === 'updated') {
        $msg = "Data pengguna berhasil diperbarui.";
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'self_delete') {
    $error = "Anda tidak dapat menghapus akun Anda sendiri.";
}

$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Manajemen Pengguna</h3>
        <a href="create.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Pengguna</a>
    </div>
    <div class="card-body">
        <?php if (isset($msg)): ?>
            <div class="alert alert-success"><?= $msg ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan</th>
                        <th>Wilayah</th>
                        <th>Role</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $index => $u): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td>
                            <?= htmlspecialchars($u['nama_lengkap']) ?>
                            <?= !empty($u['nip']) ? '<br><small class="text-muted">NIP: '.htmlspecialchars($u['nip']).'</small>' : '' ?>
                        </td>
                        <td><?= !empty($u['jabatan']) ? htmlspecialchars($u['jabatan']) : '-' ?></td>
                        <td><?= !empty($u['wilayah']) ? htmlspecialchars($u['wilayah']) : '<i class="text-muted">Semua Wilayah</i>' ?></td>
                        <td>
                            <span class="badge badge-<?= strtolower($u['role']) ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td><?= date('d M Y H:i', strtotime($u['created_at'])) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <form action="delete.php" method="POST" class="delete-form" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Hapus</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(count($users) == 0): ?>
                    <tr><td colspan="6" style="text-align:center;">Tidak ada data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
