<?php
require_once '../includes/config.php';
cekLogin();

// Ambil data statistik
$total_pelanggan  = $conn->query("SELECT COUNT(*) as total FROM pelanggan")->fetch_assoc()['total'];
$total_transaksi  = $conn->query("SELECT COUNT(*) as total FROM transaksi")->fetch_assoc()['total'];
$transaksi_proses = $conn->query("SELECT COUNT(*) as total FROM transaksi WHERE status='proses'")->fetch_assoc()['total'];
$result = $conn->query("SELECT SUM(jumlah_bayar) as total FROM pembayaran WHERE MONTH(tanggal_bayar)=MONTH(NOW()) AND YEAR(tanggal_bayar)=YEAR(NOW())");
$pendapatan_bulan = $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;

// Transaksi terbaru
$transaksi_terbaru = $conn->query("
    SELECT t.*, p.nama AS nama_pelanggan, pk.nama_paket
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id
    JOIN paket pk ON t.id_paket = pk.id
    ORDER BY t.tanggal_masuk DESC
    LIMIT 5
");

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard</h4>

    <!-- Banner Selamat Datang -->
    <div class="card mb-4 border-0 overflow-hidden" style="min-height: 180px; background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('../assets/laundry.jpg') center/cover no-repeat;">
        <div class="card-body d-flex flex-column justify-content-center text-white p-4">
            <h2 class="fw-bold mb-2" style="font-size: 2rem;">
                👋 Halo, Selamat Datang <?= htmlspecialchars($_SESSION['nama']) ?>!
            </h2>
            <p class="mb-3" style="max-width: 600px;">
                Selamat datang di LaundryKu. Gunakan menu yang tersedia untuk mengelola data pelanggan, paket laundry, transaksi, pembayaran, dan laporan.
            </p>
            <div>
                <a href="pelanggan.php" class="btn btn-light fw-semibold">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Pelanggan
                </a>
            </div>
        </div>
    </div>

    <!-- Kartu Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Pelanggan</div>
                        <div class="fs-4 fw-bold"><?= $total_pelanggan ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Transaksi</div>
                        <div class="fs-4 fw-bold"><?= $total_transaksi ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Sedang Diproses</div>
                        <div class="fs-4 fw-bold"><?= $transaksi_proses ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card stat-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Pendapatan Bulan Ini</div>
                        <div class="fs-5 fw-bold"><?= rupiah($pendapatan_bulan) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Transaksi Terbaru -->
    <div class="card table-card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h6 class="fw-bold mb-0">Transaksi Terbaru</h6>
            <a href="transaksi.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Paket</th>
                            <th>Berat</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $transaksi_terbaru->fetch_assoc()): ?>
                        <tr>
                            <td class="fw-semibold"><?= $row['no_order'] ?></td>
                            <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                            <td><?= htmlspecialchars($row['nama_paket']) ?></td>
                            <td><?= $row['berat'] ?> kg</td>
                            <td><?= rupiah($row['total_harga']) ?></td>
                            <td>
                                <?php
                                $badge = ['proses'=>'badge-proses','selesai'=>'badge-selesai','diambil'=>'badge-diambil','batal'=>'badge-batal'];
                                $kelas = $badge[$row['status']] ?? 'bg-secondary';
                                ?>
                                <span class="badge <?= $kelas ?>"><?= ucfirst($row['status']) ?></span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal_masuk'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
