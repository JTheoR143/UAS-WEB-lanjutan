<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'dosen', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if (isset($_POST['simpan_presensi']) && in_array($role, ['admin', 'dosen'])) {
    $krs_id = (int)$_POST['krs_id'];
    $pert   = (int)$_POST['pertemuan'];
    $tgl    = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    $cek = mysqli_query($conn, "SELECT id FROM presensi WHERE krs_id=$krs_id AND pertemuan=$pert");
    if (mysqli_num_rows($cek) == 0) {
        mysqli_query($conn, "INSERT INTO presensi (krs_id, pertemuan, tanggal, status) VALUES ($krs_id, $pert, '$tgl', '$status')");
    }
    header("Location: presensi.php");
    exit;
}

if (isset($_GET['hapus']) && $role == 'admin') {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM presensi WHERE id=$id");
    header("Location: presensi.php");
    exit;
}

$filter_dosen = ($role == 'dosen') ? "AND mk.dosen_id = $user_id" : "";
$krs_aktif = mysqli_query($conn, "SELECT krs.id, u.nama_lengkap AS mhs, u.username AS nim, mk.kode_mk, mk.nama_mk 
                                  FROM krs 
                                  JOIN users u ON krs.mahasiswa_id = u.id 
                                  JOIN mata_kuliah mk ON krs.mk_id = mk.id 
                                  WHERE krs.status_acc = 'Disetujui' $filter_dosen");

$where = "";
if ($role == 'mahasiswa') $where = "WHERE krs.mahasiswa_id = $user_id";
elseif ($role == 'dosen') $where = "WHERE mk.dosen_id = $user_id";

$presensi_list = mysqli_query($conn, "SELECT p.*, u.nama_lengkap AS mhs, u.username AS nim, mk.kode_mk, mk.nama_mk 
                                      FROM presensi p 
                                      JOIN krs ON p.krs_id = krs.id 
                                      JOIN users u ON krs.mahasiswa_id = u.id 
                                      JOIN mata_kuliah mk ON krs.mk_id = mk.id 
                                      $where ORDER BY p.tanggal DESC, p.pertemuan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Absensi / Presensi Kuliah - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Absensi / Presensi Perkuliahan</h3>

        <?php if (in_array($role, ['admin', 'dosen'])): ?>
        <div class="form-card">
            <h4 style="margin-bottom:10px;">Input Kehadiran Mahasiswa</h4>
            <form method="POST" class="form-inline">
                <select name="krs_id" required>
                    <option value="">-- Pilih Mahasiswa & Mata Kuliah --</option>
                    <?php while ($k = mysqli_fetch_assoc($krs_aktif)): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['mhs']) ?> (<?= $k['nim'] ?>) - <?= $k['kode_mk'] ?></option>
                    <?php endwhile; ?>
                </select>
                <input type="number" name="pertemuan" placeholder="Pertemuan ke-" min="1" max="16" required style="max-width:140px;">
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required style="max-width:160px;">
                <select name="status" required style="max-width:140px;">
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpha">Alpha</option>
                </select>
                <button type="submit" name="simpan_presensi" class="btn btn-success">Simpan Absensi</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pertemuan</th>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>Status Kehadiran</th>
                        <?php if ($role == 'admin'): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($p = mysqli_fetch_assoc($presensi_list)): ?>
                    <tr>
                        <td><?= date('d-m-Y', strtotime($p['tanggal'])) ?></td>
                        <td>Pertemuan <?= $p['pertemuan'] ?></td>
                        <td><b><?= htmlspecialchars($p['mhs']) ?></b><br><small><?= $p['nim'] ?></small></td>
                        <td><?= $p['kode_mk'] ?> - <?= htmlspecialchars($p['nama_mk']) ?></td>
                        <td>
                            <span class="badge <?= $p['status']=='Hadir'?'badge-success':($p['status']=='Alpha'?'badge-danger':'badge-warning') ?>">
                                <?= $p['status'] ?>
                            </span>
                        </td>
                        <?php if ($role == 'admin'): ?>
                        <td>
                            <a href="?hapus=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data presensi ini?')">Hapus</a>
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