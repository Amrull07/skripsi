<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$nama   = mysqli_real_escape_string($conn, $_POST['nama'] ?? '');
$nip    = mysqli_real_escape_string($conn, $_POST['nip'] ?? '');
$tempat = mysqli_real_escape_string($conn, $_POST['tempat_lahir'] ?? '');
$tanggal= mysqli_real_escape_string($conn, $_POST['tanggal_lahir'] ?? '');
$bidang = mysqli_real_escape_string($conn, $_POST['bidang_tugas'] ?? '');

if (!$nama || !$nip || !$tempat || !$tanggal || !$bidang) {
  echo json_encode(['status'=>'fail','msg'=>'Semua field wajib diisi!']); exit;
}

$q = mysqli_query($conn, "INSERT INTO teachers (nama, nip, tempat_lahir, tanggal_lahir, bidang_tugas) VALUES ('$nama','$nip','$tempat','$tanggal','$bidang')");
if($q) echo json_encode(['status'=>'ok','msg'=>'Guru berhasil ditambah!']);
else   echo json_encode(['status'=>'fail','msg'=>'Gagal tambah guru!']);