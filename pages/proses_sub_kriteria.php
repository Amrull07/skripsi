<?php
require_once '../includes/config.php';

$aksi = $_POST['aksi'] ?? '';
$id = intval($_POST['id'] ?? 0);
$cid = intval($_POST['criteria_id'] ?? 0);
$nama = mysqli_real_escape_string($conn, $_POST['nama_subkriteria'] ?? '');
$bobot = floatval($_POST['bobot'] ?? 0);

if (!$cid || !$nama || !$bobot) {
  header("Location: sub_kriteria.php?notif=fail");
  exit;
}

if ($aksi === 'tambah') {
  $q = mysqli_query($conn, "INSERT INTO sub_criterias (criteria_id, nama_subkriteria, bobot) VALUES ($cid, '$nama', $bobot)");
  $notif = $q ? "add" : "fail";
} elseif ($aksi === 'edit') {
  $q = mysqli_query($conn, "UPDATE sub_criterias SET criteria_id=$cid, nama_subkriteria='$nama', bobot=$bobot WHERE id=$id");
  $notif = $q ? "edit" : "fail";
} else {
  $notif = "fail";
}

header("Location: sub_kriteria.php?notif=$notif");
exit;
