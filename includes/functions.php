<?php
// ========================================
// Fungsi SAW (diambil dari saw.php)
// ========================================
function hitung_saw($conn) {
    $guru = mysqli_query($conn, "SELECT * FROM teachers");
    $kriteria = mysqli_query($conn, "SELECT * FROM criterias");
    $k = [];
    while($row = mysqli_fetch_assoc($kriteria)) {
        $resMax = mysqli_query($conn, "SELECT MAX(bobot) as max_bobot 
                                       FROM sub_criterias 
                                       WHERE criteria_id = " . $row['id']);
        $maxBobot = mysqli_fetch_assoc($resMax)['max_bobot'] ?? 1;
        $row['max_sub'] = floatval($maxBobot);
        $k[] = $row;
    }

    $g = [];
    while($row = mysqli_fetch_assoc($guru)) $g[] = $row;

    if(count($k) == 0 || count($g) == 0) return;

    // Matriks keputusan
    $matriks = [];
    foreach ($g as $guru_item) {
        $row = [];
        foreach($k as $kri) {
            $q = mysqli_query($conn, "SELECT nilai FROM scores 
                                       WHERE teacher_id={$guru_item['id']} 
                                       AND criteria_id={$kri['id']} 
                                       ORDER BY id DESC LIMIT 1");
            $v = $q && mysqli_num_rows($q) ? floatval(mysqli_fetch_row($q)[0]) : 0;
            $row[] = $v;
        }
        $matriks[$guru_item['id']] = $row;
    }

    // Normalisasi
    $normal = [];
    foreach ($matriks as $id => $row) {
        foreach ($row as $j => $val) {
            $normal[$id][$j] = ($k[$j]['max_sub'] != 0) ? $val / $k[$j]['max_sub'] : 0;
        }
    }

    // Normalisasi terbobot
    $terbobot = [];
    foreach ($normal as $id => $row) {
        foreach ($row as $j => $val) {
            $terbobot[$id][$j] = $val * $k[$j]['bobot'];
        }
    }

    // Nilai akhir SAW
    $V = [];
    foreach ($terbobot as $id => $row) {
        $V[$id] = array_sum($row);
        mysqli_query($conn,"INSERT INTO results (teacher_id, metode, nilai_akhir, ranking, tanggal)
            VALUES ($id, 'saw', {$V[$id]}, 0, NOW())
            ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir), tanggal=NOW()");
    }

    // Ranking
    arsort($V);
    $rank = 1;
    foreach ($V as $id => $val) {
        mysqli_query($conn,"UPDATE results SET ranking=$rank WHERE teacher_id=$id AND metode='saw'");
        $rank++;
    }
}

// ========================================
// Fungsi TOPSIS (diambil dari topsis.php)
// ========================================
function hitung_topsis($conn) {
    $guru = mysqli_query($conn, "SELECT * FROM teachers");
    $kriteria = mysqli_query($conn, "SELECT * FROM criterias");

    $k = [];
    while ($row = mysqli_fetch_assoc($kriteria)) $k[] = $row;
    $g = [];
    while ($row = mysqli_fetch_assoc($guru)) $g[] = $row;

    if (count($k) == 0 || count($g) == 0) return;

    // Matriks keputusan
    $matriks = [];
    foreach ($g as $guru_data) {
        $row = [];
        foreach ($k as $kri) {
            $teacher_id = (int) $guru_data['id'];
            $criteria_id = (int) $kri['id'];
            $q = mysqli_query($conn, "SELECT nilai FROM scores 
                                       WHERE teacher_id={$teacher_id} 
                                       AND criteria_id={$criteria_id} 
                                       ORDER BY id DESC LIMIT 1");
            $v = $q && mysqli_num_rows($q) ? floatval(mysqli_fetch_row($q)[0]) : 0;
            $row[] = $v;
        }
        $matriks[$guru_data['id']] = $row;
    }

    // Normalisasi matriks
    $normal = [];
    $divisor = [];
    for ($j = 0; $j < count($k); $j++) {
        $sq = 0;
        foreach ($matriks as $row) $sq += pow($row[$j], 2);
        $d = sqrt($sq);
        $divisor[$j] = $d;
        foreach ($matriks as $guru_id => $row) {
            $normal[$guru_id][$j] = $d ? $row[$j] / $d : 0;
        }
    }

    // Matriks terbobot
    $terbobot = [];
    foreach ($normal as $guru_id => $row_normal) {
        foreach ($row_normal as $j => $val) {
            $terbobot[$guru_id][$j] = $val * $k[$j]['bobot'];
        }
    }

    // Solusi ideal dan anti-ideal
    $ideal = $anti = [];
    for ($j = 0; $j < count($k); $j++) {
        $col = array_column($terbobot, $j);
        if ($k[$j]['tipe'] == 'benefit') {
            $ideal[$j] = max($col);
            $anti[$j] = min($col);
        } else {
            $ideal[$j] = min($col);
            $anti[$j] = max($col);
        }
    }

    // Jarak ke solusi ideal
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
        $V[$guru_id] = ($Dplus[$guru_id] + $Dmin[$guru_id]) 
            ? $Dmin[$guru_id] / ($Dplus[$guru_id] + $Dmin[$guru_id]) : 0;

        mysqli_query($conn, "INSERT INTO results (teacher_id, metode, nilai_akhir, ranking, tanggal)
            VALUES ({$guru_id}, 'topsis', {$V[$guru_id]}, 0, NOW())
            ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir), tanggal=NOW()");
    }

    // Ranking
    arsort($V);
    $rank = 1;
    foreach ($V as $guru_id => $nilai_preferensi) {
        mysqli_query($conn, "UPDATE results SET ranking=$rank WHERE teacher_id=$guru_id AND metode='topsis'");
        $rank++;
    }
}
