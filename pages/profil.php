<?php
require_once '../includes/config.php';
cekLogin();

$pesan = '';
$user = $conn->query("SELECT * FROM users WHERE id=" . $_SESSION['user_id'])->fetch_assoc();

// UPDATE PROFIL
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profil'])) {
    $nama  = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $stmt  = $conn->prepare("UPDATE users SET nama=?, email=? WHERE id=?");
    $stmt->bind_param("ssi", $nama, $email, $_SESSION['user_id']);
    $stmt->execute();
    $_SESSION['nama'] = $nama;
    $pesan = ['sukses', 'Profil berhasil diperbarui!'];
    $user = $conn->query("SELECT * FROM users WHERE id=" . $_SESSION['user_id'])->fetch_assoc();
}

// GANTI PASSWORD
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ganti_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi    = $_POST['konfirmasi'];

    if ($password_lama !== $user['password']) {
        $pesan = ['danger', 'Password lama tidak sesuai!'];
    } elseif ($password_baru !== $konfirmasi) {
        $pesan = ['danger', 'Konfirmasi password tidak cocok!'];
    } else {
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $password_baru, $_SESSION['user_id']);
        $stmt->execute();
        $pesan = ['sukses', 'Password berhasil diperbarui!'];
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <h4 class="fw-bold mb-4"><i class="bi bi-person me-2 text-primary"></i>Profil Pengguna</h4>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $pesan[0]=='sukses' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?= $pesan[1] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Update Profil -->
        <div class="col-lg-6">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person-circle me-2"></i>Informasi Akun</h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="display-3 text-primary"><i class="bi bi-person-circle"></i></div>
                        <h5 class="fw-bold mt-2"><?= htmlspecialchars($user['nama']) ?></h5>
                        <span class="badge bg-primary"><?= ucfirst($user['role']) ?></span>
                    </div>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                            <div class="form-text">Username tidak dapat diubah.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                        </div>
                        <button type="submit" name="update_profil" class="btn btn-primary w-100">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Ganti Password -->
        <div class="col-lg-6">
            <div class="card table-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock me-2"></i>Ganti Password</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Konfirmasi Password Baru</label>
                            <input type="password" name="konfirmasi" class="form-control" required>
                        </div>
                        <button type="submit" name="ganti_password" class="btn btn-warning w-100">
                            <i class="bi bi-key me-2"></i>Ganti Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>