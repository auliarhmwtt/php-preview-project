<?php
$conn = new mysqli("localhost", "root", "", "db_absensisimple");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=rekapan_absensi_{$bulan}_{$tahun}.xls");

echo "<table border='1'>
<tr>
  <th>No</th>
  <th>Nama</th>
  <th>Tanggal</th>
  <th>Jam Masuk</th>
  <th>Jam Pulang</th>
  <th>Terlambat</th>
</tr>";

$sql = "SELECT  a.tanggal, a.jam_masuk, a.jam_pulang, a.terlambat, k.nama
        FROM absensi a
        JOIN karyawan k ON a.id_karyawan = k.id_karyawan
        WHERE MONTH(a.tanggal)='$bulan' AND YEAR(a.tanggal)='$tahun'
        ORDER BY a.id_absensi ASC";

$result = $conn->query($sql);

$no = 1;
while ($row = $result->fetch_assoc()) {
    echo "<tr>
      <td>{$no}</td>
      <td>{$row['nama']}</td>
      <td>{$row['tanggal']}</td>
      <td>{$row['jam_masuk']}</td>
      <td>{$row['jam_pulang']}</td>
      <td>{$row['terlambat']}</td>
    </tr>";
    $no++;
}
echo "</table>";
