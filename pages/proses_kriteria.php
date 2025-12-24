<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$aksi = $_POST['aksi'] ?? '';
$nama = mysqli_real_escape_string($conn, $_POST['nama_kriteria'] ?? '');
$bobot = floatval($_POST['bobot'] ?? 0);
$tipe = mysqli_real_escape_string($conn, $_POST['tipe'] ?? '');

if (!$nama || !$bobot || !$tipe) {
  echo json_encode(['status'=>'fail','msg'=>'Semua field wajib diisi!']); exit;
}

if($aksi == 'tambah') {
  $q = mysqli_query($conn, "INSERT INTO criterias (nama_kriteria, bobot, tipe) VALUES ('$nama',$bobot,'$tipe')");
  if($q) echo json_encode(['status'=>'ok','msg'=>'Kriteria berhasil ditambah!']);
  else echo json_encode(['status'=>'fail','msg'=>'Gagal tambah kriteria!']);
}
elseif($aksi == 'edit') {
  $id = intval($_POST['id'] ?? 0);
  $q = mysqli_query($conn, "UPDATE criterias SET nama_kriteria='$nama', bobot=$bobot, tipe='$tipe' WHERE id=$id");
  if($q) echo json_encode(['status'=>'ok','msg'=>'Kriteria berhasil diubah!']);
  else echo json_encode(['status'=>'fail','msg'=>'Gagal edit kriteria!']);
}
else {
  echo json_encode(['status'=>'fail','msg'=>'Aksi tidak valid!']);
}