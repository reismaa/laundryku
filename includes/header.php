<?php
// Tentukan halaman aktif
$halaman_aktif = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LaundryKu - <?= ucfirst($halaman_aktif) ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-droplet-half me-2"></i>LaundryKu
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= $_SESSION['nama'] ?? 'Admin' ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="d-flex">

    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar bg-dark text-white">
        <div class="sidebar-sticky pt-3">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'pelanggan' ? 'active' : '' ?>" href="pelanggan.php">
                        <i class="bi bi-people me-2"></i>Pelanggan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'paket' ? 'active' : '' ?>" href="paket.php">
                        <i class="bi bi-box-seam me-2"></i>Paket
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'transaksi' ? 'active' : '' ?>" href="transaksi.php">
                        <i class="bi bi-receipt me-2"></i>Transaksi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'pembayaran' ? 'active' : '' ?>" href="pembayaran.php">
                        <i class="bi bi-credit-card me-2"></i>Pembayaran
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'laporan' ? 'active' : '' ?>" href="laporan.php">
                        <i class="bi bi-bar-chart-line me-2"></i>Laporan
                    </a>
                </li>
                <hr class="text-secondary">
                <li class="nav-item">
                    <a class="nav-link <?= $halaman_aktif == 'profil' ? 'active' : '' ?>" href="profil.php">
                        <i class="bi bi-person me-2"></i>Profil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="../logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="main-content flex-grow-1">
