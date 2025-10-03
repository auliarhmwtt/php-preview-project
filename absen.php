<?php
include 'header.php';

$conn = new mysqli("localhost", "root", "", "db_absensisimple");
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }
date_default_timezone_set("Asia/Jakarta");

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) { header("Location: dashboard_karyawan.php"); exit; }

// Ambil data karyawan
$res = $conn->query("SELECT id_karyawan, nama, jabatan, nrk FROM karyawan WHERE id_karyawan=$id");
$karyawan = ($res && $res->num_rows) ? $res->fetch_assoc() : null;
if (!$karyawan) {
    echo "<p>Karyawan tidak ditemukan. <a href='dashboard_karyawan.php'>Kembali</a></p>";
    include 'footer.php';
    exit;
}

$msg = isset($_GET['msg']) ? trim($_GET['msg']) : '';

// Default bulan & tahun sekarang
$bulan = $_GET['bulan'] ?? date("m");
$tahun = $_GET['tahun'] ?? date("Y");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = date("Y-m-d");
    $jam_sekarang = date("H:i:s");
    $jam_standar = "08:30:00";
    $terlambat_text = "-";

    if (isset($_POST['absen_masuk'])) {
        $cek = $conn->query("SELECT id_absensi FROM absensi WHERE id_karyawan=$id AND tanggal='$tanggal'");
        if ($cek->num_rows == 0) {
            if ($jam_sekarang > $jam_standar) {
                $datetime1 = new DateTime($jam_standar);
                $datetime2 = new DateTime($jam_sekarang);
                $interval = $datetime2->diff($datetime1);
                $menit = ($interval->h * 60) + $interval->i;

                $jam = floor($menit / 60);
                $mnt = $menit % 60;

                if ($jam > 0 && $mnt > 0) $terlambat_text = "$jam jam $mnt menit";
                elseif ($jam > 0) $terlambat_text = "$jam jam";
                else $terlambat_text = "$mnt menit";
            }

            $stmt = $conn->prepare("INSERT INTO absensi (id_karyawan,tanggal,jam_masuk,terlambat) VALUES(?,?,?,?)");
            $stmt->bind_param("isss", $id, $tanggal, $jam_sekarang, $terlambat_text);
            $stmt->execute();
            $stmt->close();

            $msg = $terlambat_text != "-" ? "Absen masuk tercatat $jam_sekarang (Terlambat $terlambat_text)" : "Absen masuk tercatat $jam_sekarang";
        } else {
            $msg = "Sudah absen masuk";
        }
    }

    if (isset($_POST['absen_pulang'])) {
        $cek = $conn->query("SELECT id_absensi,jam_pulang FROM absensi WHERE id_karyawan=$id AND tanggal='$tanggal'");
        if ($cek->num_rows) {
            $row = $cek->fetch_assoc();
            if (empty($row['jam_pulang'])) {
                $id_abs = $row['id_absensi'];
                $stmt = $conn->prepare("UPDATE absensi SET jam_pulang=? WHERE id_absensi=?");
                $stmt->bind_param("si", $jam_sekarang, $id_abs);
                $stmt->execute();
                $stmt->close();
                $msg = "Absen pulang tercatat $jam_sekarang";
            } else {
                $msg = "Sudah absen pulang";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO absensi (id_karyawan,tanggal,jam_pulang) VALUES(?,?,?)");
            $stmt->bind_param("iss", $id, $tanggal, $jam_sekarang);
            $stmt->execute();
            $stmt->close();
            $msg = "Absen pulang tercatat $jam_sekarang (tanpa masuk)";
        }
    }

    header("Location: absen.php?id=$id&bulan=$bulan&tahun=$tahun&msg=" . urlencode($msg));
    exit;
}

$today = date("Y-m-d");
$todayRec = $conn->query("SELECT jam_masuk,jam_pulang,terlambat FROM absensi WHERE id_karyawan=$id AND tanggal='$today'")->fetch_assoc();

// Filter bulan & tahun pada riwayat
$hist = $conn->query("SELECT tanggal,jam_masuk,jam_pulang,terlambat 
                      FROM absensi 
                      WHERE id_karyawan=$id 
                      AND MONTH(tanggal) = '$bulan' 
                      AND YEAR(tanggal) = '$tahun'
                      ORDER BY tanggal DESC");
?>

<?php if ($msg): ?>
<div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="container my-4">
    <div class="card card-user p-3 mb-3 mx-auto" style="max-width:700px;">
        <h4><?= htmlspecialchars($karyawan['nama']) ?></h4>
        <div class="text-muted"><?= htmlspecialchars($karyawan['jabatan']) ?> | NRK: <?= htmlspecialchars($karyawan['nrk']) ?></div>
        <hr>
        <form method="post" class="d-flex gap-2 justify-content-center">
            <button type="submit" name="absen_masuk" class="btn btn-primary btn-absen" <?php if ($todayRec && !empty($todayRec['jam_masuk'])) echo 'disabled'; ?>>Absen Masuk</button>
            <button type="submit" name="absen_pulang" class="btn btn-dark btn-absen" <?php if ($todayRec && !empty($todayRec['jam_pulang'])) echo 'disabled'; ?>>Absen Pulang</button>
        </form>
                <a href="dashboard_karyawan.php" class="btn btn-outline-secondary btn-sm mt-2">Kembali</a>
    </div>

    <div class="card p-3 mx-auto" style="max-width:700px;">
        <h6>Riwayat Absensi</h6>

        <!-- Filter Bulan & Tahun -->
        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="col-md-4">
                <select name="bulan" class="form-control">
                    <?php for ($m=1;$m<=12;$m++): ?>
                        <option value="<?= $m ?>" <?= ($bulan==$m?'selected':'') ?>>
                            <?= date('F', mktime(0,0,0,$m,1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4">
                <input type="number" name="tahun" value="<?= $tahun ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-success w-100">Tampilkan</button>
            </div>
        </form>

        <div class="table-responsive" style="padding:10px;">
            <table class="table table-bordered text-center mx-auto" style="max-width:600px;">
                <thead style="background:#28a745;color:#fff">
                    <tr>
                        <th>Tanggal</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($hist && $hist->num_rows): while ($r = $hist->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['tanggal']) ?></td>
                        <td><?= $r['jam_masuk'] ?: '-' ?></td>
                        <td><?= $r['jam_pulang'] ?: '-' ?></td>
                        <td><?= $r['terlambat'] ?: '-' ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="4">Belum ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
