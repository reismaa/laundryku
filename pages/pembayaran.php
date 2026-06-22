<?php
require_once '../includes/config.php';
cekLogin();

$pesan = '';

// PROSES BAYAR
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['edit_bayar'])) {
    $id_transaksi  = (int)$_POST['id_transaksi'];
    $jumlah_bayar  = (int)$_POST['jumlah_bayar'];
    $metode_bayar  = $_POST['metode_bayar'];

    // Cek total transaksi
    $tr = $conn->query("SELECT total_harga FROM transaksi WHERE id=$id_transaksi")->fetch_assoc();
    $kembalian = $jumlah_bayar - $tr['total_harga'];

    $stmt = $conn->prepare("INSERT INTO pembayaran (id_transaksi, jumlah_bayar, kembalian, metode_bayar, tanggal_bayar) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiis", $id_transaksi, $jumlah_bayar, $kembalian, $metode_bayar);
    $stmt->execute();

    // Update status transaksi jadi selesai
    $conn->query("UPDATE transaksi SET status='selesai' WHERE id=$id_transaksi");
    $pesan = ['sukses', 'Pembayaran berhasil dicatat! Kembalian: ' . rupiah($kembalian)];
}

// EDIT PEMBAYARAN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_bayar'])) {
    $id_pembayaran = (int)$_POST['id_pembayaran'];
    $jumlah_bayar  = (int)$_POST['jumlah_bayar_edit'];
    $metode_bayar  = $_POST['metode_bayar_edit'];

    $pb = $conn->query("SELECT id_transaksi FROM pembayaran WHERE id=$id_pembayaran")->fetch_assoc();
    $tr = $conn->query("SELECT total_harga FROM transaksi WHERE id=" . $pb['id_transaksi'])->fetch_assoc();
    $kembalian = $jumlah_bayar - $tr['total_harga'];

    $stmt = $conn->prepare("UPDATE pembayaran SET jumlah_bayar=?, kembalian=?, metode_bayar=? WHERE id=?");
    $stmt->bind_param("iisi", $jumlah_bayar, $kembalian, $metode_bayar, $id_pembayaran);
    $stmt->execute();
    $pesan = ['sukses', 'Pembayaran berhasil diperbarui!'];
}

// Transaksi yang belum dibayar
$belum_bayar = $conn->query("
    SELECT t.*, p.nama AS nama_pelanggan, pk.nama_paket
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id
    JOIN paket pk ON t.id_paket = pk.id
    LEFT JOIN pembayaran pb ON t.id = pb.id_transaksi
    WHERE pb.id IS NULL AND t.status != 'batal'
    ORDER BY t.tanggal_masuk DESC
");

// Riwayat pembayaran
$riwayat = $conn->query("
    SELECT pb.*, t.no_order, t.total_harga, p.nama AS nama_pelanggan
    FROM pembayaran pb
    JOIN transaksi t ON pb.id_transaksi = t.id
    JOIN pelanggan p ON t.id_pelanggan = p.id
    ORDER BY pb.tanggal_bayar DESC
    LIMIT 20
");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-credit-card me-2 text-primary"></i>Pembayaran</h4>

    <?php if ($pesan): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= $pesan[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Pembayaran -->
        <div class="col-lg-4">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Proses Pembayaran</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilih Transaksi (Belum Bayar)</label>
                            <select name="id_transaksi" class="form-select" id="selectTransaksi" required>
                                <option value="">-- Pilih No. Order --</option>
                                <?php while ($tr = $belum_bayar->fetch_assoc()): ?>
                                    <option value="<?= $tr['id'] ?>" data-total="<?= $tr['total_harga'] ?>">
                                        <?= $tr['no_order'] ?> - <?= htmlspecialchars($tr['nama_pelanggan']) ?> (<?= rupiah($tr['total_harga']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Total Tagihan</label>
                            <div class="form-control bg-light fw-bold text-danger" id="totalTagihan">Rp 0</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jumlah Bayar</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="jumlah_bayar" id="inputBayar" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kembalian</label>
                            <div class="form-control bg-light fw-bold text-success" id="kembalian">Rp 0</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Metode Pembayaran</label>
                            <select name="metode_bayar" class="form-select" required>
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle me-2"></i>Bayar Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Riwayat Pembayaran -->
        <div class="col-lg-8">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Riwayat Pembayaran</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No. Order</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Bayar</th>
                                    <th>Kembalian</th>
                                    <th>Metode</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $riwayat->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-semibold text-primary"><?= $row['no_order'] ?></td>
                                    <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                    <td><?= rupiah($row['total_harga']) ?></td>
                                    <td><?= rupiah($row['jumlah_bayar']) ?></td>
                                    <td class="text-success"><?= rupiah($row['kembalian']) ?></td>
                                    <td><span class="badge bg-info text-dark"><?= ucfirst($row['metode_bayar']) ?></span></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['tanggal_bayar'])) ?></td>
                                    <td>
                                        <a href="nota.php?id=<?= $row['id_transaksi'] ?>" target="_blank" class="btn btn-sm btn-outline-info me-1">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEditBayar<?= $row['id'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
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

<?php
$riwayat->data_seek(0);
while ($row = $riwayat->fetch_assoc()):
?>
<div class="modal fade" id="modalEditBayar<?= $row['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pembayaran - <?= $row['no_order'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_pembayaran" value="<?= $row['id'] ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Total Tagihan</label>
                        <div class="form-control bg-light fw-bold"><?= rupiah($row['total_harga']) ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jumlah Bayar</label>
                        <input type="number" name="jumlah_bayar_edit" class="form-control"
                            value="<?= $row['jumlah_bayar'] ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Metode Pembayaran</label>
                        <select name="metode_bayar_edit" class="form-select" required>
                            <option value="tunai" <?= $row['metode_bayar']=='tunai' ? 'selected' : '' ?>>Tunai</option>
                            <option value="transfer" <?= $row['metode_bayar']=='transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                            <option value="qris" <?= $row['metode_bayar']=='qris' ? 'selected' : '' ?>>QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_bayar" class="btn btn-warning">
                        <i class="bi bi-save me-1"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endwhile; ?>

<script>
const selectTransaksi = document.getElementById('selectTransaksi');
const inputBayar = document.getElementById('inputBayar');

function updateForm() {
    const total = parseInt(selectTransaksi.selectedOptions[0]?.dataset.total) || 0;
    document.getElementById('totalTagihan').textContent = 'Rp ' + total.toLocaleString('id-ID');
    hitungKembalian(total);
}

function hitungKembalian(total) {
    const bayar = parseInt(inputBayar.value) || 0;
    const kembali = bayar - total;
    const el = document.getElementById('kembalian');
    el.textContent = 'Rp ' + Math.max(0, kembali).toLocaleString('id-ID');
    el.className = 'form-control bg-light fw-bold ' + (kembali >= 0 ? 'text-success' : 'text-danger');
}

selectTransaksi.addEventListener('change', updateForm);
inputBayar.addEventListener('input', function() {
    const total = parseInt(selectTransaksi.selectedOptions[0]?.dataset.total) || 0;
    hitungKembalian(total);
});
</script>

<?php include '../includes/footer.php'; ?>
