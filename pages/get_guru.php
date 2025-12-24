<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['status'=>'fail','msg'=>'ID tidak ada']);
    exit;
}
$id = intval($_GET['id']);
$q = mysqli_query($conn, "SELECT * FROM teachers WHERE id=$id");
if (!$q || mysqli_num_rows($q)==0) {
    echo json_encode(['status'=>'fail','msg'=>'Guru tidak ditemukan']);
    exit;
}
$data = mysqli_fetch_assoc($q);
$data['status'] = 'ok';
echo json_encode($data);