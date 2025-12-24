<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/header.php';

$tahun = date('Y');
$success = false;

// Proses simpan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['top_guru'] ?? [];
    mysqli_query($conn, "DELETE FROM actual_best_teachers WHERE tahun = $tahun");
    foreach ($selected as $id) {
        $id = intval($id);
        $ket = mysqli_real_escape_string($conn, $_POST['keterangan'][$id] ?? '');
        mysqli_query($conn, "INSERT INTO actual_best_teachers (teacher_id, tahun, keterangan) VALUES ($id, $tahun, '$ket')");
    }
    $success = true;
}

// Ambil guru & data aktual
$result = mysqli_query($conn, "SELECT id, nama FROM teachers ORDER BY nama ASC");
$actual_q = mysqli_query($conn, "SELECT teacher_id, keterangan FROM actual_best_teachers WHERE tahun = $tahun");
$actual_selected = [];
$actual_ket = [];
while ($row = mysqli_fetch_assoc($actual_q)) {
    $actual_selected[] = $row['teacher_id'];
    $actual_ket[$row['teacher_id']] = $row['keterangan'];
}
?>

<div class="container mt-5">
    <div class="card shadow rounded">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-star-fill me-2"></i>Input Guru Terbaik (Data Asli Sekolah)</h4>
        </div>
        <div class="card-body">
            <form method="POST">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle table-hover">
                        <thead class="table-light">
                            <tr class="text-center">
                                <th style="width: 60px;">Pilih</th>
                                <th>Nama Guru</th>
                                <th style="width: 280px;">Keterangan (opsional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" name="top_guru[]" value="<?= $row['id'] ?>" <?= in_array($row['id'], $actual_selected) ? 'checked' : '' ?>>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama']) ?></td>
                                    <td>
                                        <input type="text" name="keterangan[<?= $row['id'] ?>]" class="form-control" placeholder="Masukkan keterangan jika perlu" value="<?= htmlspecialchars($actual_ket[$row['id']] ?? '') ?>">
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i> Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($success): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Data guru terbaik versi aktual berhasil disimpan.',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        });
    </script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
