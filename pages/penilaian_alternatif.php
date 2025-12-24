<?php
require_once '../includes/auth.php';
require_once '../includes/config.php';
require_once '../includes/header.php';

// Ambil semua guru
$guruQ = mysqli_query($conn, "SELECT * FROM teachers ORDER BY id");

// Ambil semua kriteria
$kriteria = [];
$resK = mysqli_query($conn, "SELECT * FROM criterias ORDER BY id");
while ($kr = mysqli_fetch_assoc($resK)) {
    $kriteria[] = $kr;
}
?>

<h2 class="mb-4">Penilaian Alternatif</h2>
<button class="btn btn-primary rounded-pill mb-3" onclick="window.location.href='data_alternatif.php'">
  <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Alternatif
</button>

<div class="card shadow border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table id="tabelPenilaian" class="table table-bordered table-hover align-middle modern-table mb-0" style="width:100%">
          <thead class="table-primary text-center">
              <tr>
                  <th style="width:40px">No</th>
                  <th>Nama</th>
                  <?php foreach($kriteria as $kr): ?>
                      <th><?= htmlspecialchars($kr['nama_kriteria']) ?></th>
                  <?php endforeach; ?>
                  <th style="width:140px">Opsi</th>
              </tr>
          </thead>
          <tbody>
          <?php $no=1; while($g = mysqli_fetch_assoc($guruQ)): ?>
              <tr>
                  <td class="text-center"><?= $no++ ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($g['nama']) ?></td>
                  <?php
                  // Ambil nilai per kriteria untuk guru ini
                  $nilai = [];
                  $nilaiQ = mysqli_query($conn, "SELECT * FROM scores WHERE teacher_id={$g['id']}");
                  while($n = mysqli_fetch_assoc($nilaiQ)) {
                      $nilai[$n['criteria_id']] = $n['sub_criteria_id'];
                  }
                  foreach($kriteria as $kr):
                      // Tampilkan nama sub kriteria (jika sudah dinilai)
                      if(isset($nilai[$kr['id']])) {
                          $skQ = mysqli_query($conn, "SELECT nama_subkriteria FROM sub_criterias WHERE id={$nilai[$kr['id']]}");
                          $sk = mysqli_fetch_assoc($skQ);
                          echo '<td>'.htmlspecialchars($sk['nama_subkriteria']).'</td>';
                      } else {
                          echo '<td class="text-muted text-center"><em>Belum dinilai</em></td>';
                      }
                  endforeach;
                  ?>
                  <td class="text-center">
                      <a href="form_penilaian.php?id=<?= $g['id'] ?>" class="btn btn-primary btn-sm rounded-pill px-3" style="background-color:#1976d2;border:none;">
                          <i class="bi bi-clipboard2-check me-1"></i>
                          <?= empty($nilai) ? 'Input Penilaian' : 'Edit' ?>
                      </a>
                  </td>
              </tr>
          <?php endwhile; ?>
          </tbody>
      </table>
    </div>
  </div>
</div>

<!-- DataTables & Buttons CSS/JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script>
$(document).ready(function() {
  $('#tabelPenilaian').DataTable({
    "language": {
      "search": "Cari:",
      "lengthMenu": "Tampilkan _MENU_ data",
      "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
      "paginate": { "previous": "Sebelumnya", "next": "Berikutnya" },
      "zeroRecords": "Tidak ada data"
    },
    dom: 'Bfltip',
    buttons: [
      {
        extend: 'print',
        text: '<i class="bi bi-printer"></i> Print',
        className: "btn btn-outline-primary rounded-pill mb-2"
      },
      {
        extend: 'excelHtml5',
        text: '<i class="bi bi-file-earmark-excel"></i> Excel',
        className: "btn btn-outline-success rounded-pill mb-2"
      }
    ]
  });
});
</script>

<style>
.modern-table {
  table-layout: auto !important;
  width: 100% !important;
}
.modern-table th, .modern-table td {
  vertical-align: middle !important;
  font-size: 1rem;
  border: 1px solid #dee2e6 !important;
  white-space: nowrap;
}
.modern-table thead th {
  background: linear-gradient(90deg, #e3f0ff 0%, #f8fafd 100%);
  font-weight: 600;
  border-bottom: 2px solid #b8c3d1 !important;
}
.modern-table tbody tr:hover {
  background: #e8f0ff;
}
.aksi-kolom {
  white-space: nowrap;
  width: 1%;
}
.rounded-pill {
  border-radius: 50rem !important;
}
.fw-semibold {
  font-weight: 600 !important;
}
.card { border-radius: 16px; }
</style>

<?php require_once '../includes/footer.php'; ?>