<?php
require_once '../includes/config.php';
cekLogin();

$id = (int)($_GET['id'] ?? 0);

$data = $conn->query("
    SELECT t.*, p.nama AS nama_pelanggan, p.telepon, p.alamat,
           pk.nama_paket, pk.harga_per_kg,
           pb.jumlah_bayar, pb.kembalian, pb.metode_bayar, pb.tanggal_bayar,
           u.nama AS nama_kasir
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id
    JOIN paket pk ON t.id_paket = pk.id
    LEFT JOIN pembayaran pb ON t.id = pb.id_transaksi
    LEFT JOIN users u ON t.id_user = u.id
    WHERE t.id = $id
")->fetch_assoc();

if (!$data) {
    die("Transaksi tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota - <?= $data['no_order'] ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Courier New', monospace; }
        body {
            background: #f1f1f1;
            display: flex;
            justify-content: center;
            padding: 30px 0;
        }
        .nota {
            width: 320px;
            background: #fff;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
        }
        .nota h2 {
            text-align: center;
            font-size: 1.1rem;
            letter-spacing: 1px;
        }
        .nota .sub {
            text-align: center;
            font-size: 0.75rem;
            color: #555;
            margin-bottom: 10px;
        }
        hr {
            border: none;
            border-top: 1px dashed #999;
            margin: 10px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            margin-bottom: 4px;
        }
        .total-row {
            font-weight: bold;
            font-size: 0.95rem;
        }
        .footer-note {
            text-align: center;
            font-size: 0.75rem;
            margin-top: 15px;
            color: #555;
        }
        .btn-print {
            display: block;
            width: 320px;
            margin: 15px auto 0;
            padding: 10px;
            background: #0d6efd;
            color: #fff;
            text-align: center;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            cursor: pointer;
        }
        @media print {
            .btn-print { display: none; }
            body { background: #fff; padding: 0; }
            .nota { box-shadow: none; }
        }
    </style>
</head>
<body>

<div>
    <div class="nota">
        <h2>LAUNDRYKU</h2>
        <div class="sub">Jl. Aksara Indah No. 123<br>Telp: 0812-3456-7890</div>
        <hr>
        <div class="row"><span>No. Order</span><span><?= $data['no_order'] ?></span></div>
        <div class="row"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($data['tanggal_masuk'])) ?></span></div>
        <div class="row"><span>Kasir</span><span><?= htmlspecialchars($data['nama_kasir'] ?? '-') ?></span></div>
        <div class="row"><span>Pelanggan</span><span><?= htmlspecialchars($data['nama_pelanggan']) ?></span></div>
        <?php if ($data['telepon']): ?>
        <div class="row"><span>Telepon</span><span><?= htmlspecialchars($data['telepon']) ?></span></div>
        <?php endif; ?>
        <hr>
        <div class="row"><span><?= htmlspecialchars($data['nama_paket']) ?></span><span><?= rupiah($data['harga_per_kg']) ?>/kg</span></div>
        <div class="row"><span>Berat</span><span><?= $data['berat'] ?> kg</span></div>
        <hr>
        <div class="row total-row"><span>TOTAL</span><span><?= rupiah($data['total_harga']) ?></span></div>

        <?php if ($data['jumlah_bayar']): ?>
        <hr>
        <div class="row"><span>Bayar (<?= ucfirst($data['metode_bayar']) ?>)</span><span><?= rupiah($data['jumlah_bayar']) ?></span></div>
        <div class="row"><span>Kembalian</span><span><?= rupiah($data['kembalian']) ?></span></div>
        <?php else: ?>
        <hr>
        <div class="row" style="color:#dc3545; font-weight:bold;"><span>STATUS</span><span>BELUM BAYAR</span></div>
        <?php endif; ?>

        <hr>
        <div class="footer-note">
            Terima kasih telah menggunakan jasa kami!<br>
            Status: <?= ucfirst($data['status']) ?>
        </div>
    </div>

    <button class="btn-print" onclick="window.print()">🖨️ Cetak Nota</button>
</div>

</body>
</html>