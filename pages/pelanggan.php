<?php
require_once '../includes/config.php';
cekLogin();

$pesan = '';

// TAMBAH / EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama    = trim($_POST['nama']);
    $telepon = trim($_POST['telepon']);
    $alamat  = trim($_POST['alamat']);
    $id      = $_POST['id'] ?? null;

    if ($id) {
        // Update
        $email = trim($_POST['email']);
        $stmt = $conn->prepare("UPDATE pelanggan SET nama=?, telepon=?, alamat=?, email=? WHERE id=?");
        $stmt->bind_param("ssssi", $nama, $telepon, $alamat, $email, $id);
        $stmt->execute();
        $pesan = ['sukses', 'Data pelanggan berhasil diperbarui!'];
    } else {
        // Insert
        $email = trim($_POST['email']);
        $stmt = $conn->prepare("INSERT INTO pelanggan (nama, telepon, alamat, email) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nama, $telepon, $alamat, $email);
        $stmt->execute();
        $pesan = ['sukses', 'Pelanggan baru berhasil ditambahkan!'];
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM pelanggan WHERE id=$id");
    $pesan = ['sukses', 'Data pelanggan berhasil dihapus!'];
}

// DATA EDIT
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM pelanggan WHERE id=$id")->fetch_assoc();
}

// Ambil semua pelanggan
$pelanggan = $conn->query("SELECT * FROM pelanggan ORDER BY nama ASC");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-people me-2 text-primary"></i>Data Pelanggan</h4>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $pesan[0]=='sukses' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= $pesan[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Tambah/Edit -->
        <div class="col-lg-4">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><?= $edit_data ? 'Edit Pelanggan' : 'Tambah Pelanggan' ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama</label>
                            <input type="text" name="nama" class="form-control"
                                value="<?= htmlspecialchars($edit_data['nama'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">No. Telepon</label>
                            <input type="text" name="telepon" class="form-control"
                                value="<?= htmlspecialchars($edit_data['telepon'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control"
                                value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" placeholder="Opsional">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($edit_data['alamat'] ?? '') ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-save me-1"></i><?= $edit_data ? 'Update' : 'Simpan' ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="pelanggan.php" class="btn btn-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Data Pelanggan -->
        <div class="col-lg-8">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Daftar Pelanggan</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama</th>
                                    <th>Telepon</th>
                                    <th>Email</th>
                                    <th>Alamat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($row = $pelanggan->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama']) ?></td>
                                    <td><?= $row['telepon'] ?></td>
                                    <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($row['alamat']) ?></td>
                                    <td>
                                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning me-1">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Hapus pelanggan ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
