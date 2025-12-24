<?php
require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';

$notif = "";

// Hapus guru dengan konfirmasi via URL param dan JavaScript
if (isset($_GET['hapus'])) {
  $id = intval($_GET['hapus']);
  $del = mysqli_query($conn, "DELETE FROM teachers WHERE id=$id");
  $notif = $del ? "delete" : "fail";
}

// Ambil data guru
$data = mysqli_query($conn, "SELECT * FROM teachers ORDER BY id");
?>

<h2 class="mb-4">Data Alternatif</h2>
<button class="btn btn-primary rounded-pill mb-3" id="btnTambahGuru">
  <i class="bi bi-person-plus me-1"></i> Add Alternatif
</button>

<div class="card shadow border-0">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table id="tabelAlternatif" class="table table-bordered table-hover align-middle modern-table mb-0" style="width:100%">
        <thead class="table-primary text-center">
          <tr>
            <th class="text-center">No</th>
            <th>Nama</th>
            <th>NIP</th>
            <th>Tempat Lahir</th>
            <th>Tanggal Lahir</th>
            <th>Bidang Tugas</th>
            <th class="text-center">Opsi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; while($row = mysqli_fetch_assoc($data)): ?>
            <tr>
              <td class="text-center"><?= $no++ ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($row['nama']) ?></td>
              <td><?= htmlspecialchars($row['nip']) ?></td>
              <td><?= htmlspecialchars($row['tempat_lahir']) ?></td>
              <td><?= htmlspecialchars($row['tanggal_lahir']) ?></td>
              <td><?= htmlspecialchars($row['bidang_tugas']) ?></td>
              <td class="text-center aksi-kolom">
                <a href="form_penilaian.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm rounded-pill px-3">
                  <i class="bi bi-clipboard2-check me-1"></i> Penilaian</a>
                <button type="button" class="btn btn-warning btn-sm btn-edit-guru rounded-pill px-3"
                  data-id="<?= $row['id'] ?>"
                  data-nama="<?= htmlspecialchars($row['nama']) ?>"
                  data-nip="<?= htmlspecialchars($row['nip']) ?>"
                  data-tempat="<?= htmlspecialchars($row['tempat_lahir']) ?>"
                  data-tanggal="<?= htmlspecialchars($row['tanggal_lahir']) ?>"
                  data-bidang="<?= htmlspecialchars($row['bidang_tugas']) ?>">
                  <i class="bi bi-pencil-square me-1"></i> </button>
                <button type="button" class="btn btn-danger btn-sm btn-hapus-guru rounded-pill px-3" data-id="<?= $row['id'] ?>">
                  <i class="bi bi-trash me-1"></i> </button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah/Edit Guru -->
<div class="modal fade" id="modalGuru" tabindex="-1" aria-labelledby="modalGuruLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form id="form-guru" class="modal-content">
      <input type="hidden" name="id" id="guru-id">
      <input type="hidden" name="aksi" id="guru-aksi" value="tambah">
      <div class="modal-header">
        <h5 class="modal-title" id="modalGuruLabel">Add Alternatif</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label>Nama</label>
          <input type="text" name="nama" id="guru-nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>NIP</label>
          <input type="text" name="nip" id="guru-nip" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Tempat Lahir</label>
          <input type="text" name="tempat_lahir" id="guru-tempat" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" id="guru-tanggal" class="form-control" required>
        </div>
        <div class="mb-3">
          <label>Bidang Tugas</label>
          <input type="text" name="bidang_tugas" id="guru-bidang" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary rounded-pill">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<!-- Styles & Scripts -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css"/>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>

<script>
$(document).ready(function() {
  $('#tabelAlternatif').DataTable({
    dom: 'Bfltip',
    language: {
      "lengthMenu": "Tampilkan _MENU_ data",
      "zeroRecords": "Data tidak ditemukan",
      "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
      "infoEmpty": "Tidak ada data yang tersedia",
      "infoFiltered": "(difilter dari total _MAX_ data)",
      "search": "Cari:",
      "paginate": {
        "first": "Pertama",
        "last": "Terakhir",
        "next": "Berikutnya",
        "previous": "Sebelumnya"
      }
    },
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

  <?php if ($notif == "delete"): ?>
    Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Data berhasil dihapus.', timer: 2000, showConfirmButton: false });
    setTimeout(() => location.href = '<?= basename($_SERVER['PHP_SELF']) ?>', 1800);
  <?php elseif ($notif == "fail"): ?>
    Swal.fire({ icon: 'error', title: 'Gagal!', text: 'Gagal menghapus data.' });
  <?php endif; ?>

  $('#btnTambahGuru').click(function() {
    $('#guru-aksi').val('tambah');
    $('#form-guru')[0].reset();
    $('#modalGuruLabel').text('Add Alternatif');
    bootstrap.Modal.getOrCreateInstance($('#modalGuru')).show();
  });

  $(document).on('click', '.btn-edit-guru', function() {
    $('#guru-aksi').val('edit');
    $('#guru-id').val($(this).data('id'));
    $('#guru-nama').val($(this).data('nama'));
    $('#guru-nip').val($(this).data('nip'));
    $('#guru-tempat').val($(this).data('tempat'));
    $('#guru-tanggal').val($(this).data('tanggal'));
    $('#guru-bidang').val($(this).data('bidang'));
    $('#modalGuruLabel').text('Edit Alternatif');
    bootstrap.Modal.getOrCreateInstance($('#modalGuru')).show();
  });

  $('#form-guru').submit(function(e){
    e.preventDefault();
    const aksi = $('#guru-aksi').val();
    const url = aksi === 'tambah' ? 'proses_tambah_guru.php' : 'proses_edit_guru.php';
    $.ajax({
      type: 'POST',
      url: url,
      data: $(this).serialize(),
      dataType: 'json',
      success: function(res) {
        if (res.status === 'ok') {
          Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.msg, timer: 1500, showConfirmButton: false });
          bootstrap.Modal.getInstance($('#modalGuru')).hide();
          setTimeout(() => location.reload(), 1000);
        } else {
          Swal.fire({ icon: 'error', title: 'Gagal', text: res.msg });
        }
      },
      error: () => Swal.fire({ icon: 'error', title: 'Error!', text: 'Terjadi kesalahan server.' })
    });
  });

  $(document).on('click', '.btn-hapus-guru', function(e) {
    e.preventDefault();
    const id = $(this).data('id');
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
        window.location.href = '?hapus=' + id;
      }
    });
  });
});
</script>

<style>
.modern-table { table-layout: auto; width: 100%; }
.modern-table th, .modern-table td { vertical-align: middle; font-size: 1rem; white-space: nowrap; }
.modern-table thead th { background: linear-gradient(90deg, #e3f0ff 0%, #f8fafd 100%); font-weight: 600; }
.aksi-kolom { white-space: nowrap; width: 1%; }
.rounded-pill { border-radius: 50rem !important; }
.fw-semibold { font-weight: 600 !important; }
.card { border-radius: 16px; }
</style>

<?php require_once '../includes/footer.php'; ?>
