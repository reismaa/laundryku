<?php
require_once '../includes/config.php';
cekLogin();

$bulan  = $_GET['bulan'] ?? date('m');
$tahun  = $_GET['tahun'] ?? date('Y');

// Statistik bulan terpilih
$stat = $conn->query("
    SELECT
        COUNT(t.id) AS total_transaksi,
        SUM(t.berat) AS total_berat,
        SUM(pb.jumlah_bayar) AS total_pendapatan,
        COUNT(DISTINCT t.id_pelanggan) AS total_pelanggan
    FROM transaksi t
    LEFT JOIN pembayaran pb ON t.id = pb.id_transaksi
    WHERE MONTH(t.tanggal_masuk)='$bulan' AND YEAR(t.tanggal_masuk)='$tahun'
")->fetch_assoc();

// Laporan per paket
$per_paket = $conn->query("
    SELECT pk.nama_paket, COUNT(t.id) AS jumlah, SUM(t.berat) AS total_berat, SUM(t.total_harga) AS total
    FROM transaksi t
    JOIN paket pk ON t.id_paket = pk.id
    WHERE MONTH(t.tanggal_masuk)='$bulan' AND YEAR(t.tanggal_masuk)='$tahun'
    GROUP BY pk.id
");

// Detail transaksi bulan ini
$detail = $conn->query("
    SELECT t.*, p.nama AS nama_pelanggan, pk.nama_paket,
           IF(pb.id IS NOT NULL, 'Lunas', 'Belum') AS status_bayar
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id
    JOIN paket pk ON t.id_paket = pk.id
    LEFT JOIN pembayaran pb ON t.id = pb.id_transaksi
    WHERE MONTH(t.tanggal_masuk)='$bulan' AND YEAR(t.tanggal_masuk)='$tahun'
    ORDER BY t.tanggal_masuk DESC
");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Laporan</h4>

    <!-- Filter Bulan/Tahun -->
    <div class="card table-card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php for ($b = 1; $b <= 12; $b++): ?>
                            <option value="<?= str_pad($b,2,'0',STR_PAD_LEFT) ?>"
                                <?= $b == $bulan ? 'selected' : '' ?>>
                                <?= date('F', mktime(0,0,0,$b,1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tahun</label>
                    <select name="tahun" class="form-select">
                        <?php for ($y = date('Y'); $y >= date('Y')-3; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card text-center">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Transaksi</div>
                    <div class="fs-3 fw-bold text-primary"><?= $stat['total_transaksi'] ?? 0 ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card text-center">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Berat</div>
                    <div class="fs-3 fw-bold text-warning"><?= number_format($stat['total_berat'] ?? 0, 1) ?> kg</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card text-center">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Pelanggan</div>
                    <div class="fs-3 fw-bold text-info"><?= $stat['total_pelanggan'] ?? 0 ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card text-center">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Pendapatan</div>
                    <div class="fs-5 fw-bold text-success"><?= rupiah($stat['total_pendapatan'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Per Paket -->
        <div class="col-lg-4">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">Laporan Per Paket</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Paket</th>
                                <th>Order</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $per_paket->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_paket']) ?></td>
                                <td><?= $row['jumlah'] ?>x</td>
                                <td class="fw-semibold"><?= rupiah($row['total']) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Detail Transaksi -->
        <div class="col-lg-8">
            <div class="card table-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold mb-0">Detail Transaksi</h6>
                    <a href="?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&cetak=1" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                        <i class="bi bi-printer me-1"></i>Cetak
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No. Order</th>
                                    <th>Pelanggan</th>
                                    <th>Paket</th>
                                    <th>Total</th>
                                    <th>Bayar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $detail->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-semibold"><?= $row['no_order'] ?></td>
                                    <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_paket']) ?></td>
                                    <td><?= rupiah($row['total_harga']) ?></td>
                                    <td>
                                        <span class="badge <?= $row['status_bayar']=='Lunas' ? 'badge-lunas' : 'badge-belum' ?>">
                                            <?= $row['status_bayar'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $badge = ['proses'=>'badge-proses','selesai'=>'badge-selesai','diambil'=>'badge-diambil','batal'=>'badge-batal'];
                                        $kelas = $badge[$row['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $kelas ?>"><?= ucfirst($row['status']) ?></span>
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
