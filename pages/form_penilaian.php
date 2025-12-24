<?php
require_once '../includes/auth.php';
require_once '../includes/config.php';

// Validasi id guru
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID Guru tidak ditemukan.");
}
$guru_id = intval($_GET['id']);

// Cek data guru
$resGuru = mysqli_query($conn, "SELECT * FROM teachers WHERE id=$guru_id LIMIT 1");
if (!$resGuru || mysqli_num_rows($resGuru) === 0) {
    die("Data guru tidak ditemukan.");
}
$guru = mysqli_fetch_assoc($resGuru);

// Handle submit form penilaian
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mysqli_query($conn, "DELETE FROM scores WHERE teacher_id=$guru_id");
    $success = false;
    if (!empty($_POST['kriteria'])) {
        foreach ($_POST['kriteria'] as $id_kriteria => $id_subkriteria) {
            $id_kriteria = intval($id_kriteria);
            $id_subkriteria = intval($id_subkriteria);
            $q = mysqli_query($conn, "SELECT bobot FROM sub_criterias WHERE id=$id_subkriteria");
            $bobot = ($q && mysqli_num_rows($q)) ? floatval(mysqli_fetch_row($q)[0]) : 0;
            mysqli_query($conn, "INSERT INTO scores (teacher_id, criteria_id, sub_criteria_id, nilai) VALUES ($guru_id, $id_kriteria, $id_subkriteria, $bobot)");
        }
        $success = true;
    }
    header("Location: form_penilaian.php?id=$guru_id&success=" . ($success ? '1' : '0'));
    exit;
}

// Ambil kriteria dan nilai existing
$kriteria = [];
$resK = mysqli_query($conn, "SELECT * FROM criterias ORDER BY id");
while ($kr = mysqli_fetch_assoc($resK)) {
    $kr['subkriteria'] = [];
    $resSK = mysqli_query($conn, "SELECT * FROM sub_criterias WHERE criteria_id = {$kr['id']} ORDER BY id");
    while ($sk = mysqli_fetch_assoc($resSK)) {
        $kr['subkriteria'][] = $sk;
    }
    $kriteria[] = $kr;
}

$nilaiGuru = [];
$nilaiRes = mysqli_query($conn, "SELECT * FROM scores WHERE teacher_id=$guru_id");
while ($n = mysqli_fetch_assoc($nilaiRes)) {
    $nilaiGuru[$n['criteria_id']] = $n['sub_criteria_id'];
}
$successNotif = isset($_GET['success']) ? $_GET['success'] : '';
require_once '../includes/header.php';
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>

<div class="container py-4" style="max-width: 650px">
    <div class="mb-4">
        <a href="data_alternatif.php" class="btn btn-outline-secondary rounded-pill px-4 mb-2">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
    <h2 class="mb-4 text-primary"><i class="bi bi-ui-checks-grid me-2"></i>Penilaian Alternatif</h2>
    
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                <div>
                    <div class="fw-bold fs-4 mb-1 text-dark"><i class="bi bi-person-badge me-2"></i><?= htmlspecialchars($guru['nama']) ?></div>
                    <div class="mb-1"><span class="badge bg-info text-dark">NIP</span> <?= htmlspecialchars($guru['nip']) ?></div>
                    <div class="mb-1"><span class="badge bg-light text-dark">Tempat Lahir</span> <?= htmlspecialchars($guru['tempat_lahir']) ?></div>
                    <div class="mb-1"><span class="badge bg-light text-dark">Tanggal Lahir</span> <?= htmlspecialchars($guru['tanggal_lahir']) ?></div>
                    <div class="mb-1"><span class="badge bg-warning text-dark">Bidang Tugas</span> <?= htmlspecialchars($guru['bidang_tugas']) ?></div>
                </div>
                <div class="text-end mt-3 mt-md-0">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($guru['nama']) ?>&background=0D8ABC&color=fff&size=80" alt="Foto Profil" class="rounded-circle shadow" style="width:80px; height:80px;">
                </div>
            </div>
        </div>
    </div>

    <?php if($successNotif === '1'): ?>
        <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle me-2"></i>Penilaian berhasil disimpan!</div>
    <?php elseif($successNotif === '0'): ?>
        <div class="alert alert-danger shadow-sm"><i class="bi bi-x-circle me-2"></i>Penilaian gagal. Silakan coba lagi.</div>
    <?php endif; ?>

    <form method="post" class="p-3 rounded shadow-sm bg-white border">
        <?php foreach ($kriteria as $kr): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary"><?= htmlspecialchars($kr['nama_kriteria']) ?></label>
                <select class="form-select form-select-lg rounded-pill" name="kriteria[<?= $kr['id'] ?>]" required>
                    <option value="">- Pilih Sub Kriteria -</option>
                    <?php foreach ($kr['subkriteria'] as $sk): ?>
                        <option value="<?= $sk['id'] ?>" <?= (isset($nilaiGuru[$kr['id']]) && $nilaiGuru[$kr['id']] == $sk['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sk['nama_subkriteria']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>
        <div class="d-flex gap-2 mt-4 justify-content-end">
            <button type="submit" class="btn btn-primary rounded-pill px-4 shadow"><i class="bi bi-save me-1"></i> Simpan Penilaian</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>