<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';

$notif = "";

// Simpan subkriteria
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $nama = isset($_POST['nama']) ? mysqli_real_escape_string($conn, $_POST['nama']) : '';
    $bobot = isset($_POST['nilai']) ? floatval($_POST['nilai']) : 0;
    $criteria_id = isset($_POST['criteria_id']) ? intval($_POST['criteria_id']) : 0;

    if ($nama && $criteria_id > 0) {
        if ($id > 0) {
            $query = "UPDATE sub_criterias SET nama_subkriteria='$nama', bobot=$bobot, criteria_id=$criteria_id WHERE id=$id";
        } else {
            $query = "INSERT INTO sub_criterias (nama_subkriteria, bobot, criteria_id) VALUES ('$nama', $bobot, $criteria_id)";
        }
        $notif = mysqli_query($conn, $query) ? "success" : "fail";
    } else {
        $notif = "fail";
    }
}

// Hapus subkriteria
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $del = mysqli_query($conn, "DELETE FROM sub_criterias WHERE id=$id");
    $notif = $del ? "success" : "fail";
}

// Ambil data
$kriteria = [];
$resK = mysqli_query($conn, "SELECT * FROM criterias ORDER BY id");
while ($kr = mysqli_fetch_assoc($resK)) {
    $kr['subkriteria'] = [];
    $resSK = mysqli_query($conn, "SELECT * FROM sub_criterias WHERE criteria_id = {$kr['id']} ORDER BY bobot DESC, id ASC");
    while ($sk = mysqli_fetch_assoc($resSK)) {
        $kr['subkriteria'][] = $sk;
    }
    $kriteria[] = $kr;
}
?>

<h2 class="mb-4">Data Sub Kriteria</h2>
<button class="btn btn-primary rounded-pill mb-3" id="btnTambahSub">
  <i class="bi bi-plus-circle me-1"></i> Add Sub Kriteria
</button>

<div class="table-responsive">
  <?php foreach ($kriteria as $kr): ?>
    <div class="card mb-4">
      <div class="card-header bg-primary text-white fw-semibold">
        <?= strtoupper($kr['nama_kriteria']) ?>
      </div>
      <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover align-middle modern-table mb-0" style="width:auto;">
          <thead class="table-light">
            <tr>
              <th class="text-center">No</th>
              <th>Sub Kriteria</th>
              <th>Bobot</th>
              <th class="text-center">Opsi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($kr['subkriteria']) > 0): ?>
              <?php foreach ($kr['subkriteria'] as $i => $sk): ?>
                <tr>
                  <td class="text-center"><?= $i + 1 ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($sk['nama_subkriteria']) ?></td>
                  <td><?= htmlspecialchars($sk['bobot']) ?></td>
                  <td class="text-center aksi-kolom">
                    <button class="btn btn-warning btn-sm rounded-pill btn-edit-sub px-3"
                      data-id="<?= $sk['id'] ?>"
                      data-nama="<?= htmlspecialchars($sk['nama_subkriteria']) ?>"
                      data-nilai="<?= $sk['bobot'] ?>"
                      data-criteria="<?= $kr['id'] ?>"
                    ><i class="bi bi-pencil-square"></i></button>
                    <a href="?hapus=<?= $sk['id'] ?>" class="btn btn-danger btn-sm rounded-pill btn-hapus-sub px-3">
                      <i class="bi bi-trash"></i></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="4" class="text-center text-muted">Belum ada sub-kriteria</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalSub" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="id" id="form-id">
      <div class="modal-header">
        <h5 class="modal-title" id="modalSubLabel">Tambah Sub Kriteria</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label>Nama Sub Kriteria</label>
          <input type="text" name="nama" id="form-nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Nilai</label>
          <input type="number" name="nilai" id="form-nilai" class="form-control" min="0" max="100" step="any" required>
        </div>
        <div class="mb-3">
          <label>Kriteria</label>
          <select name="criteria_id" id="form-criteria" class="form-select" required>
            <option value="">Pilih Kriteria</option>
            <?php foreach ($kriteria as $kr): ?>
              <option value="<?= $kr['id'] ?>"><?= $kr['nama_kriteria'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-pill"><i class="bi bi-save me-1"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>

<style>
.modern-table {
  table-layout: auto !important;
  width: auto !important;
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
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  <?php if($notif == "success"): ?>
    Swal.fire({
      icon: 'success',
      title: 'Berhasil!',
      text: 'Data berhasil disimpan/dihapus.',
      timer: 2000,
      showConfirmButton: false
    });
    setTimeout(() => location.href = '<?= basename($_SERVER['PHP_SELF']) ?>', 1800);
  <?php elseif($notif == "fail"): ?>
    Swal.fire({
      icon: 'error',
      title: 'Gagal!',
      text: 'Terjadi kesalahan saat menyimpan atau menghapus data.',
    });
  <?php endif; ?>

  document.querySelectorAll('.btn-hapus-sub').forEach(btn => {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      const url = this.getAttribute('href');
      Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = url;
        }
      });
    });
  });

  document.getElementById('btnTambahSub').addEventListener('click', function () {
    document.getElementById('form-id').value = '';
    document.getElementById('form-nama').value = '';
    document.getElementById('form-nilai').value = '';
    document.getElementById('form-criteria').value = '';
    document.getElementById('modalSubLabel').innerText = 'Tambah Sub Kriteria';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSub')).show();
  });

  document.querySelectorAll('.btn-edit-sub').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('form-id').value = this.getAttribute('data-id');
      document.getElementById('form-nama').value = this.getAttribute('data-nama');
      document.getElementById('form-nilai').value = this.getAttribute('data-nilai');
      document.getElementById('form-criteria').value = this.getAttribute('data-criteria');
      document.getElementById('modalSubLabel').innerText = 'Edit Sub Kriteria';
      bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSub')).show();
    });
  });
});
</script>

<?php require_once '../includes/footer.php'; ?>
