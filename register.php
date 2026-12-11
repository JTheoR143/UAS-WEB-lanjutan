<?php
require 'config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$pesan  = "";
$sukses = false;

if (isset($_POST['daftar'])) {
    $nim  = mysqli_real_escape_string($conn, trim($_POST['username']));
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $pass = $_POST['password'];
    $konf = $_POST['konfirmasi_password'];

    if ($pass !== $konf) {
        $pesan = "Konfirmasi password tidak cocok!";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$nim'");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = "NIM / Username tersebut sudah terdaftar!";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $sql  = "INSERT INTO users (username, password, nama_lengkap, role, status_akademik, jatah_sks) 
                     VALUES ('$nim', '$hash', '$nama', 'mahasiswa', 'Aktif', 24)";
            if (mysqli_query($conn, $sql)) {
                $sukses = true;
                $pesan  = "Registrasi berhasil! Silakan login menggunakan NIM Anda.";
            } else {
                $pesan = "Terjadi kesalahan saat menyimpan data.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Mahasiswa - SIAKAD</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-box">
            <h2>Registrasi Mahasiswa</h2>
            <p class="subtitle">STMIK PESAT NABIRE</p>

            <?php if ($pesan != "") { ?>
                <div class="alert <?= $sukses ? 'alert-success' : 'alert-danger' ?>"><?= $pesan ?></div>
            <?php } ?>

            <form method="POST">
                <div class="form-group">
                    <label>NIM / Username</label>
                    <input type="text" name="username" placeholder="Masukkan NIM Anda" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" placeholder="Masukkan Nama Lengkap" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Buat password baru" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="konfirmasi_password" placeholder="Ulangi password" required>
                </div>
                <button type="submit" name="daftar" class="btn btn-primary btn-block">Daftar Akun</button>
            </form>

            <p style="text-align:center; margin-top:16px; font-size:13.5px; color:#64748b;">
                Sudah punya akun? <a href="index.php"><b>Login di sini</b></a>
            </p>
            <p style="text-align:center; margin-top:8px; font-size:13px;">
                <a href="portal.php" style="color:#64748b;">&larr; Kembali ke Portal Utama</a>
            </p>
        </div>
    </div>
</body>
</html>