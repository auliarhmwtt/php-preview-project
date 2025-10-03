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
    }
    .header-title {
      text-align: center;
      margin: 25px 0;
      font-weight: bold;
      color: #064420;
    }
    .nav-link {
      color: #fff !important;
      font-weight: 500;
    }
    .nav-link:hover {
      text-decoration: underline;
    }
    .search-input {
      width: 200px;
    }
  </style>
</head>
<body>
  <!-- Header -->
  <nav class="navbar">
    <div class="container-fluid d-flex align-items-center">
      <!-- Logo kiri -->
      <a class="navbar-brand" href="#">
        <img src="image/mpmlogoo.png" alt="Logo">
      </a>

      <!-- Judul tengah -->
      <div class="navbar-title">
        ABSENSI KARYAWAN
      </div>
      
      <!-- Menu kanan -->
      <div>
        <a href="rekapan.php" class="nav-link d-inline-flex align-items-center">
          <i class="bi bi-clipboard-data me-1"></i> Rekapan Absensi
        </a>
      </div>
    </div>
  </nav>

  <!-- Content Wrapper -->
  <div class="container my-4">
