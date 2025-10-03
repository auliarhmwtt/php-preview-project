<?php 
include 'header.php';
$conn = new mysqli("localhost", "root", "", "db_absensisimple");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil Bulan & Tahun dari GET
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Ambil Data Absensi Detail (untuk tabel)
$sql = "SELECT a.id_karyawan, k.nama, a.tanggal, a.jam_masuk, a.jam_pulang, a.terlambat
        FROM absensi a
        JOIN karyawan k ON a.id_karyawan = k.id_karyawan
        WHERE MONTH(a.tanggal) = '$bulan' 
          AND YEAR(a.tanggal) = '$tahun'
        ORDER BY a.tanggal ASC";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $row['terlambat_format'] = ($row['terlambat'] !== null && $row['terlambat'] !== '') ? $row['terlambat'] : "-";
    $data[] = $row;
}

// Ambil Data Rekap Kategori per Bulan (untuk grafik)
$sql2 = "
    SELECT MONTH(tanggal) AS bulan,
        SUM(CASE WHEN terlambat = 0 THEN 1 ELSE 0 END) AS sangat_baik,
        SUM(CASE WHEN terlambat > 0 AND terlambat <= 10 THEN 1 ELSE 0 END) AS baik,
        SUM(CASE WHEN terlambat > 10 AND terlambat <= 30 THEN 1 ELSE 0 END) AS cukup_baik,
        SUM(CASE WHEN terlambat > 30 AND terlambat <= 60 THEN 1 ELSE 0 END) AS kurang_baik,
        SUM(CASE WHEN terlambat > 60 THEN 1 ELSE 0 END) AS buruk
    FROM absensi
    WHERE YEAR(tanggal) = '$tahun'
    GROUP BY MONTH(tanggal)
    ORDER BY bulan ASC
";
$result2 = $conn->query($sql2);

$labels = [];
$kategori = [
    "Sangat Baik" => [],
    "Baik" => [],
    "Cukup Baik" => [],
    "Kurang Baik" => [],
    "Buruk" => []
];

while ($row = $result2->fetch_assoc()) {
    $labels[] = date('F', mktime(0, 0, 0, $row['bulan'], 10));
    $kategori["Sangat Baik"][] = (int)$row['sangat_baik'];
    $kategori["Baik"][] = (int)$row['baik'];
    $kategori["Cukup Baik"][] = (int)$row['cukup_baik'];
    $kategori["Kurang Baik"][] = (int)$row['kurang_baik'];
    $kategori["Buruk"][] = (int)$row['buruk'];
}
?>

<div class="container my-4">
  <h2 class="text-center mb-4">Rekapan Absensi Bulan <?= $bulan . '-' . $tahun ?></h2>

  <!-- Filter Bulan & Tahun -->
  <form method="get" class="row g-3 mb-3">
    <div class="col-md-3">
      <label>Bulan</label>
      <select name="bulan" class="form-select">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= ($bulan == $m ? 'selected' : '') ?>>
            <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
          </option>
        <?php endfor; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label>Tahun</label>
      <input type="number" name="tahun" value="<?= $tahun ?>" class="form-control">
    </div>

    <div class="col-md-6 d-flex align-items-end gap-2">
      <button type="submit" class="btn btn-primary">Tampilkan</button>
      <a href="export_pdf.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-danger">Export PDF</a>
      <a href="export_excel.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-success">Export Excel</a>
      <a href="dashboard_karyawan.php" class="btn btn-secondary">Kembali</a>
    </div>
  </form>

  <!-- Tabel Rekapan -->
  <div class="card mb-4 p-3">
    <h5>Data Absensi Bulan <?= date('F', mktime(0, 0, 0, $bulan, 10)) ?> <?= $tahun ?></h5>
    <table class="table table-striped table-bordered mt-2">
      <thead class="table-dark text-center">
        <tr>
          <th>ID Karyawan</th>
          <th>Nama</th>
          <th>Tanggal</th>
          <th>Jam Masuk</th>
          <th>Jam Pulang</th>
          <th>Terlambat (menit)</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($data)): ?>
          <?php foreach ($data as $row): ?>
          <tr>
            <td class="text-center"><?= htmlspecialchars($row['id_karyawan']) ?></td>
            <td><?= htmlspecialchars($row['nama']) ?></td>
            <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
            <td><?= $row['jam_masuk'] ?: '-' ?></td>
            <td><?= $row['jam_pulang'] ?: '-' ?></td>
            <td class="text-center"><?= $row['terlambat_format'] ?></td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center">Tidak ada data</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Grafik Absensi -->
  <div class="card p-3">
    <h5>Grafik Rekapitulasi Absensi Pegawai (<?= $tahun ?>)</h5>
    <canvas id="grafikAbsensi"></canvas>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('grafikAbsensi').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            {
                label: 'Sangat Baik',
                data: <?= json_encode($kategori["Sangat Baik"]) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.9)'
            },
            {
                label: 'Baik',
                data: <?= json_encode($kategori["Baik"]) ?>,
                backgroundColor: 'rgba(144, 238, 144, 0.9)'
            },
            {
                label: 'Cukup Baik',
                data: <?= json_encode($kategori["Cukup Baik"]) ?>,
                backgroundColor: 'rgba(255, 206, 86, 0.9)'
            },
            {
                label: 'Kurang Baik',
                data: <?= json_encode($kategori["Kurang Baik"]) ?>,
                backgroundColor: 'rgba(153, 102, 255, 0.9)'
            },
            {
                label: 'Buruk',
                data: <?= json_encode($kategori["Buruk"]) ?>,
                backgroundColor: 'rgba(255, 99, 132, 0.9)'
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            title: {
                display: true,
                text: 'Rekapitulasi Absensi Pegawai per Bulan'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 5 }
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>
