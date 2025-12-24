<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

<?php
$guru = mysqli_query($conn, "SELECT * FROM teachers");
$kriteria = mysqli_query($conn, "SELECT * FROM criterias");
$k = [];
while($row = mysqli_fetch_assoc($kriteria)) {
    $resMax = mysqli_query($conn, "SELECT MAX(bobot) as max_bobot FROM sub_criterias WHERE criteria_id = " . $row['id']);
    $maxBobot = mysqli_fetch_assoc($resMax)['max_bobot'] ?? 1;
    $row['max_sub'] = floatval($maxBobot);
    $k[] = $row;
}

$g = [];
while($row = mysqli_fetch_assoc($guru)) $g[] = $row;

if(count($k) == 0 || count($g) == 0) {
    echo '<div class="alert alert-warning">Data guru atau kriteria kosong.</div>';
    include '../includes/footer.php';
    exit;
}

$matriks = [];
foreach ($g as $guru_item) {
    $row = [];
    foreach($k as $kri) {
        $q = mysqli_query($conn, "SELECT nilai FROM scores WHERE teacher_id={$guru_item['id']} AND criteria_id={$kri['id']} ORDER BY id DESC LIMIT 1");
        $v = $q && mysqli_num_rows($q) ? floatval(mysqli_fetch_row($q)[0]) : 0;
        $row[] = $v;
    }
    $matriks[$guru_item['id']] = $row;
}

$normal = [];
foreach ($matriks as $id => $row) {
    foreach ($row as $j => $val) {
        $normal[$id][$j] = ($k[$j]['max_sub'] != 0) ? $val / $k[$j]['max_sub'] : 0;
    }
}

$terbobot = [];
foreach ($normal as $id => $row) {
    foreach ($row as $j => $val) {
        $terbobot[$id][$j] = $val * $k[$j]['bobot'];
    }
}

$V = [];
foreach ($terbobot as $id => $row) {
    $V[$id] = array_sum($row);
    mysqli_query($conn,"INSERT INTO results (teacher_id, metode, nilai_akhir, ranking, tanggal)
        VALUES ($id, 'saw', {$V[$id]}, 0, NOW())
        ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir), tanggal=NOW()");
}

arsort($V);
$rank = 1;
$guruRank = [];
foreach ($V as $id => $val) {
    mysqli_query($conn,"UPDATE results SET ranking=$rank WHERE teacher_id=$id AND metode='saw'");
    $guruRank[$id] = $rank;
    $rank++;
}

$num_top = 3;
$top_guru_ids = array_slice(array_keys($V), 0, $num_top);

// Ambil data aktual guru terbaik (1x saja)
$actual_q = mysqli_query($conn, "SELECT teacher_id FROM actual_best_teachers WHERE tahun = YEAR(CURDATE())");
$actual_ids = [];
while($r = mysqli_fetch_assoc($actual_q)) {
    $actual_ids[] = $r['teacher_id'];
}

$evaluasi_data = [];
foreach ($g as $guru_data) {
    $guru_id = $guru_data['id'];
    $guru_nama = $guru_data['nama'];
    $current_rank = $guruRank[$guru_id] ?? '-';

    $is_actual_top = in_array($guru_id, $actual_ids) ? 1 : 0;
    $is_predicted_top = in_array($guru_id, $top_guru_ids) ? 1 : 0;

    $evaluasi_data[] = [
        'nama' => $guru_nama,
        'nilai_akhir_saw' => $V[$guru_id] ?? 0,
        'ranking_saw' => $current_rank,
        'is_actual_top' => $is_actual_top,
        'is_predicted_top' => $is_predicted_top,
        'status' => ''
    ];
}

usort($evaluasi_data, function($a, $b) {
    $rankA = ($a['ranking_saw'] == '-') ? PHP_INT_MAX : $a['ranking_saw'];
    $rankB = ($b['ranking_saw'] == '-') ? PHP_INT_MAX : $b['ranking_saw'];
    return $rankA <=> $rankB;
});

$TP = $TN = $FP = $FN = 0;
foreach ($evaluasi_data as $key => $item) {
    $actual = $item['is_actual_top'];
    $predict = $item['is_predicted_top'];

    if ($actual == 1 && $predict == 1) {
        $TP++;
        $evaluasi_data[$key]['status'] = 'True Positive (TP)';
    } elseif ($actual == 0 && $predict == 0) {
        $TN++;
        $evaluasi_data[$key]['status'] = 'True Negative (TN)';
    } elseif ($actual == 0 && $predict == 1) {
        $FP++;
        $evaluasi_data[$key]['status'] = 'False Positive (FP)';
    } elseif ($actual == 1 && $predict == 0) {
        $FN++;
        $evaluasi_data[$key]['status'] = 'False Negative (FN)';
    }
}

$total_samples = $TP + $TN + $FP + $FN;
$accuracy = ($TP + $TN) / max(1, $total_samples);
$precision = $TP / max(1, ($TP + $FP));
$recall = $TP / max(1, ($TP + $FN));
$f1 = ($precision + $recall) != 0 ? (2 * ($precision * $recall)) / ($precision + $recall) : 0;


// 3. Menghitung Metrik Evaluasi
$total_samples = $TP + $TN + $FP + $FN;

// Accuracy
$accuracy_numerator = $TP + $TN;
$accuracy_denominator = max(1, $total_samples);
$accuracy = $accuracy_numerator / $accuracy_denominator;

// Precision
$precision_numerator = $TP;
$precision_denominator = max(1, ($TP + $FP));
$precision = $precision_numerator / $precision_denominator;

// Recall
$recall_numerator = $TP;
$recall_denominator = max(1, ($TP + $FN));
$recall = $recall_numerator / $recall_denominator;

// F1 Score
$f1_numerator = 2 * ($precision * $recall);
$f1_denominator = ($precision + $recall);
$f1 = ($f1_denominator != 0) ? $f1_numerator / $f1_denominator : 0;
?>

<div class="container mt-4" id="print-area">
    <h2 class="mb-4 text-center fw-bold">Detail Perhitungan SAW</h2>

    <div class="card mb-4 shadow border-0">
        <div class="card-header saw-blue d-flex justify-content-between align-items-center">
            <span>1. Matriks Keputusan (Nilai Asli)</span>
            <span class="d-print-none">
                <button id="btn-print" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print</button>
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="tabelKeputusan" class="table table-bordered table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <?php foreach($k as $ki): ?>
                                <th><?= htmlspecialchars($ki['nama_kriteria']) ?><br><small>(<?= $ki['tipe']=='benefit'?'Benefit':'Cost' ?>)</small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($g as $guru_item): ?>
                            <tr>
                                <td><?= htmlspecialchars($guru_item['nama']) ?></td>
                                <?php foreach($matriks[$guru_item['id']] as $val): ?>
                                    <td class="text-center"><?= round($val, 4) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow border-0">
        <div class="card-header saw-blue">2. Matriks Normalisasi</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <?php foreach($k as $ki): ?>
                                <th><?= htmlspecialchars($ki['nama_kriteria']) ?><br><small>(Max: <?= $ki['max_sub'] ?>)</small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($g as $guru_item): ?>
                            <tr>
                                <td><?= htmlspecialchars($guru_item['nama']) ?></td>
                                <?php foreach($normal[$guru_item['id']] as $val): ?>
                                    <td class="text-center"><?= round($val,4) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow border-0">
        <div class="card-header saw-blue">3. Matriks Terbobot (Normalisasi × Bobot)</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <?php foreach($k as $ki): ?>
                                <th><?= htmlspecialchars($ki['nama_kriteria']) ?><br><small>(Bobot: <?= $ki['bobot'] ?>)</small></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($g as $guru_item): ?>
                            <tr>
                                <td><?= htmlspecialchars($guru_item['nama']) ?></td>
                                <?php foreach($terbobot[$guru_item['id']] as $val): ?>
                                    <td class="text-center"><?= round($val, 4) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4 shadow border-0">
        <div class="card-header saw-blue">4. Hasil Akhir Perhitungan SAW</div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabelSAW" class="table table-bordered table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <?php foreach($k as $ki): ?><th><?= htmlspecialchars($ki['nama_kriteria']) ?></th><?php endforeach; ?>
                            <th>Nilai Akhir</th>
                            <th>Ranking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($g as $guru_item): ?>
                            <tr>
                                <td><?= htmlspecialchars($guru_item['nama']) ?></td>
                                <?php foreach($matriks[$guru_item['id']] as $val): ?><td><?= round($val,2) ?></td><?php endforeach; ?>
                                <td><?= round($V[$guru_item['id']],4) ?></td>
                                <td><?= $guruRank[$guru_item['id']] ?? '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
            $bestId = array_search(1, $guruRank);
            if ($bestId !== false) {
                $bestGuru = array_filter($g, fn($x) => $x['id'] == $bestId);
                $bestGuru = array_values($bestGuru)[0];
                echo '<div class="alert alert-success mt-3">Guru terbaik berdasarkan SAW: <b>' . htmlspecialchars($bestGuru['nama']) . '</b></div>';
            }
            ?>
        </div>
    </div>

    <div class="card mb-5 shadow border-0">
        <div class="card-header saw-blue">5. Evaluasi Akurasi SAW (Detail Perhitungan)</div>
        <div class="card-body">
            <h6 class="fw-semibold">5.1. Penentuan Label Aktual dan Prediksi (Top <?= $num_top ?> Guru)</h6>
            <p class="text-muted small">
                Pada evaluasi internal ini, "Label Aktual" adalah guru-guru yang masuk dalam peringkat top <?= $num_top ?> menurut hasil SAW. "Prediksi" juga merupakan guru-guru yang masuk dalam peringkat top <?= $num_top ?> menurut hasil SAW itu sendiri. Oleh karena itu, label aktual dan prediksi akan selalu sama.
            </p>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Guru</th>
                            <th>Nilai Akhir SAW</th>
                            <th>Ranking SAW</th>
                            <th>Label Aktual (Top <?= $num_top ?>: 1=Ya, 0=Tidak)</th>
                            <th>Prediksi (Top <?= $num_top ?>: 1=Ya, 0=Tidak)</th>
                            <th>Status (TP/FP/FN/TN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluasi_data as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= round($item['nilai_akhir_saw'], 4) ?></td>
                                <td><?= $item['ranking_saw'] ?></td>
                                <td><?= $item['is_actual_top'] ?></td>
                                <td><?= $item['is_predicted_top'] ?></td>
                                <td><?= $item['status'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="fw-semibold mt-4">5.2. Confusion Matrix</h6>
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
                <li><strong>TP (True Positives):</strong> Jumlah guru yang seharusnya masuk Top <?= $num_top ?> DAN berhasil diprediksi masuk Top <?= $num_top ?>. (<?= $TP ?> guru)</li>
                <li><strong>FP (False Positives):</strong> Jumlah guru yang seharusnya TIDAK masuk Top <?= $num_top ?> TAPI salah diprediksi masuk Top <?= $num_top ?>. (<?= $FP ?> guru)</li>
                <li><strong>FN (False Negatives):</strong> Jumlah guru yang seharusnya masuk Top <?= $num_top ?> TAPI salah diprediksi TIDAK masuk Top <?= $num_top ?>. (<?= $FN ?> guru)</li>
                <li><strong>TN (True Negatives):</strong> Jumlah guru yang seharusnya TIDAK masuk Top <?= $num_top ?> DAN berhasil diprediksi TIDAK masuk Top <?= $num_top ?>. (<?= $TN ?> guru)</li>
            </ul>

            <h6 class="fw-semibold mt-4">5.3. Perhitungan Metrik Akurasi</h6>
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

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
<script>
$(document).ready(function() {
    $('#tabelKeputusan, #tabelSAW').DataTable({
        dom: 't',
        ordering: false,
        paging: false,
        searching: false,
        language: { emptyTable: "Tidak ada data" }
    });
    // Jika Anda ingin tabel akurasi juga diurutkan oleh DataTables, Anda bisa menginisialisasinya juga
    // Misalnya, berikan ID pada tabel akurasi dan inisialisasi DataTables dengan ordering: [[2, 'asc']] untuk kolom ranking

    $('#btn-print').on('click', function() {
        window.print();
    });
});
</script>
<style>
.card { border-radius: 16px; overflow: hidden; box-shadow: 0 2px 30px rgba(80,160,120,0.07); }
.card-header { font-size: 1.15rem; letter-spacing: .02em; }
.saw-blue { background: linear-gradient(90deg,#fa709a 0%, #fee140 100%) !important; color: #17325c !important; }
.table th, .table td { vertical-align: middle !important; font-size: 1rem; }
@media print {
    body * { visibility: hidden !important; }
    #print-area, #print-area * { visibility: visible !important; }
    #print-area { position: absolute !important; left: 0; top: 0; width: 100vw; background: #fff !important; }
    #btn-print, .d-print-none, .dataTables_filter, .dataTables_length, .dataTables_info, .dataTables_paginate {
        display: none !important;
    }
    .card { box-shadow: none !important; border-radius: 0 !important; }
}
</style>

<?php include '../includes/footer.php'; ?>