<?php
require_once '../includes/config.php';
cekLogin();

$pesan = '';

// TAMBAH / EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_paket  = trim($_POST['nama_paket']);
    $harga_per_kg = (int)$_POST['harga_per_kg'];
    $estimasi    = (int)$_POST['estimasi'];
    $keterangan  = trim($_POST['keterangan']);
    $id          = $_POST['id'] ?? null;

    if ($id) {
        $stmt = $conn->prepare("UPDATE paket SET nama_paket=?, harga_per_kg=?, estimasi=?, keterangan=? WHERE id=?");
        $stmt->bind_param("siisi", $nama_paket, $harga_per_kg, $estimasi, $keterangan, $id);
        $stmt->execute();
        $pesan = ['sukses', 'Paket berhasil diperbarui!'];
    } else {
        $stmt = $conn->prepare("INSERT INTO paket (nama_paket, harga_per_kg, estimasi, keterangan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siis", $nama_paket, $harga_per_kg, $estimasi, $keterangan);
        $stmt->execute();
        $pesan = ['sukses', 'Paket baru berhasil ditambahkan!'];
    }
}

// HAPUS
if (isset($_GET['hapus'])) {
    $conn->query("DELETE FROM paket WHERE id=" . (int)$_GET['hapus']);
    $pesan = ['sukses', 'Paket berhasil dihapus!'];
}

// DATA EDIT
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $conn->query("SELECT * FROM paket WHERE id=" . (int)$_GET['edit'])->fetch_assoc();
}

$paket_list = $conn->query("SELECT * FROM paket ORDER BY nama_paket ASC");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-box-seam me-2 text-primary"></i>Data Paket Laundry</h4>

    <?php if ($pesan): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= $pesan[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form -->
        <div class="col-lg-4">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><?= $edit_data ? 'Edit Paket' : 'Tambah Paket' ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Paket</label>
                            <input type="text" name="nama_paket" class="form-control"
                                value="<?= htmlspecialchars($edit_data['nama_paket'] ?? '') ?>"
                                placeholder="Cth: Reguler, Express" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Harga per Kg</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="harga_per_kg" class="form-control"
                                    value="<?= $edit_data['harga_per_kg'] ?? '' ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Estimasi (hari)</label>
                            <input type="number" name="estimasi" class="form-control"
                                value="<?= $edit_data['estimasi'] ?? '' ?>" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2"><?= htmlspecialchars($edit_data['keterangan'] ?? '') ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-save me-1"></i><?= $edit_data ? 'Update' : 'Simpan' ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="paket.php" class="btn btn-secondary">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel -->
        <div class="col-lg-8">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Daftar Paket</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Paket</th>
                                    <th>Harga/Kg</th>
                                    <th>Estimasi</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($row = $paket_list->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama_paket']) ?></td>
                                    <td><?= rupiah($row['harga_per_kg']) ?></td>
                                    <td><?= $row['estimasi'] ?> hari</td>
                                    <td class="text-muted"><?= htmlspecialchars($row['keterangan']) ?></td>
                                    <td>
                                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning me-1">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?hapus=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Hapus paket ini?')">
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
