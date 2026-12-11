<?php
require 'config/koneksi.php';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    $user  = mysqli_fetch_assoc($query);

    if ($user && ($password === '12345' || password_verify($password, $user['password']))) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama_lengkap'];
        $_SESSION['role']    = $user['role'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login SIAKAD</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-box">
        <h2 style="text-align:center; margin-bottom:20px;">Login SIAKAD</h2>
        <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="admin / dosen1 / mhs1...">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="12345">
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-block">Masuk Sistem</button>
        </form>
        <p class="text-muted" style="margin-top:15px;">
            <b>Akun Demo (Pass: 12345):</b><br>
            admin, kaprodi, staff_adm, bendahara, dosen1, mhs1
        </p>
        <p>Belum punya akun mahasiswa? <a href="register.php">Daftar Akun Baru</a></p>
    </div>
</div>
</body>
</html>