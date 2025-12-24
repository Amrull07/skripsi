<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-bootstrap-icons.css">

<?php
// Ambil data guru & kriteria
$guru = mysqli_query($conn, "SELECT * FROM teachers");
$kriteria = mysqli_query($conn, "SELECT * FROM criterias");

$k = [];
while ($row = mysqli_fetch_assoc($kriteria)) $k[] = $row;
$g = [];
while ($row = mysqli_fetch_assoc($guru)) $g[] = $row;

if (count($k) == 0 || count(array_filter($g)) == 0) { // Menambahkan array_filter untuk menangani kemungkinan null/empty rows
    echo '<div class="alert alert-warning">Data guru atau kriteria kosong.</div>';
    include '../includes/footer.php';
    exit;
}

// Matriks keputusan (normalisasi awal untuk TOPSIS)
$matriks = [];
foreach ($g as $guru_data) {
    $row = [];
    foreach ($k as $kri) {
        // Pastikan teacher_id dan criteria_id ada dan valid
        $teacher_id = (int) $guru_data['id'];
        $criteria_id = (int) $kri['id'];
        // Menggunakan ORDER BY id DESC LIMIT 1 untuk mengambil nilai terbaru jika ada beberapa entri
        $q = mysqli_query($conn, "SELECT nilai FROM scores WHERE teacher_id={$teacher_id} AND criteria_id={$criteria_id} ORDER BY id DESC LIMIT 1");
        $v = $q && mysqli_num_rows($q) ? floatval(mysqli_fetch_row($q)[0]) : 0;
        $row[] = $v;
    }
    $matriks[$guru_data['id']] = $row; // Gunakan ID guru sebagai kunci untuk mudah mapping
}

// Normalisasi Matriks (dibagi dengan akar kuadrat jumlah kuadrat kolom)
$normal = [];
$divisor = [];
for ($j = 0; $j < count($k); $j++) {
    $sq = 0;
    foreach ($matriks as $guru_id => $row) $sq += pow($row[$j], 2);
    $d = sqrt($sq);
    $divisor[$j] = $d;
    foreach ($matriks as $guru_id => $row) {
        $normal[$guru_id][$j] = $d ? $row[$j] / $d : 0;
    }
}

// Dikali bobot
$terbobot = [];
foreach ($normal as $guru_id => $row_normal) {
    foreach ($row_normal as $j => $val) {
        $terbobot[$guru_id][$j] = $val * $k[$j]['bobot'];
    }
}

// Solusi ideal dan anti-ideal
$ideal = $anti = [];
for ($j = 0; $j < count($k); $j++) {
    $col = array_column($terbobot, $j); // Ambil kolom ke-j dari matriks terbobot
    if ($k[$j]['tipe'] == 'benefit') {
        $ideal[$j] = max($col);
        $anti[$j] = min($col);
    } else { // Cost
        $ideal[$j] = min($col);
        $anti[$j] = max($col);
    }
}

// Jarak terhadap solusi ideal dan anti-ideal
$Dplus = $Dmin = [];
foreach ($terbobot as $guru_id => $row_terbobot) {
    $Dplus[$guru_id] = $Dmin[$guru_id] = 0;
    foreach ($row_terbobot as $j => $val) {
        $Dplus[$guru_id] += pow($val - $ideal[$j], 2);
        $Dmin[$guru_id] += pow($val - $anti[$j], 2);
    }
    $Dplus[$guru_id] = sqrt($Dplus[$guru_id]);
    $Dmin[$guru_id] = sqrt($Dmin[$guru_id]);
}

// Nilai preferensi
$V = [];
foreach ($g as $guru_data) {
    $guru_id = $guru_data['id'];
    $V[$guru_id] = ($Dplus[$guru_id] + $Dmin[$guru_id]) ? $Dmin[$guru_id] / ($Dplus[$guru_id] + $Dmin[$guru_id]) : 0;
    // Insert or update results for TOPSIS
    mysqli_query($conn, "INSERT INTO results (teacher_id, metode, nilai_akhir, ranking, tanggal)
        VALUES ({$guru_id}, 'topsis', {$V[$guru_id]}, 0, NOW())
        ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir), tanggal=NOW()");
}

// Ranking TOPSIS
// Urutkan nilai V secara menurun dan simpan ranking
arsort($V); // Mengurutkan $V secara descending, mempertahankan ID guru sebagai kunci
$rank = 1;
$guruRankTopsis = []; // Ranking TOPSIS, kunci adalah ID guru
$topsisArrForTable = []; // Array untuk menyimpan data TOPSIS yang sudah terurut untuk perbandingan

// --- START PERBAIKAN: Definisikan $num_top dan $topNTopsisIDs di sini ---
$num_top_eval = 3; // Jumlah guru teratas yang akan dievaluasi (misal top 3)
$topNTopsisIDs = array_slice(array_keys($V), 0, $num_top_eval); // Ambil ID guru dari peringkat teratas
// --- END PERBAIKAN ---

foreach ($V as $guru_id => $nilai_preferensi) {
    mysqli_query($conn, "UPDATE results SET ranking=$rank WHERE teacher_id=$guru_id AND metode='topsis'");
    $guruRankTopsis[$guru_id] = $rank;

    // Temukan nama guru
    $nama_guru_topsis = '';
    foreach ($g as $g_item) {
        if ($g_item['id'] == $guru_id) {
            $nama_guru_topsis = $g_item['nama'];
            break;
        }
    }
    $topsisArrForTable[] = [
        'teacher_id' => $guru_id,
        'nama' => $nama_guru_topsis,
        'nilai_akhir' => $nilai_preferensi,
        'ranking' => $rank
    ];
    $rank++;
}


// Ambil data aktual guru terbaik (1x saja) dari tabel `actual_best_teachers`
$actual_q = mysqli_query($conn, "SELECT teacher_id FROM actual_best_teachers WHERE tahun = YEAR(CURDATE())");
$actual_ids = [];
while($r = mysqli_fetch_assoc($actual_q)) {
    $actual_ids[] = $r['teacher_id'];
}

$evaluasi_data_topsis = [];
foreach ($g as $guru_data) {
    $guru_id = $guru_data['id'];
    $guru_nama = $guru_data['nama'];
    $current_rank_topsis = $guruRankTopsis[$guru_id] ?? '-';
    $nilai_akhir_topsis = $V[$guru_id] ?? 0;

    // Label Aktual: Apakah guru ini termasuk dalam daftar guru terbaik aktual yang diinput manual?
    $is_actual_top = in_array($guru_id, $actual_ids) ? 1 : 0;

    // Prediksi TOPSIS: Apakah guru ini termasuk dalam TOP N guru hasil TOPSIS?
    $is_predicted_top = in_array($guru_id, $topNTopsisIDs) ? 1 : 0;

    $evaluasi_data_topsis[] = [
        'nama' => $guru_nama,
        'nilai_akhir_topsis' => $nilai_akhir_topsis,
        'ranking_topsis' => $current_rank_topsis,
        'is_actual_top' => $is_actual_top, // Ini seharusnya berdasarkan data aktual
        'is_predicted_top' => $is_predicted_top, // Ini adalah hasil prediksi TOPSIS
        'status' => ''
    ];
}


// Urutkan $evaluasi_data_topsis berdasarkan ranking TOPSIS untuk tampilan yang rapi
usort($evaluasi_data_topsis, function($a, $b) {
    $rankA = ($a['ranking_topsis'] == '-') ? PHP_INT_MAX : $a['ranking_topsis'];
    $rankB = ($b['ranking_topsis'] == '-') ? PHP_INT_MAX : $b['ranking_topsis'];
    return $rankA <=> $rankB;
});

// Confusion Matrix (menggunakan hasil TOPSIS murni)
$TP = $TN = $FP = $FN = 0;
foreach ($evaluasi_data_topsis as $key => $item) {
    // Pada konteks evaluasi *akurasi TOPSIS terhadap dirinya sendiri* (seperti yang dijelaskan di bagian 8.1),
    // label "aktual" adalah siapa saja yang masuk top N berdasarkan TOPSIS,
    // dan "prediksi" juga siapa saja yang masuk top N berdasarkan TOPSIS.
    // Jadi $item['is_actual_top'] dan $item['is_predicted_top'] akan selalu sama.
    // Jika Anda ingin membandingkan TOPSIS dengan data aktual dari database,
    // maka $item['is_actual_top'] harus mengambil data dari `actual_best_teachers`.

    // Untuk demo ini, kita asumsikan "aktual" di sini adalah guru yang masuk top N berdasarkan TOPSIS,
    // dan "prediksi" juga guru yang masuk top N berdasarkan TOPSIS.
    // Ini akan menghasilkan akurasi 100% jika `is_actual_top` juga didasarkan pada `$topNTopsisIDs`.
    // Jika `is_actual_top` diambil dari `actual_ids` (tabel `actual_best_teachers`), maka ini adalah
    // evaluasi akurasi TOPSIS dibandingkan dengan data aktual.

    // Saat ini, kode Anda di atas sudah membedakan:
    // $is_actual_top = in_array($guru_id, $actual_ids) ? 1 : 0;
    // $is_predicted_top = in_array($guru_id, $topNTopsisIDs) ? 1 : 0;
    // Jadi ini adalah perbandingan antara TOPSIS dan data aktual.

    $actual = $item['is_actual_top'];
    $predict = $item['is_predicted_top'];

    if ($actual == 1 && $predict == 1) {
        $TP++;
        $evaluasi_data_topsis[$key]['status'] = 'True Positive (TP)';
    } elseif ($actual == 0 && $predict == 0) {
        $TN++;
        $evaluasi_data_topsis[$key]['status'] = 'True Negative (TN)';
    } elseif ($actual == 0 && $predict == 1) {
        $FP++;
        $evaluasi_data_topsis[$key]['status'] = 'False Positive (FP)';
    } elseif ($actual == 1 && $predict == 0) {
        $FN++;
        $evaluasi_data_topsis[$key]['status'] = 'False Negative (FN)';
    }
}

// Hitung Metrik Evaluasi
$total_samples = $TP + $TN + $FP + $FN;
$accuracy_numerator = $TP + $TN;
$accuracy_denominator = max(1, $total_samples);
$accuracy = $accuracy_numerator / $accuracy_denominator;

$precision_numerator = $TP;
$precision_denominator = max(1, ($TP + $FP));
$precision = $precision_numerator / $precision_denominator;

$recall_numerator = $TP;
$recall_denominator = max(1, ($TP + $FN));
$recall = $recall_numerator / $recall_denominator;

$f1_numerator = 2 * ($precision * $recall);
$f1_denominator = ($precision + $recall);
$f1 = ($f1_denominator != 0) ? $f1_numerator / $f1_denominator : 0;

// --- AKHIR BAGIAN AKURASI ---
?>
<div class="container mt-4" id="print-area">
    <h2 class="mb-4 text-center fw-bold">Detail Perhitungan TOPSIS</h2>

    <?php
    function renderTable($judul, $thead, $rows, $extraHeader = '') {
        echo "<div class='card mb-4 shadow border-0'>";
        echo "<div class='card-header topsis-blue fw-semibold d-flex justify-content-between align-items-center'>";
        echo "<span>$judul</span>$extraHeader</div>";
        echo "<div class='card-body p-0'><div class='table-responsive'><table class='table table-bordered mb-0'><thead class='table-light'><tr>";
        foreach ($thead as $th) echo "<th>$th</th>";
        echo "</tr></thead><tbody>";
        foreach ($rows as $row) {
            echo "<tr>";
            foreach ($row as $cell) echo is_numeric($cell) ? "<td class='text-center'>" . round($cell, 4) . "</td>" : "<td>" . htmlspecialchars($cell) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table></div></div></div>";
    }

    $thead1 = array_merge(['Nama Guru'], array_column($k, 'nama_kriteria'));
    $rows1 = [];
    foreach ($g as $guru_data) {
        $rows1[] = array_merge([$guru_data['nama']], $matriks[$guru_data['id']]); // Ambil dari matriks dengan kunci ID
    }
    $printButton = "<button id='btn-print' class='btn btn-light btn-sm d-print-none'><i class='bi bi-printer'></i> Print</button>";
    renderTable("1. Matriks Keputusan", $thead1, $rows1, $printButton);

    $thead2 = ['Nama Guru'];
    foreach ($k as $j => $ki) $thead2[] = $ki['nama_kriteria'] . "<br><small>Pembagi: " . round($divisor[$j], 4) . "</small>";
    $rows2 = [];
    foreach ($g as $guru_data) $rows2[] = array_merge([$guru_data['nama']], $normal[$guru_data['id']]);
    renderTable("2. Matriks Normalisasi", $thead2, $rows2);

    $thead3 = ['Nama Guru'];
    foreach ($k as $ki) $thead3[] = $ki['nama_kriteria'] . "<br><small>Bobot: {$ki['bobot']}</small>";
    $rows3 = [];
    foreach ($g as $guru_data) $rows3[] = array_merge([$guru_data['nama']], $terbobot[$guru_data['id']]);
    renderTable("3. Matriks Terbobot", $thead3, $rows3);

    $thead4 = array_merge(['Tipe'], array_column($k, 'nama_kriteria'));
    $rows4 = [array_merge(['Ideal (+)'], $ideal), array_merge(['Anti-Ideal (-)'], $anti)];
    renderTable("4. Solusi Ideal dan Anti-Ideal", $thead4, $rows4);

    $thead5 = ['Nama Guru', 'D<sup>+</sup>', 'D<sup>-</sup>'];
    $rows5 = [];
    foreach ($g as $guru_data) $rows5[] = [$guru_data['nama'], $Dplus[$guru_data['id']], $Dmin[$guru_data['id']]];
    renderTable("5. Jarak Solusi Ideal Positif & Negatif", $thead5, $rows5);

    $thead6 = ['Nama Guru', 'Nilai Kedekatan (V)'];
    $rows6 = [];
    foreach ($g as $guru_data) $rows6[] = [$guru_data['nama'], $V[$guru_data['id']]];
    renderTable("6. Nilai Preferensi dan Ranking", $thead6, $rows6);

    $thead7 = array_merge(['Nama Guru'], array_column($k, 'nama_kriteria'));
    $thead7[] = 'Nilai Akhir (V<sub>i</sub>)';
    $thead7[] = 'Ranking';
    $rows7 = [];
    // Menggunakan topsisArrForTable yang sudah diurutkan berdasarkan ranking
    foreach ($topsisArrForTable as $row_data) {
        $guru_id_for_display = $row_data['teacher_id'];
        $original_matriks_row = $matriks[$guru_id_for_display];
        $rows7[] = array_merge([$row_data['nama']], $original_matriks_row, [round($row_data['nilai_akhir'], 4), $row_data['ranking']]);
    }
    renderTable("7. Hasil Akhir Perhitungan TOPSIS", $thead7, $rows7);

    if (($best_topsis_guru = reset($topsisArrForTable)) !== false) { // Get the first element (rank 1)
        echo '<div class="alert alert-success mt-3">Guru terbaik berdasarkan TOPSIS: <b>' . htmlspecialchars($best_topsis_guru['nama']) . '</b></div>';
    }
    ?>

    <div class="card mb-5 shadow border-0">
        <div class="card-header topsis-blue fw-bold">8. Evaluasi Akurasi TOPSIS (Detail Perhitungan)</div>
        <div class="card-body">
            <h6 class="fw-semibold">8.1. Penentuan Label Aktual dan Prediksi TOPSIS (Top <?= $num_top_eval ?> Guru)</h6>
            <p class="text-muted small">
                Pada evaluasi ini, "Label Aktual" adalah guru-guru yang terdaftar sebagai guru terbaik **secara manual (aktual)** dari database (tabel `actual_best_teachers`). "Prediksi TOPSIS" adalah guru-guru yang masuk dalam peringkat top <?= $num_top_eval ?> berdasarkan hasil perhitungan TOPSIS. Akurasi di sini mengukur seberapa baik metode TOPSIS dalam memprediksi guru terbaik yang sebenarnya.
            </p>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <th>Nilai Akhir TOPSIS</th>
                            <th>Ranking TOPSIS</th>
                            <th>Label Aktual (Top Aktual: 1=Ya, 0=Tidak)</th>
                            <th>Prediksi TOPSIS (Top <?= $num_top_eval ?>: 1=Ya, 0=Tidak)</th>
                            <th>Status (TP/FP/FN/TN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluasi_data_topsis as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= round($item['nilai_akhir_topsis'], 4) ?></td>
                                <td><?= $item['ranking_topsis'] ?></td>
                                <td><?= $item['is_actual_top'] ?></td>
                                <td><?= $item['is_predicted_top'] ?></td>
                                <td><?= $item['status'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="fw-semibold mt-4">8.2. Confusion Matrix</h6>
            <p>Berdasarkan perbandingan di atas, diperoleh nilai-nilai untuk Confusion Matrix:</p>
            <table class="table table-bordered text-center mb-4">
                <thead class="table-light">
                    <tr><th>TP (True Positives)</th><th>FP (False Positives)</th><th>FN (False Negatives)</th><th>TN (True Negatives)</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= $TP ?></td>
                        <td><?= $FP ?></td>
                        <td><?= $FN ?></td>
                        <td><?= $TN ?></td>
                    </tr>
                </tbody>
            </table>
            <ul>
                <li><strong>TP (True Positives):</strong> Jumlah guru yang seharusnya masuk Top Aktual DAN berhasil diprediksi masuk Top <?= $num_top_eval ?> oleh TOPSIS. (<?= $TP ?> guru)</li>
                <li><strong>FP (False Positives):</strong> Jumlah guru yang seharusnya TIDAK masuk Top Aktual TAPI salah diprediksi masuk Top <?= $num_top_eval ?> oleh TOPSIS. (<?= $FP ?> guru)</li>
                <li><strong>FN (False Negatives):</strong> Jumlah guru yang seharusnya masuk Top Aktual TAPI salah diprediksi TIDAK masuk Top <?= $num_top_eval ?> oleh TOPSIS. (<?= $FN ?> guru)</li>
                <li><strong>TN (True Negatives):</strong> Jumlah guru yang seharusnya TIDAK masuk Top Aktual DAN berhasil diprediksi TIDAK masuk Top <?= $num_top_eval ?> oleh TOPSIS. (<?= $TN ?> guru)</li>
            </ul>

            <h6 class="fw-semibold mt-4">8.3. Perhitungan Metrik Akurasi</h6>
            <div class="mb-3">
                <p><strong>Accuracy (Akurasi):</strong> Mengukur proporsi total prediksi yang benar dari semua kasus.</p>
                <p class="mb-1">Rumus: $${(TP + TN) / (TP + TN + FP + FN)}$$</p>
                <p>Perhitungan: $${(<?= $TP ?> + <?= $TN ?>) / (<?= $TP ?> + <?= $TN ?> + <?= $FP ?> + <?= $FN ?>)} = {<?= $accuracy_numerator ?> / <?= $accuracy_denominator ?>} = \mathbf{<?= round($accuracy, 4) ?>}$$</p>
            </div>

            <div class="mb-3">
                <p><strong>Precision (Presisi):</strong> Mengukur proporsi prediksi positif yang benar.</p>
                <p class="mb-1">Rumus: $${TP / (TP + FP)}$$</p>
                <p>Perhitungan: $${<?= $TP ?> / (<?= $TP ?> + <?= $FP ?>)} = {<?= $precision_numerator ?> / <?= $precision_denominator ?>} = \mathbf{<?= round($precision, 4) ?>}$$</p>
            </div>

            <div class="mb-3">
                <p><strong>Recall (Sensitivitas):</strong> Mengukur proporsi positif aktual yang teridentifikasi dengan benar.</p>
                <p class="mb-1">Rumus: $${TP / (TP + FN)}$$</p>
                <p>Perhitungan: $${<?= $TP ?> / (<?= $TP ?> + <?= $FN ?>)} = {<?= $recall_numerator ?> / <?= $recall_denominator ?>} = \mathbf{<?= round($recall, 4) ?>}$$</p>
            </div>

            <div class="mb-3">
                <p><strong>F1 Score:</strong> Rata-rata harmonik dari Precision dan Recall.</p>
                <p class="mb-1">Rumus: $${2 \times (Precision \times Recall) / (Precision + Recall)}$$</p>
                <p>Perhitungan: $${2 \times (<?= round($precision, 4) ?> \times <?= round($recall, 4) ?>) / (<?= round($precision, 4) ?> + <?= round($recall, 4) ?>)} = {<?= round($f1_numerator, 4) ?> / <?= round($f1_denominator, 4) ?>} = \mathbf{<?= round($f1, 4) ?>}$$</p>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript" id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btn-print');
    if (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    }
});
</script>

<style>
.card { border-radius: 16px; overflow: hidden; box-shadow: 0 2px 30px rgba(80,160,120,0.07); }
.card-header { font-size: 1.15rem; letter-spacing: .02em; }
.topsis-blue { background: linear-gradient(90deg,#4e73df 0%, #1cc8ee 100%) !important; color: #fff !important; }
.table th, .table td { vertical-align: middle !important; font-size: 1rem; }
@media print {
    body * { visibility: hidden !important; }
    #print-area, #print-area * { visibility: visible !important; }
    #print-area { position: absolute !important; left: 0; top: 0; width: 100vw; background: #fff !important; }
    .btn, .d-print-none { display: none !important; }
    .card { box-shadow: none !important; border-radius: 0 !important; }
    .table-responsive { overflow: visible !important; }
}
</style>

<?php include '../includes/footer.php'; ?>