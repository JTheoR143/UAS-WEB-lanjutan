<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi']);

$role = $_SESSION['role'];

if (isset($_POST['tambah'])) {
    $kode  = mysqli_real_escape_string($conn, trim($_POST['kode_mk']));
    $nama  = mysqli_real_escape_string($conn, trim($_POST['nama_mk']));
    $sks   = (int)$_POST['sks'];
    $dosen = !empty($_POST['dosen_id']) ? (int)$_POST['dosen_id'] : "NULL";

    mysqli_query($conn, "INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, dosen_id) VALUES ('$kode', '$nama', $sks, $dosen)");
    header("Location: matkul.php");
    exit;
}

if (isset($_POST['update'])) {
    $id    = (int)$_POST['id'];
    $kode  = mysqli_real_escape_string($conn, trim($_POST['kode_mk']));
    $nama  = mysqli_real_escape_string($conn, trim($_POST['nama_mk']));
    $sks   = (int)$_POST['sks'];
    $dosen = !empty($_POST['dosen_id']) ? (int)$_POST['dosen_id'] : "NULL";

    mysqli_query($conn, "UPDATE mata_kuliah SET kode_mk='$kode', nama_mk='$nama', sks=$sks, dosen_id=$dosen WHERE id=$id");
    header("Location: matkul.php");
    exit;
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM mata_kuliah WHERE id=$id");
    header("Location: matkul.php");
    exit;
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE id=$id"));
}

$dosen_list = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role='dosen'");
$matkul = mysqli_query($conn, "SELECT mk.*, u.nama_lengkap AS nama_dosen FROM mata_kuliah mk LEFT JOIN users u ON mk.dosen_id = u.id ORDER BY mk.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kurikulum & Mata Kuliah - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Kurikulum & Mata Kuliah</h3>

        <div class="form-card">
            <h4 style="margin-bottom:10px;"><?= $edit_data ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah Baru' ?></h4>
            <form method="POST" class="form-inline">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <?php endif; ?>
                <input type="text" name="kode_mk" placeholder="Kode MK (cth: IF301)" value="<?= htmlspecialchars($edit_data['kode_mk'] ?? '') ?>" required style="max-width:160px;">
                <input type="text" name="nama_mk" placeholder="Nama Mata Kuliah" value="<?= htmlspecialchars($edit_data['nama_mk'] ?? '') ?>" required>
                <input type="number" name="sks" placeholder="SKS" value="<?= $edit_data['sks'] ?? 3 ?>" min="1" max="6" required style="max-width:90px;">
                <select name="dosen_id">
                    <option value="">-- Pilih Dosen Pengampu --</option>
                    <?php while ($d = mysqli_fetch_assoc($dosen_list)): ?>
                        <option value="<?= $d['id'] ?>" <?= ($edit_data['dosen_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['nama_lengkap']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" name="<?= $edit_data ? 'update' : 'tambah' ?>" class="btn btn-success">
                    <?= $edit_data ? 'Simpan' : 'Tambah' ?>
                </button>
                <?php if ($edit_data): ?>
                    <a href="matkul.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Dosen Pengampu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($mk = mysqli_fetch_assoc($matkul)): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($mk['kode_mk']) ?></b></td>
                        <td><?= htmlspecialchars($mk['nama_mk']) ?></td>
                        <td><?= $mk['sks'] ?> SKS</td>
                        <td><?= htmlspecialchars($mk['nama_dosen'] ?: 'Belum ditentukan') ?></td>
                        <td>
                            <a href="?edit=<?= $mk['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <a href="?hapus=<?= $mk['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus mata kuliah ini?')">Hapus</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>