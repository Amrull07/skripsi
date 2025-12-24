<?php
session_start();
require_once '../includes/config.php';

if (isset($_POST['login'])) {
  $username = $_POST['username'];
  $password = md5($_POST['password']);
  $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
  $data = mysqli_fetch_assoc($q);
  if ($data) {
    $_SESSION['login'] = true;
    $_SESSION['username'] = $data['username'];
    $_SESSION['role'] = $data['role'];
    $_SESSION['login_success'] = true;
    header('Location: dashboard.php');
    exit;
  } else {
    $error = "Username / Password salah!";
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>SPK EVALUASI KINERJA GURU SDN KALAPIAN 2</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="assets/img/favicon.png" type="image/png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(to right, #f8f9fa, #e9ecef);
      font-family: 'Segoe UI', sans-serif;
    }
    .login-card {
      border: none;
      border-radius: 15px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
      padding: 2rem;
    }
    .form-control {
      border-radius: 10px;
    }
    .btn-primary {
      border-radius: 10px;
    }
    .title {
      font-size: 1.4rem;
      font-weight: 600;
      color: #333;
    }
    .subtitle {
      font-size: 1rem;
      color: #6c757d;
      margin-bottom: 1.5rem;
    }
    .logo-text-container {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .logo-text-container img {
      height: 60px;
      width: 60px;
      object-fit: contain;
    }
  </style>
</head>
<body>
<div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
  <div class="login-card bg-white" style="width: 100%; max-width: 400px;">
    <div class="logo-text-container">
        <img src="../assets/img/logo.png" alt="Logo Sekolah">
      <div>
        <div class="title">SPK Evaluasi Kinerja Guru</div>
        <div class="subtitle">SDN Kalapian 2</div>
      </div>
    </div>
    <?php if (isset($error)) echo "<div class='alert alert-danger text-center'>$error</div>"; ?>
    <form method="post">
      <div class="mb-3">
        <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
      </div>
      <div class="mb-3">
        <input type="password" name="password" class="form-control" placeholder="Password" required>
      </div>
      <div class="d-grid">
        <button type="submit" name="login" class="btn btn-primary">Masuk</button>
      </div>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
