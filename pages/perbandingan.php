<?php
// Pastikan file-file ini ada dan path-nya benar
require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';


// Hitung otomatis setiap kali buka halaman
hitung_saw($conn);
hitung_topsis($conn);
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<script type="text/javascript" id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

<?php
// Ambil data TOPSIS terbaru dari database
// Mengambil data terbaru berdasarkan tanggal untuk setiap teacher_id dan metode 'topsis'
$topsis_query = mysqli_query($conn, "
    SELECT r.teacher_id, t.nama, r.nilai_akhir, r.ranking
    FROM results r 
    JOIN teachers t ON r.teacher_id = t.id
    WHERE r.metode='topsis' AND r.tanggal = (
        SELECT MAX(tanggal) FROM results r2 
        WHERE r2.teacher_id = r.teacher_id AND r2.metode = 'topsis'
    )
    ORDER BY r.nilai_akhir DESC
");
$topsisArr = [];
$topsisArrById = []; 
while($row = mysqli_fetch_assoc($topsis_query)) {
    $topsisArrById[$row['teacher_id']] = $row; 
    $topsisArr[] = $row; 
}

// Ambil data SAW terbaru dari database
// Mengambil data terbaru berdasarkan tanggal untuk setiap teacher_id dan metode 'saw'
$saw_query = mysqli_query($conn, "
    SELECT r.teacher_id, t.nama, r.nilai_akhir, r.ranking
    FROM results r 
    JOIN teachers t ON r.teacher_id = t.id
    WHERE r.metode='saw' AND r.tanggal = (
        SELECT MAX(tanggal) FROM results r2 
        WHERE r2.teacher_id = r.teacher_id AND r2.metode = 'saw'
    )
    ORDER BY r.nilai_akhir DESC
");
$sawArr = [];
$sawArrById = []; 
while($row = mysqli_fetch_assoc($saw_query)) {
    $sawArrById[$row['teacher_id']] = $row; 
    $sawArr[] = $row; 
}

// Pastikan ada data untuk perbandingan
if (empty($sawArr) || empty($topsisArr)) {
    echo '<div class="alert alert-warning text-center">Data hasil perhitungan SAW dan/atau TOPSIS tidak ditemukan. Harap lakukan perhitungan terlebih dahulu.</div>';
    require_once '../includes/footer.php';
    exit;
}

// --- Bagian Penting: Data Guru Keseluruhan & Top N untuk Evaluasi Akurasi ---
$num_top_eval = 3; // Jumlah guru yang masuk kategori 'top' untuk evaluasi akurasi

// Ambil semua guru untuk menentukan set lengkap dari data yang akan dievaluasi
$all_teachers_query = mysqli_query($conn, "SELECT id, nama FROM teachers");
$allTeachers = [];
$allTeacherNames = [];
$allTeacherIDs = [];
while($row = mysqli_fetch_assoc($all_teachers_query)) {
    $allTeachers[$row['id']] = $row['nama'];
    $allTeacherNames[] = $row['nama']; // Untuk memudahkan in_array dengan nama
    $allTeacherIDs[] = $row['id']; // Untuk memudahkan in_array dengan ID
}


// 1. Ambil ID guru aktual terbaik dari tabel `actual_best_teachers`
$actual_best_query = mysqli_query($conn, "SELECT teacher_id FROM actual_best_teachers WHERE tahun = YEAR(CURDATE())");
$actual_best_ids = [];
while($r = mysqli_fetch_assoc($actual_best_query)) {
    $actual_best_ids[] = $r['teacher_id'];
}
// Konversi ID guru aktual ke nama untuk pencocokan yang lebih mudah
$actual_best_names = array_map(function($id) use ($allTeachers) {
    return $allTeachers[$id] ?? null;
}, $actual_best_ids);
$actual_best_names = array_filter($actual_best_names); // Hapus null jika ada ID yang tidak valid


// 2. Tentukan guru yang masuk Top N berdasarkan SAW dan TOPSIS
// Ambil ID guru dari top N di setiap metode
$topNSawIDs = array_column(array_slice($sawArr, 0, $num_top_eval), 'teacher_id');
$topNTopsisIDs = array_column(array_slice($topsisArr, 0, $num_top_eval), 'teacher_id');

// Konversi ID guru top N ke nama untuk pencocokan yang lebih mudah
$topNSawNames = array_map(function($id) use ($allTeachers) {
    return $allTeachers[$id] ?? null;
}, $topNSawIDs);
$topNSawNames = array_filter($topNSawNames);

$topNTopsisNames = array_map(function($id) use ($allTeachers) {
    return $allTeachers[$id] ?? null;
}, $topNTopsisIDs);
$topNTopsisNames = array_filter($topNTopsisNames);


// Fungsi untuk menghitung Confusion Matrix (disesuaikan untuk perbandingan dengan aktual)
// Input: $all_teacher_names (semua nama guru), $actual_top_names (nama guru aktual terbaik), $predicted_top_names (nama guru prediksi top N dari metode)
function hitungConfusionMatrixForComparison($all_teacher_names, $actual_top_names, $predicted_top_names) {
    $TP = $TN = $FP = $FN = 0;

    foreach ($all_teacher_names as $nama_guru) {
        $is_actual_top = in_array($nama_guru, $actual_top_names);
        $is_predicted_top = in_array($nama_guru, $predicted_top_names);

        if ($is_actual_top && $is_predicted_top) {
            $TP++;
        } elseif (!$is_actual_top && !$is_predicted_top) {
            $TN++;
        } elseif (!$is_actual_top && $is_predicted_top) {
            $FP++;
        } elseif ($is_actual_top && !$is_predicted_top) {
            $FN++;
        }
    }
    return compact('TP', 'FP', 'FN', 'TN');
}

// Fungsi untuk menghitung metrik evaluasi
function evaluasi($cm) {
    $total_samples = $cm['TP'] + $cm['TN'] + $cm['FP'] + $cm['FN'];
    $accuracy = ($cm['TP'] + $cm['TN']) / max(1, $total_samples);
    $precision = $cm['TP'] / max(1, ($cm['TP'] + $cm['FP']));
    $recall = $cm['TP'] / max(1, ($cm['TP'] + $cm['FN']));
    $f1 = ($precision + $recall) ? 2 * ($precision * $recall) / ($precision + $recall) : 0;
    return [
        'accuracy' => round($accuracy, 4),
        'precision' => round($precision, 4),
        'recall' => round($recall, 4),
        'f1_score' => round($f1, 4)
    ];
}

// Hitung Confusion Matrix dan Evaluasi untuk SAW dan TOPSIS (TERHADAP AKTUAL)
$cmSawActual = hitungConfusionMatrixForComparison($allTeacherNames, $actual_best_names, $topNSawNames);
$cmTopsisActual = hitungConfusionMatrixForComparison($allTeacherNames, $actual_best_names, $topNTopsisNames);

$evalSawActual = evaluasi($cmSawActual);
$evalTopsisActual = evaluasi($cmTopsisActual);

// --- Menentukan Kesimpulan Rekomendasi ---
$namaSawTop = !empty($sawArr) ? $sawArr[0]['nama'] : 'N/A';
$nilaiSawTop = !empty($sawArr) ? round($sawArr[0]['nilai_akhir'], 4) : 0;
$rankingSawTop = !empty($sawArr) ? $sawArr[0]['ranking'] : 'N/A'; 
$namaTopsisTop = !empty($topsisArr) ? $topsisArr[0]['nama'] : 'N/A';
$nilaiTopsisTop = !empty($topsisArr) ? round($topsisArr[0]['nilai_akhir'], 4) : 0;
$rankingTopsisTop = !empty($topsisArr) ? $topsisArr[0]['ranking'] : 'N/A'; 

$rekomMetode = 'Kedua Metode (SAW dan TOPSIS)';
$alasanRekomendasi = 'Kedua metode perbandingan (SAW dan TOPSIS) digunakan untuk memberikan perspektif yang komprehensif dalam penilaian kinerja guru. Masing-masing memiliki kelebihan: SAW lebih sederhana, TOPSIS lebih detail. Penentuan guru terbaik didasarkan pada perbandingan nilai akhir tertinggi dari masing-masing metode.';

$metodeEfisien = 'SAW';
$alasanEfisien = 'Metode SAW umumnya dianggap lebih sederhana dan efisien dalam perhitungannya dibandingkan TOPSIS, karena melibatkan operasi matematis yang lebih dasar dan tidak memerlukan perhitungan jarak ideal/anti-ideal.';

// Logika untuk menentukan "guru terbaik" dari kedua metode HANYA berdasarkan nilai tertinggi dari ranking 1
$bestTeacherOverall = '';
$bestTeacherReason = '';

if (!empty($sawArr) && !empty($topsisArr)) {
    if ($nilaiSawTop > $nilaiTopsisTop) {
        $bestTeacherOverall = htmlspecialchars($namaSawTop);
        $bestTeacherReason = "Guru ini adalah peringkat 1 di metode SAW dengan nilai akhir tertinggi ({$nilaiSawTop}), yang lebih tinggi dari guru peringkat 1 di metode TOPSIS ({$nilaiTopsisTop}).";
    } elseif ($nilaiTopsisTop > $nilaiSawTop) {
        $bestTeacherOverall = htmlspecialchars($namaTopsisTop);
        $bestTeacherReason = "Guru ini adalah peringkat 1 di metode TOPSIS dengan nilai akhir tertinggi ({$nilaiTopsisTop}), yang lebih tinggi dari guru peringkat 1 di metode SAW ({$nilaiSawTop}).";
    } else {
        // If values are equal, check if it's the same teacher or different teachers with equal top values
        if ($namaSawTop == $namaTopsisTop) {
            $bestTeacherOverall = htmlspecialchars($namaSawTop);
            $bestTeacherReason = "Guru ini adalah peringkat 1 di kedua metode (SAW dan TOPSIS) dengan nilai akhir yang setara ({$nilaiSawTop}).";
        } else {
            $bestTeacherOverall = htmlspecialchars($namaSawTop) . " (SAW) / " . htmlspecialchars($namaTopsisTop) . " (TOPSIS)";
            $bestTeacherReason = "Kedua metode memiliki guru peringkat 1 yang berbeda, namun dengan nilai akhir yang setara (SAW: {$nilaiSawTop}, TOPSIS: {$nilaiTopsisTop}). Pertimbangan lebih lanjut mungkin diperlukan untuk keputusan akhir.";
        }
    }
} else {
    $bestTeacherOverall = 'Data tidak lengkap';
    $bestTeacherReason = 'Tidak ada cukup data dari kedua metode untuk menentukan guru terbaik secara keseluruhan.';
}

?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Perbandingan Metode TOPSIS dan SAW</h3>
        <button class="btn btn-outline-primary" onclick="openPrintForm()"><i class="bi bi-printer"></i> Cetak</button>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4 shadow border-0">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Ranking SAW</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center">
                            <thead class="table-light">
                                <tr><th>No</th><th>Nama</th><th>Nilai</th><th>Ranking</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                usort($sawArr, function($a, $b) {
                                    return $a['ranking'] <=> $b['ranking'];
                                });
                                foreach ($sawArr as $i => $row): 
                                ?>
                                <tr class="<?= in_array($row['teacher_id'], $topNSawIDs) ? 'table-success fw-semibold' : '' ?>">
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($row['nama']) ?></td>
                                    <td><?= round($row['nilai_akhir'], 4) ?></td>
                                    <td><?= $row['ranking'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card mb-4 shadow border-0">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Ranking TOPSIS</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center">
                            <thead class="table-light">
                                <tr><th>No</th><th>Nama</th><th>Nilai</th><th>Ranking</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                usort($topsisArr, function($a, $b) {
                                    return $a['ranking'] <=> $b['ranking'];
                                });
                                foreach ($topsisArr as $i => $row): 
                                ?>
                                <tr class="<?= in_array($row['teacher_id'], $topNTopsisIDs) ? 'table-success fw-semibold' : '' ?>">
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($row['nama']) ?></td>
                                    <td><?= round($row['nilai_akhir'], 4) ?></td>
                                    <td><?= $row['ranking'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4 shadow border-0">
        <div class="card-header bg-light"><h5 class="mb-0">Evaluasi Metrik Akurasi (Terhadap Data Aktual)</h5></div>
        <div class="card-body">
            <p class="text-muted small">
                Catatan: Akurasi dihitung dengan membandingkan top <?= $num_top_eval ?> guru yang diidentifikasi oleh masing-masing metode dengan daftar guru terbaik aktual yang diinput secara manual dari database (`actual_best_teachers`). Ini mengukur seberapa baik metode tersebut dalam memprediksi guru terbaik yang sebenarnya.
            </p>
            <table class="table table-bordered text-center mb-3">
                <thead class="table-light">
                    <tr><th>Metode</th><th>Accuracy</th><th>Precision</th><th>Recall</th><th>F1 Score</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>SAW</td>
                        <td><?= $evalSawActual['accuracy'] ?></td>
                        <td><?= $evalSawActual['precision'] ?></td>
                        <td><?= $evalSawActual['recall'] ?></td>
                        <td><?= $evalSawActual['f1_score'] ?></td>
                    </tr>
                    <tr>
                        <td>TOPSIS</td>
                        <td><?= $evalTopsisActual['accuracy'] ?></td>
                        <td><?= $evalTopsisActual['precision'] ?></td>
                        <td><?= $evalTopsisActual['recall'] ?></td>
                        <td><?= $evalTopsisActual['f1_score'] ?></td>
                    </tr>
                </tbody>
            </table>

            <h6 class='fw-semibold mb-3'>Confusion Matrix (Terhadap Data Aktual)</h6>
            <table class="table table-bordered text-center">
                <thead class="table-light">
                    <tr><th>Metode</th><th>TP</th><th>FP</th><th>FN</th><th>TN</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>SAW</td>
                        <td><?= $cmSawActual['TP'] ?></td>
                        <td><?= $cmSawActual['FP'] ?></td>
                        <td><?= $cmSawActual['FN'] ?></td>
                        <td><?= $cmSawActual['TN'] ?></td>
                    </tr>
                    <tr>
                        <td>TOPSIS</td>
                        <td><?= $cmTopsisActual['TP'] ?></td>
                        <td><?= $cmTopsisActual['FP'] ?></td>
                        <td><?= $cmTopsisActual['FN'] ?></td>
                        <td><?= $cmTopsisActual['TN'] ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-4 shadow border-0">
        <div class="card-header bg-success text-white"><h5 class="mb-0">Analisis Perbandingan & Kesimpulan</h5></div>
        <div class="card-body">
            <h6 class="fw-semibold mt-4">1. Top <?= $num_top_eval ?> Guru Hasil Perbandingan:</h6>
            <?php 
            $commonTopN = array_intersect($topNSawNames, $topNTopsisNames);
            $sawOnlyTopN = array_diff($topNSawNames, $topNTopsisNames);
            $topsisOnlyTopN = array_diff($topNTopsisNames, $topNSawNames);
            ?>
            <p>Dari Top <?= $num_top_eval ?> guru yang diidentifikasi oleh masing-masing metode:</p>
            <ul>
                <li>**Guru yang masuk Top <?= $num_top_eval ?> di Kedua Metode:**
                    <?php if (!empty($commonTopN)): ?>
                        <?= implode(', ', array_map('htmlspecialchars', $commonTopN)) ?>
                    <?php else: ?>
                        Tidak ada guru yang sama di Top <?= $num_top_eval ?> kedua metode.
                    <?php endif; ?>
                </li>
                <li>**Guru yang hanya masuk Top <?= $num_top_eval ?> di Metode SAW:**
                    <?php if (!empty($sawOnlyTopN)): ?>
                        <?= implode(', ', array_map('htmlspecialchars', $sawOnlyTopN)) ?>
                    <?php else: ?>
                        Tidak ada guru yang hanya di Top <?= $num_top_eval ?> SAW.
                    <?php endif; ?>
                </li>
                <li>**Guru yang hanya masuk Top <?= $num_top_eval ?> di Metode TOPSIS:**
                    <?php if (!empty($topsisOnlyTopN)): ?>
                        <?= implode(', ', array_map('htmlspecialchars', $topsisOnlyTopN)) ?>
                    <?php else: ?>
                        Tidak ada guru yang hanya di Top <?= $num_top_eval ?> TOPSIS.
                    <?php endif; ?>
                </li>
            </ul>

            <h6 class="fw-semibold mt-4">2. Penentuan Guru Terbaik dari Kedua Metode:</h6>
            <p>Untuk menentukan guru terbaik secara keseluruhan dari kedua metode (SAW dan TOPSIS), kami mempertimbangkan nilai tertinggi dari ranking 1 masing-masing metode:</p>
            <p><strong>Guru Terbaik yang Direkomendasikan:</strong> <b><?= $bestTeacherOverall ?></b></p>
            <p><?= $bestTeacherReason ?></p>
            
            <h6 class="fw-semibold mt-4">3. Rekomendasi Umum Metode:</h6>
            <p><strong>Metode yang Direkomendasikan:</strong> <?= $rekomMetode ?></p>
            <p><?= $alasanRekomendasi ?></p>

            <p class="mt-3"><strong>Detail Nilai Tertinggi (Ranking 1):</strong></p>
            <ul>
                <li><strong>SAW:</strong> Guru <b><?= htmlspecialchars($namaSawTop) ?></b> dengan nilai akhir <b><?= $nilaiSawTop ?></b> (Ranking: <?= $rankingSawTop ?>)</li>
                <li><strong>TOPSIS:</strong> Guru <b><?= htmlspecialchars($namaTopsisTop) ?></b> dengan nilai akhir <b><?= $nilaiTopsisTop ?></b> (Ranking: <?= $rankingTopsisTop ?>)</li>
            </ul>

            <h6 class="fw-semibold mt-4">4. Efisiensi Perhitungan:</h6>
            <p><strong>Metode dengan Proses Perhitungan Lebih Sederhana:</strong> <?= $metodeEfisien ?></p>
            <p><?= $alasanEfisien ?></p>
        </div>
    </div>
</div><!-- Bagian tanda tangan Kepala Sekolah -->
<div class="print-signature d-none d-print-block">
  <br><br><br>
  <div style="width:100%; display:flex; justify-content:space-between; margin-top:80px;">
    <!-- Kepala Sekolah -->
    <div style="text-align:center; width:45%;">
      <p><strong>Mengetahui,</strong><br>Kepala Sekolah</p>
      <br><br><br><br>
      <p>(<span id="kepalaSekolah">___________________</span>)</p>
    </div>

    <!-- Penanggung Jawab / yang mencetak -->
    <div class="official-footer text-center" style="width:45%;">
      <p><strong>Dicetak oleh:</strong></p>
      <p><span id="footerPJ">____________</span></p>
      <p>Pada tanggal: <span id="footerTanggal"><?= date('d-m-Y') ?></span></p>
      <p>di <span id="footerTempat">________________</span></p>
    </div>
  </div>
</div>

<!-- Modal cetak -->
<div class="modal fade" id="printModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Verifikasi Cetak Surat</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Nama Kepala Sekolah</label>
        <input type="text" id="namaKepsek" class="form-control mb-3" required>

        <label class="form-label">Nama Penanggung Jawab</label>
        <input type="text" id="namaPJ" class="form-control mb-3" required>

        <label class="form-label">Tempat Dikeluarkan</label>
        <input type="text" id="tempat" class="form-control" required>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary" onclick="doPrint()">Cetak</button>
      </div>
    </div>
  </div>
</div>

<script>
function openPrintForm(){ 
  new bootstrap.Modal(document.getElementById('printModal')).show(); 
}
function doPrint(){
  let kepsek=document.getElementById('namaKepsek').value.trim();
  let nama=document.getElementById('namaPJ').value.trim();
  let tempat=document.getElementById('tempat').value.trim();

  if(!kepsek || !nama || !tempat){ 
    alert("Semua field wajib diisi!"); 
    return; 
  }

  // isi nama kepala sekolah
  document.getElementById("kepalaSekolah").textContent = kepsek;

  // isi data penanggung jawab (yang mencetak)
  document.getElementById("footerPJ").textContent=nama;
  document.getElementById("footerTempat").textContent=tempat;

  bootstrap.Modal.getInstance(document.getElementById('printModal')).hide();
  window.print();
}
</script>

<style>
.card{border-radius:16px;overflow:hidden;box-shadow:0 2px 30px hsla(0, 0%, 100%, 1.00);}
 @media print {
  body, .card, .container, .table, .table thead tr, .official-header, .official-footer {
    background: #ffffff !important;   /* putih total */
    color: #000000 !important;        /* teks hitam */
  }

  /* hilangkan warna background dari semua elemen */
  * {
    background: transparent !important;
    box-shadow: none !important;
  }

  /* tabel tetap ada border */
  table.table, .table th, .table td {
    border: 1px solid #000 !important;
  }
}


</style>
<?php require_once '../includes/footer.php'; ?>
