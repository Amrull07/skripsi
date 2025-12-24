<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$id     = intval($_POST['id'] ?? 0);
$nama   = mysqli_real_escape_string($conn, $_POST['nama'] ?? '');
$nip    = mysqli_real_escape_string($conn, $_POST['nip'] ?? '');
$tempat = mysqli_real_escape_string($conn, $_POST['tempat_lahir'] ?? '');
$tanggal= mysqli_real_escape_string($conn, $_POST['tanggal_lahir'] ?? '');
$bidang = mysqli_real_escape_string($conn, $_POST['bidang_tugas'] ?? '');

if (!$id || !$nama || !$nip || !$tempat || !$tanggal || !$bidang) {
  echo json_encode(['status'=>'fail','msg'=>'Semua field wajib diisi!']); exit;
}

$q = mysqli_query($conn, "UPDATE teachers SET nama='$nama', nip='$nip', tempat_lahir='$tempat', tanggal_lahir='$tanggal', bidang_tugas='$bidang' WHERE id=$id");
if($q) echo json_encode(['status'=>'ok','msg'=>'Guru berhasil diubah!']);
else   echo json_encode(['status'=>'fail','msg'=>'Gagal edit guru!']);