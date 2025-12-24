<?php
$base = "/evaluasi-guru/pages/";

// Cegah session_start() ganda
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Pastikan sudah login
if (!isset($_SESSION['login'])) {
    header("Location: {$base}../login.php");
    exit;
}

// Cegah error jika role belum diset
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>SPK EVALUASI KINERJA GURU SDN KALAPIAN 2</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="assets/img/favicon.png" type="image/png">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
  <style>
    body {
      padding-top: 70px;
      padding-bottom: 56px;
      min-height: 100vh;
      background: #f7fafd;
    }
    .btn-animated {
      transition: transform 0.15s, box-shadow 0.15s;
    }
    .btn-animated:hover, .btn-animated:focus {
      transform: translateY(-2px) scale(1.05);
      box-shadow: 0 4px 12px rgba(0,0,0,0.20);
      z-index: 2;
    }
    .footer {
      z-index: 1040;
    }
    .modal-backdrop {
      z-index: 1040 !important;
    }
    .swal2-container {
      z-index: 2000 !important;
    }
    .modern-navbar {
      background: #fff;
      border-bottom: 1px solid #e9ecef;
    }
    .navbar .navbar-brand span {
      letter-spacing: .5px;
    }
    .modern-link {
      color: #222 !important;
      border-radius: .5rem;
      transition: background .15s, color .15s, box-shadow .15s;
    }
    .modern-link.active,
    .modern-link:hover, .modern-link:focus {
      background: #f0f4ff !important;
      color: #0d6efd !important;
      box-shadow: 0 1px 6px rgba(13,110,253,.08);
      text-decoration: none;
    }
    .dropdown-menu {
      border-radius: .75rem;
      min-width: 175px;
      box-shadow: 0 8px 24px 0 rgba(13,110,253,.07);
    }
    .dropdown-item {
      font-size: 1rem;
      border-radius: .5rem;
      transition: background .12s, color .12s;
    }
    .dropdown-item:hover, .dropdown-item:focus {
      background: #f0f4ff;
      color: #0d6efd;
    }
    .badge.bg-primary.bg-opacity-10 {
      background-color: #e8f0fe !important;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm border-bottom modern-navbar">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="<?= $base ?>dashboard.php">
      <img src="<?= $base ?>../assets/img/logo.png" alt="Logo Sekolah" style="height: 36px; width: 36px;" class="me-2">
      <span class="text-primary">Evaluasi Guru SDN Kalapian 2</span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown"
      aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavDropdown">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item">
          <a class="nav-link modern-link px-3" href="<?= $base ?>dashboard.php">
            <i class="bi bi-house-door-fill me-1"></i> Home
          </a>
        </li>
        <?php if($role === 'admin'): ?>
                 <!-- Dropdown Kriteria & Sub-Kriteria -->
           <li class="nav-item dropdown">
          <a class="nav-link modern-link px-3 dropdown-toggle" href="#" id="kriteriaDropdown" role="button"
            data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-funnel-fill me-1"></i> Kriteria
          </a>
          <ul class="dropdown-menu border-0 shadow" aria-labelledby="kriteriaDropdown">
            <li><a class="dropdown-item" href="<?= $base ?>kriteria.php"><i class="bi bi-funnel-fill me-1"></i>Data Kriteria</a></li>
            <li><a class="dropdown-item" href="<?= $base ?>sub_kriteria.php"><i class="bi bi-filter-square me-1"></i> Sub Kriteria</a></li>
          </ul>
        </li>
              <!-- Dropdown Data Alternatif -->
          <li class="nav-item dropdown">
          <a class="nav-link modern-link px-3 dropdown-toggle" href="#" id="alternatifDropdown" role="button"
            data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-people-fill me-1"></i>Alternatif
          </a>
          <ul class="dropdown-menu border-0 shadow" aria-labelledby="alternatifDropdown">
            <li><a class="dropdown-item" href="<?= $base ?>data_alternatif.php"><i class="bi bi-person-lines-fill me-1"></i> Data Alternatif</a></li>
            <li><a class="dropdown-item" href="<?= $base ?>penilaian_alternatif.php"><i class="bi bi-clipboard2-check me-1"></i> Penilaian Alternatif</a></li>
            <li><a class="dropdown-item" href="<?= $base ?>input_aktual.php"><i class="bi bi-check2-circle me-1"></i> Input Guru Aktual</a></li> <!-- INI TAMBAHAN -->
          </ul>
        </li>
        <?php endif; ?>
        <!-- Dropdown Analisis -->
        <li class="nav-item dropdown">
          <a class="nav-link modern-link px-3 dropdown-toggle" href="#" id="analisisDropdown" role="button"
            data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-graph-up-arrow me-1"></i> Analisis
          </a>
          <ul class="dropdown-menu border-0 shadow" aria-labelledby="analisisDropdown">
            <li><a class="dropdown-item" href="<?= $base ?>topsis.php"><i class="bi bi-list-ol me-1"></i> TOPSIS</a></li>
            <li><a class="dropdown-item" href="<?= $base ?>saw.php"><i class="bi bi-list-ul me-1"></i> SAW</a></li>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link modern-link px-3" href="<?= $base ?>perbandingan.php">
            <i class="bi bi-award-fill me-1"></i> Nilai Akhir
          </a>
        </li>
        <!-- Role Badge -->
        <li class="nav-item me-2 mb-2 mb-lg-0">
          <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold text-uppercase border border-primary border-opacity-25"
            style="font-size: 1rem;">
            <i class="bi bi-person-badge"></i>
            <?= htmlspecialchars($role === 'admin' ? 'Admin' : ($role === 'kepala_sekolah' ? 'Kepala Sekolah' : $role)); ?>
          </span>
        </li>
        <li class="nav-item">
          <button id="logoutBtn" class="btn btn-danger ms-2 btn-animated px-3" style="color:white;">
            <i class="bi bi-box-arrow-right"></i> Logout
          </button>
        </li>
      </ul>
    </div>
  </div>
</nav>
<!-- Konten utama -->
<div class="container mt-3">

<!-- SweetAlert2 Logout Script -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('logoutBtn').addEventListener('click', function(e) {
  e.preventDefault();
  Swal.fire({
    title: 'Apakah Anda yakin ingin keluar?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Ya, Logout!',
    cancelButtonText: 'Batal',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = "<?= $base ?>logout.php";
    }
  });
});

document.addEventListener('hidden.bs.modal', function () {
  document.body.classList.remove('modal-open');
  let backdrop = document.querySelector('.modal-backdrop');
  if (backdrop) backdrop.remove();
});
</script>
