<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';

$notif = "";

// Hapus kriteria
if(isset($_GET['hapus'])) {
  $id = intval($_GET['hapus']);
  $del = mysqli_query($conn, "DELETE FROM criterias WHERE id=$id");
  $notif = $del ? "delete" : "fail";
}

// Ambil data
$data = mysqli_query($conn, "SELECT * FROM criterias");
?>
<h2 class="mb-4">Data Kriteria</h2>
<button class="btn btn-primary rounded-pill mb-3" id="btnTambahKriteria">
  <i class="bi bi-plus-circle me-1"></i> Add Kriteria
</button>

<div class="card shadow border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table id="tabelKriteria" class="table table-bordered table-striped table-hover align-middle modern-table mb-0" style="width:100%;">
        <thead class="table-light">
          <tr>
            <th class="text-center">No</th>
            <th>Kriteria</th>
            <th>Bobot</th>
            <th>Tipe</th>
            <th class="text-center">Opsi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no=1; while($row=mysqli_fetch_assoc($data)): ?>
            <tr>
              <td class="text-center"><?= $no++ ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($row['nama_kriteria']) ?></td>
              <td><?= htmlspecialchars($row['bobot']) ?></td>
              <td><?= ucfirst(htmlspecialchars($row['tipe'])) ?></td>
              <td class="text-center aksi-kolom">
                <button type="button" class="btn btn-warning btn-sm btn-edit-kriteria rounded-pill px-3"
                  title="Edit"
                  data-id="<?= $row['id'] ?>"
                  data-nama="<?= htmlspecialchars($row['nama_kriteria']) ?>"
                  data-bobot="<?= htmlspecialchars($row['bobot']) ?>"
                  data-tipe="<?= htmlspecialchars($row['tipe']) ?>"
                ><i class="bi bi-pencil-square"></i></button>
                <a href="?hapus=<?= $row['id'] ?>" class="btn btn-danger btn-sm btn-hapus-kriteria rounded-pill px-3" title="Hapus">
                  <i class="bi bi-trash"></i></a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah/Edit Kriteria -->
<div class="modal fade" id="modalKriteria" tabindex="-1" aria-labelledby="modalKriteriaLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form id="form-kriteria" class="modal-content">
      <input type="hidden" name="id" id="kriteria-id">
      <input type="hidden" name="aksi" id="kriteria-aksi" value="tambah">
      <div class="modal-header">
        <h5 class="modal-title" id="modalKriteriaLabel">Tambah Kriteria</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label>Nama Kriteria</label>
          <input type="text" name="nama_kriteria" id="kriteria-nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Bobot</label>
          <input type="number" name="bobot" id="kriteria-bobot" class="form-control" required min="0" max="100" step="any">
        </div>
        <div class="mb-3">
          <label>Tipe</label>
          <select name="tipe" id="kriteria-tipe" class="form-control" required>
            <option value="">Pilih Tipe</option>
            <option value="benefit">Benefit</option>
            <option value="cost">Cost</option>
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

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>
<?php require_once '../includes/footer.php'; ?>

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
.modern-table tbody tr {
  transition: background 0.15s;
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // DataTables + Buttons
  $('#tabelKriteria').DataTable({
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

  <?php if($notif=="delete"): ?>
    Swal.fire({
      icon: 'success',
      title: 'Berhasil!',
      text: 'Kriteria berhasil dihapus.',
      timer: 2000,
      showConfirmButton: false
    });
    setTimeout(function(){ window.location.href = '<?= basename($_SERVER['PHP_SELF']); ?>'; }, 1800);
  <?php elseif($notif=="fail"): ?>
    Swal.fire({
      icon: 'error',
      title: 'Gagal!',
      text: 'Kriteria gagal dihapus.',
      timer: 2500,
      showConfirmButton: false
    });
  <?php endif; ?>

  // Konfirmasi hapus
  document.querySelectorAll('.btn-hapus-kriteria').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const url = this.getAttribute('href');
      Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data kriteria akan dihapus permanen!",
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

  // Tambah
  document.getElementById('btnTambahKriteria').addEventListener('click', function() {
    document.getElementById('kriteria-aksi').value = 'tambah';
    document.getElementById('modalKriteriaLabel').innerText = 'Add Kriteria';
    document.getElementById('form-kriteria').reset();
    var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKriteria'));
    modal.show();
  });

  // Edit
  document.querySelectorAll('.btn-edit-kriteria').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.getElementById('kriteria-aksi').value = 'edit';
      document.getElementById('modalKriteriaLabel').innerText = 'Edit Kriteria';
      document.getElementById('kriteria-id').value = this.getAttribute('data-id');
      document.getElementById('kriteria-nama').value = this.getAttribute('data-nama');
      document.getElementById('kriteria-bobot').value = this.getAttribute('data-bobot');
      document.getElementById('kriteria-tipe').value = this.getAttribute('data-tipe');
      var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalKriteria'));
      modal.show();
    });
  });

  // Submit form
  document.getElementById('form-kriteria').addEventListener('submit', function(e){
    e.preventDefault();
    var formData = new FormData(this);
    fetch('proses_kriteria.php', {
      method: 'POST',
      body: formData
    })
    .then(resp => resp.json())
    .then(res => {
      if(res.status === 'ok') {
        Swal.fire({icon:'success',title:'Berhasil',text:res.msg,timer:1500,showConfirmButton:false});
        var modal = bootstrap.Modal.getInstance(document.getElementById('modalKriteria'));
        if (modal) modal.hide();
        setTimeout(() => location.reload(), 500);
      } else {
        Swal.fire({icon:'error',title:'Gagal',text:res.msg});
      }
    })
    .catch(() => {
      Swal.fire({icon:'error',title:'Terjadi Error',text:'Cek koneksi atau server.'});
    });
  });

  // Bersihkan backdrop modal
  document.addEventListener('hidden.bs.modal', function () {
    document.body.classList.remove('modal-open');
    let backdrop = document.querySelector('.modal-backdrop');
    if (backdrop) backdrop.remove();
  });
});
</script>