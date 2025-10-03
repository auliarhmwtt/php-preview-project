<?php
require __DIR__ . '/fpdf/fpdf.php';

$conn = new mysqli("localhost", "root", "", "db_absensisimple");
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Ambil data absensi
$sql = "SELECT a.id_karyawan, k.nama, a.tanggal, a.jam_masuk, a.jam_pulang, a.terlambat
        FROM absensi a
        JOIN karyawan k ON a.id_karyawan = k.id_karyawan
        WHERE MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ?
        ORDER BY a.tanggal ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $bulan, $tahun);
$stmt->execute();
$result = $stmt->get_result();

// ----- PDF class dengan header/footer -----
class PDF extends FPDF {
    public $bulan_label = '';
    public $tahun = '';

    function Header() {
        // logo (hapus jika tidak ada file)
        $logo = __DIR__ . '/image/mpmlogoo.png';
        if (file_exists($logo)) {
            $this->Image($logo,10,6,28);
        }
        $this->SetFont('Arial','B',14);
        $this->Cell(0,8,'Rekapan Absensi Bulan ' . $this->bulan_label . ' ' . $this->tahun,0,1,'C');
        $this->Ln(4);

        // header tabel
        $this->SetFont('Arial','B',10);
        $w = [20, 60, 30, 30, 30]; // lebar kolom
        $this->Cell($w[0],8,'ID Karyawan',1,0,'C');
        $this->Cell($w[1],8,'Nama',1,0,'C');
        $this->Cell($w[2],8,'Tanggal',1,0,'C');
        $this->Cell($w[3],8,'Jam Masuk',1,0,'C');
        $this->Cell($w[4],8,'Jam Pulang',1,1,'C');
        $this->SetFont('Arial','',10);
    }

    function Footer() {
        $this->SetY(-12);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,8,'Page '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

// buat PDF
$pdf = new PDF('P','mm','A4');
$pdf->bulan_label = date('F', mktime(0,0,0,(int)$bulan,10));
$pdf->tahun = $tahun;
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','',10);

// isi tabel
$w = [20, 60, 30, 30, 30];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // jika hampir habis di halaman, tambah halaman otomatis
        if ($pdf->GetY() > 260) {
            $pdf->AddPage();
        }
        $pdf->Cell($w[0],7,$row['id_karyawan'],1,0,'C');
        $pdf->Cell($w[1],7,substr($row['nama'],0,40),1,0,'L');
        $pdf->Cell($w[2],7,date('d-m-Y', strtotime($row['tanggal'])),1,0,'C');
        $pdf->Cell($w[3],7,($row['jam_masuk'] ?: '-'),1,0,'C');
        $pdf->Cell($w[4],7,($row['jam_pulang'] ?: '-'),1,1,'C');
    }
} else {
    $pdf->Cell(array_sum($w),7,'Tidak ada data',1,1,'C');
}

$stmt->close();
$pdf->Output('I','rekap_absensi_'.$bulan.'_'.$tahun.'.pdf');
exit;
