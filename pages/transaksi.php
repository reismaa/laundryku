<?php
require_once '../includes/config.php';
cekLogin();

$pesan = '';

// TAMBAH TRANSAKSI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $id_pelanggan = (int)$_POST['id_pelanggan'];
    $id_paket     = (int)$_POST['id_paket'];
    $berat        = (float)$_POST['berat'];
    $catatan      = trim($_POST['catatan']);

    // Ambil harga paket
    $paket = $conn->query("SELECT * FROM paket WHERE id=$id_paket")->fetch_assoc();
    $total_harga = $berat * $paket['harga_per_kg'];

    // Generate nomor order
    $no_order = 'LDR-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

    $id_user = $_SESSION['user_id']; 

    $stmt = $conn->prepare("INSERT INTO transaksi (no_order, id_pelanggan, id_paket, id_user, berat, total_harga, catatan, status, tanggal_masuk) VALUES (?, ?, ?, ?, ?, ?, ?, 'proses', NOW())");
    $stmt->bind_param("siiidss", $no_order, $id_pelanggan, $id_paket, $id_user, $berat, $total_harga, $catatan);
    $stmt->execute();
    $pesan = ['sukses', 'Transaksi berhasil ditambahkan! No. Order: ' . $no_order];
}

// UPDATE STATUS
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id     = (int)$_GET['id'];
    $status = $_GET['status'];
    $allowed = ['proses', 'selesai', 'diambil', 'batal'];
    if (in_array($status, $allowed)) {
        $conn->query("UPDATE transaksi SET status='$status' WHERE id=$id");
        $pesan = ['sukses', 'Status transaksi berhasil diperbarui!'];
    }
}

// EDIT TRANSAKSI
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $id           = (int)$_POST['id'];
    $id_pelanggan = (int)$_POST['id_pelanggan'];
    $id_paket     = (int)$_POST['id_paket'];
    $berat        = (float)$_POST['berat'];
    $catatan      = trim($_POST['catatan']);

    $paket = $conn->query("SELECT * FROM paket WHERE id=$id_paket")->fetch_assoc();
    $total_harga = $berat * $paket['harga_per_kg'];

    $stmt = $conn->prepare("UPDATE transaksi SET id_pelanggan=?, id_paket=?, berat=?, total_harga=?, catatan=? WHERE id=?");
    $stmt->bind_param("iidssi", $id_pelanggan, $id_paket, $berat, $total_harga, $catatan, $id);
    $stmt->execute();
    $pesan = ['sukses', 'Transaksi berhasil diperbarui!'];
}

// HAPUS
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    // Hapus dulu data pembayaran yang terkait (kalau ada)
    $conn->query("DELETE FROM pembayaran WHERE id_transaksi=$id");
    // Baru hapus transaksinya
    $hasil = $conn->query("DELETE FROM transaksi WHERE id=$id");
    if ($hasil) {
        $pesan = ['sukses', 'Transaksi berhasil dihapus!'];
    } else {
        $pesan = ['danger', 'Gagal menghapus: ' . $conn->error];
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $conn->query("SELECT * FROM transaksi WHERE id=" . (int)$_GET['edit'])->fetch_assoc();
}

$pelanggan_list = $conn->query("SELECT * FROM pelanggan ORDER BY nama ASC");
$paket_list     = $conn->query("SELECT * FROM paket ORDER BY nama_paket ASC");

$transaksi_list = $conn->query("
    SELECT t.*, p.nama AS nama_pelanggan, pk.nama_paket, pk.harga_per_kg,
           u.nama AS nama_kasir
    FROM transaksi t
    JOIN pelanggan p  ON t.id_pelanggan = p.id
    JOIN paket pk     ON t.id_paket = pk.id
    LEFT JOIN users u ON t.id_user = u.id
    ORDER BY t.tanggal_masuk DESC
");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-receipt me-2 text-primary"></i>Data Transaksi</h4>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $pesan[0]=='sukses' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= $pesan[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tombol Tambah -->
    <div class="mb-3">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-lg me-2"></i>Tambah Transaksi
        </button>
    </div>

    <!-- Tabel Transaksi -->
    <div class="card table-card" style="overflow: visible;">
        <div class="card-body p-0"  style="overflow: visible;">
            <div class="table-responsive" style="overflow: visible;">
                <table class="table table-hover mb-0" style="min-width: 900px;">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Paket</th>
                            <th>Berat</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Kasir</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $transaksi_list->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-semibold text-primary"><?= $row['no_order'] ?></td>
                            <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                            <td><?= htmlspecialchars($row['nama_paket']) ?></td>
                            <td><?= $row['berat'] ?> kg</td>
                            <td class="fw-semibold"><?= rupiah($row['total_harga']) ?></td>
                            <td>
                                <?php
                                $badge = ['proses'=>'badge-proses','selesai'=>'badge-selesai','diambil'=>'badge-diambil','batal'=>'badge-batal'];
                                $kelas = $badge[$row['status']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?= $kelas ?>"><?= ucfirst($row['status']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['nama_kasir'] ?? '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_masuk'])) ?></td>
                            <td>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        Aksi
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" style="min-width: 160px;">
                                        <li><a class="dropdown-item py-2" href="nota.php?id=<?= $row['id'] ?>" target="_blank"><i class="bi bi-printer me-2 text-info"></i>Cetak Nota</a></li>
                                        <li><a class="dropdown-item py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id'] ?>"><i class="bi bi-pencil me-2 text-warning"></i>Edit</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item py-2" href="?status=selesai&id=<?= $row['id'] ?>"><i class="bi bi-check-circle me-2 text-success"></i>Selesai</a></li>
                                        <li><a class="dropdown-item py-2" href="?status=diambil&id=<?= $row['id'] ?>"><i class="bi bi-bag-check me-2 text-primary"></i>Diambil</a></li>
                                        <li><a class="dropdown-item py-2" href="?status=batal&id=<?= $row['id'] ?>"><i class="bi bi-x-circle me-2 text-danger"></i>Batal</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item py-2 text-danger" href="?hapus=<?= $row['id'] ?>"
                                            onclick="return confirm('Hapus transaksi ini?')"><i class="bi bi-trash me-2"></i>Hapus</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- Modal Edit Transaksi (generate ulang untuk tiap baris) -->
    <?php
    $transaksi_list->data_seek(0);
    while ($row = $transaksi_list->fetch_assoc()):
    ?>
    <div class="modal fade" id="modalEdit<?= $row['id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Transaksi - <?= $row['no_order'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pelanggan</label>
                            <select name="id_pelanggan" class="form-select" required>
                                <?php $pelanggan_list->data_seek(0); while ($p = $pelanggan_list->fetch_assoc()): ?>
                                    <option value="<?= $p['id'] ?>" <?= $p['id']==$row['id_pelanggan'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nama']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Paket Laundry</label>
                            <select name="id_paket" class="form-select" required>
                                <?php $paket_list->data_seek(0); while ($pk = $paket_list->fetch_assoc()): ?>
                                    <option value="<?= $pk['id'] ?>" <?= $pk['id']==$row['id_paket'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pk['nama_paket']) ?> - <?= rupiah($pk['harga_per_kg']) ?>/kg
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Berat (kg)</label>
                            <input type="number" name="berat" class="form-control" step="0.1" min="0.1"
                                value="<?= $row['berat'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Catatan</label>
                            <textarea name="catatan" class="form-control" rows="2"><?= htmlspecialchars($row['catatan']) ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit" class="btn btn-warning">
                            <i class="bi bi-save me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Modal Tambah Transaksi -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pelanggan</label>
                        <select name="id_pelanggan" class="form-select" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php $pelanggan_list->data_seek(0); while ($p = $pelanggan_list->fetch_assoc()): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Paket Laundry</label>
                        <select name="id_paket" class="form-select" id="selectPaket" required>
                            <option value="">-- Pilih Paket --</option>
                            <?php $paket_list->data_seek(0); while ($pk = $paket_list->fetch_assoc()): ?>
                                <option value="<?= $pk['id'] ?>" data-harga="<?= $pk['harga_per_kg'] ?>">
                                    <?= htmlspecialchars($pk['nama_paket']) ?> - <?= rupiah($pk['harga_per_kg']) ?>/kg
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Berat (kg)</label>
                        <input type="number" name="berat" id="inputBerat" class="form-control" step="0.1" min="0.1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Estimasi Total</label>
                        <div class="form-control bg-light fw-bold text-primary" id="estimasiTotal">Rp 0</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Hitung estimasi total otomatis
function hitungTotal() {
    const paketSelect = document.getElementById('selectPaket');
    const berat = parseFloat(document.getElementById('inputBerat').value) || 0;
    const harga = parseInt(paketSelect.selectedOptions[0]?.dataset.harga) || 0;
    const total = berat * harga;
    document.getElementById('estimasiTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
}
document.getElementById('selectPaket').addEventListener('change', hitungTotal);
document.getElementById('inputBerat').addEventListener('input', hitungTotal);
</script>

<style>
.dropdown-menu {
    min-width: 180px !important;
    max-height: none !important;
    overflow: visible !important;
}
.dropdown-item {
    padding: 10px 16px !important;
    font-size: 0.9rem;
}
</style>
<?php include '../includes/footer.php'; ?>
