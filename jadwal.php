<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi', 'administrasi', 'dosen', 'mahasiswa']);

$role = $_SESSION['role'];

if (isset($_POST['tambah']) && in_array($role, ['admin', 'kaprodi', 'administrasi'])) {
    $mk_id   = (int)$_POST['mk_id'];
    $hari    = mysqli_real_escape_string($conn, $_POST['hari']);
    $mulai   = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);
    $ruang   = mysqli_real_escape_string($conn, trim($_POST['ruangan']));

    mysqli_query($conn, "INSERT INTO jadwal_kuliah (mk_id, hari, jam_mulai, jam_selesai, ruangan) VALUES ($mk_id, '$hari', '$mulai', '$selesai', '$ruang')");
    header("Location: jadwal.php");
    exit;
}

if (isset($_GET['hapus']) && in_array($role, ['admin', 'kaprodi', 'administrasi'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM jadwal_kuliah WHERE id=$id");
    header("Location: jadwal.php");
    exit;
}

$mk_list = mysqli_query($conn, "SELECT * FROM mata_kuliah");
$jadwal  = mysqli_query($conn, "SELECT j.*, mk.kode_mk, mk.nama_mk, mk.sks, u.nama_lengkap AS dosen 
                                 FROM jadwal_kuliah j 
                                 JOIN mata_kuliah mk ON j.mk_id = mk.id 
                                 LEFT JOIN users u ON mk.dosen_id = u.id 
                                 ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal & Jam Kuliah - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Pengaturan Jam & Jadwal Perkuliahan</h3>

        <?php if (in_array($role, ['admin', 'kaprodi', 'administrasi'])): ?>
        <div class="form-card">
            <h4 style="margin-bottom:10px;">Tambah Jadwal Kuliah</h4>
            <form method="POST" class="form-inline">
                <select name="mk_id" required>
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php while ($mk = mysqli_fetch_assoc($mk_list)): ?>
                        <option value="<?= $mk['id'] ?>"><?= $mk['kode_mk'] ?> - <?= htmlspecialchars($mk['nama_mk']) ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="hari" required style="max-width:140px;">
                    <option value="Senin">Senin</option>
                    <option value="Selasa">Selasa</option>
                    <option value="Rabu">Rabu</option>
                    <option value="Kamis">Kamis</option>
                    <option value="Jumat">Jumat</option>
                    <option value="Sabtu">Sabtu</option>
                </select>
                <input type="time" name="jam_mulai" required style="max-width:130px;">
                <input type="time" name="jam_selesai" required style="max-width:130px;">
                <input type="text" name="ruangan" placeholder="Ruangan (cth: Lab Komputer 1)" required>
                <button type="submit" name="tambah" class="btn btn-success">Simpan Jadwal</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Hari</th>
                        <th>Jam Kuliah</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Dosen Pengampu</th>
                        <th>Ruangan</th>
                        <?php if (in_array($role, ['admin', 'kaprodi', 'administrasi'])): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($j = mysqli_fetch_assoc($jadwal)): ?>
                    <tr>
                        <td><b><?= $j['hari'] ?></b></td>
                        <td><?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></td>
                        <td><?= $j['kode_mk'] ?> - <?= htmlspecialchars($j['nama_mk']) ?></td>
                        <td><?= $j['sks'] ?></td>
                        <td><?= htmlspecialchars($j['dosen'] ?: '-') ?></td>
                        <td><span class="badge badge-neutral"><?= htmlspecialchars($j['ruangan']) ?></span></td>
                        <?php if (in_array($role, ['admin', 'kaprodi', 'administrasi'])): ?>
                        <td>
                            <a href="?hapus=<?= $j['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus jadwal ini?')">Hapus</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>