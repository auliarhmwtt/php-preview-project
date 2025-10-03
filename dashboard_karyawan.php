<?php
$conn = new mysqli("localhost", "root", "", "db_absensisimple");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$search = isset($_GET['search']) ? trim($_GET['search']) : "";

$sql = "SELECT * FROM karyawan";
if ($search !== "") {
    $sql .= " WHERE LOWER(nama) LIKE LOWER(?) OR LOWER(nrk) LIKE LOWER(?)";
}
$sql .= " ORDER BY nama ASC";

$stmt = $conn->prepare($sql);

if ($search !== "") {
    $like = "%{$search}%";
    $stmt->bind_param("ss", $like, $like);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Absensi Karyawan - JACCS MPM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
body {
    background: #f8f9fa;
    font-family: 'Segoe UI', sans-serif;
}
.navbar {
    background: #08315cff;
    padding: 0.5rem 1rem;
}
.navbar-brand {
    color: #fff !important;
    font-weight: bold;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
}
.navbar-brand img {
    height: 50px;
    margin-right: 10px;
}
.navbar-title {
    flex: 1;
    text-align: center;
    color: #fff;
    font-size: 1.4rem;
    font-weight: 600;
    display: flex;
    align-items: center;
}
.nav-link {
    color: #fff !important;
    font-weight: 500;
}
.nav-link:hover {
    text-decoration: underline;
}
.card-karyawan {
    border-radius: 12px;
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: pointer;
}
.card-karyawan:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 8px 18px rgba(0,0,0,0.25);
}
.card-karyawan .card-body {
    text-align: center;
}
.card-karyawan h5 {
    margin-bottom: 5px;
    font-weight: 600;
    color: #08315cff;
}
.card-karyawan p {
    margin-bottom: 8px;
    color: #555;
    font-size: 0.9rem;
}
.search-bar {
    max-width: 400px;
}
</style>
</head>
<body>

<!-- Header -->
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid align-items-center">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <img src="image/mpmlogoo.png" alt="Logo">
        </a>

        <div class="navbar-title d-flex align-items-center">
            ABSENSI KARYAWAN
        </div>

        <div class="d-flex align-items-center">
            <!-- Search Bar -->
            <form method="get" class="d-flex me-3 search-bar">
                <input type="text" name="search" class="form-control form-control-sm"
                       placeholder="Cari nama atau NRK" value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-light ms-2" type="submit">
                    <i class="bi bi-search"></i>
                </button>
            </form>

            <a href="rekapan.php" class="nav-link d-flex align-items-center">
                <i class="bi bi-clipboard-data me-1"></i> Rekapan Absensi
            </a>
        </div>
    </div>
</nav>

<!-- Konten -->
<div class="container mt-4">
    <h2 class="text-center mb-4 fw-bold" style="color:#08315cff;">Daftar Karyawan</h2>

    <?php if ($search !== ""): ?>
        <p class="text-center">Hasil pencarian untuk: "<strong><?= htmlspecialchars($search) ?></strong>"</p>
    <?php endif; ?>

    <div class="row g-4">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="col-md-4 col-sm-6">
                    <a href="absen.php?id=<?= $row['id_karyawan']; ?>" style="text-decoration:none; color:inherit;">
                        <div class="card card-karyawan h-100">
                            <div class="card-body">
                                <h5><?= htmlspecialchars($row['nama']); ?></h5>
                                <p><?= htmlspecialchars($row['jabatan']); ?></p>
                                <span class="badge bg-dark">NRK: <?= htmlspecialchars($row['nrk']); ?></span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center">
                <p>Tidak ada karyawan ditemukan.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Footer -->
<footer class="text-white mt-4 w-100" style="background-color:#08315cff;">
    <div class="container py-4">
        <div class="row gy-4">
            <div class="col-md-4">
                <h5 class="fw-bold border-bottom pb-2 mb-3">
                    <i class="bi bi-building me-2"></i>JACCS MPM
                </h5>
                <p>Perusahaan pembiayaan yang menyediakan layanan keuangan modern, cepat, dan terpercaya.</p>
            </div>
            <div class="col-md-4">
                <h5 class="fw-bold border-bottom pb-2 mb-3">
                    <i class="bi bi-telephone me-2"></i>Kontak
                </h5>
                <p><i class="bi bi-geo-alt me-2"></i>Jl. Mojopahit No.349b, Mojokerto, Jawa Timur</p>
                <p><i class="bi bi-envelope me-2"></i>pelanggan@jaccs-mpmfinance.com</p>
                <p><i class="bi bi-phone me-2"></i>: (0321) 330559 </p>
            </div>
            <div class="col-md-4">
                <h5 class="fw-bold border-bottom pb-2 mb-3">
                    <i class="bi bi-clock-history me-2"></i>Web Absensi
                </h5>
                <p>Aplikasi absensi online untuk mencatat kehadiran karyawan secara cepat dan efisien.</p>
            </div>
        </div>
    </div>
    <div class="text-center p-3" style="background-color: rgba(0,0,0,0.3);">
        &copy; <?= date("Y"); ?> JACCS MPM - All Rights Reserved.
    </div>
</footer>

</body>
</html>
