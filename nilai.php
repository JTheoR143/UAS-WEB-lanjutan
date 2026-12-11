<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'dosen', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

function hitung_huruf($angka) {
    if ($angka >= 85) return 'A';
    if ($angka >= 70) return 'B';
    if ($angka >= 55) return 'C';
    if ($angka >= 40) return 'D';
    return 'E';
}

// CREATE / UPDATE NILAI (Dosen: hanya jika belum ada nilai; Admin: bebas ubah)
if (isset($_POST['simpan_nilai']) && in_array($role, ['admin', 'dosen'])) {
    $krs_id = (int)$_POST['krs_id'];
    $angka  = (float)$_POST['nilai_angka'];
    $huruf  = hitung_huruf($angka);

    $cek = mysqli_query($conn, "SELECT id FROM nilai WHERE krs_id=$krs_id");
    if (mysqli_num_rows($cek) == 0) {
        mysqli_query($conn, "INSERT INTO nilai (krs_id, nilai_angka, nilai_huruf) VALUES ($krs_id, $angka, '$huruf')");
    } elseif ($role == 'admin') {
        mysqli_query($conn, "UPDATE nilai SET nilai_angka=$angka, nilai_huruf='$huruf' WHERE krs_id=$krs_id");
    } else {
        die("Akses ditolak: Nilai sudah dikunci permanen setelah disimpan!");
    }
    header("Location: nilai.php");
    exit;
}

if (isset($_GET['hapus']) && $role == 'admin') {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM nilai WHERE id=$id");
    header("Location: nilai.php");
    exit;
}

$filter_dosen = ($role == 'dosen') ? "AND mk.dosen_id = $user_id AND n.id IS NULL" : "";
$krs_nilai = mysqli_query($conn, "SELECT krs.id, u.nama_lengkap AS mhs, u.username AS nim, mk.kode_mk, mk.nama_mk 
                                  FROM krs 
                                  JOIN users u ON krs.mahasiswa_id = u.id 
                                  JOIN mata_kuliah mk ON krs.mk_id = mk.id 
                                  LEFT JOIN nilai n ON krs.id = n.krs_id
                                  WHERE krs.status_acc = 'Disetujui' $filter_dosen");

$where = "";
if ($role == 'mahasiswa') $where = "WHERE krs.mahasiswa_id = $user_id";
elseif ($role == 'dosen') $where = "WHERE mk.dosen_id = $user_id";

$nilai_list = mysqli_query($conn, "SELECT n.*, u.nama_lengkap AS mhs, u.username AS nim, mk.kode_mk, mk.nama_mk, mk.sks 
                                   FROM nilai n 
                                   JOIN krs ON n.krs_id = krs.id 
                                   JOIN users u ON krs.mahasiswa_id = u.id 
                                   JOIN mata_kuliah mk ON krs.mk_id = mk.id 
                                   $where ORDER BY n.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Nilai Semester - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Input & Hasil Nilai Semester</h3>

        <?php if (in_array($role, ['admin', 'dosen'])): ?>
        <div class="form-card">
            <h4 style="margin-bottom:10px;"><?= $role == 'dosen' ? 'Input Nilai (Terkunci Permanen Setelah Disimpan)' : 'Input / Koreksi Nilai Mahasiswa' ?></h4>
            <form method="POST" class="form-inline">
                <select name="krs_id" required>
                    <option value="">-- Pilih Mahasiswa & Mata Kuliah --</option>
                    <?php while ($k = mysqli_fetch_assoc($krs_nilai)): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['mhs']) ?> (<?= $k['nim'] ?>) - <?= $k['kode_mk'] ?> <?= htmlspecialchars($k['nama_mk']) ?></option>
                    <?php endwhile; ?>
                </select>
                <input type="number" step="0.01" min="0" max="100" name="nilai_angka" placeholder="Nilai Angka (0-100)" required style="max-width:180px;">
                <button type="submit" name="simpan_nilai" class="btn btn-success">Simpan Nilai</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Angka</th>
                        <th>Nilai Huruf</th>
                        <th>Status</th>
                        <?php if ($role == 'admin'): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($n = mysqli_fetch_assoc($nilai_list)): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($n['mhs']) ?></b><br><small><?= $n['nim'] ?></small></td>
                        <td><?= $n['kode_mk'] ?> - <?= htmlspecialchars($n['nama_mk']) ?></td>
                        <td><?= $n['sks'] ?></td>
                        <td><?= number_format($n['nilai_angka'], 2) ?></td>
                        <td><span class="badge <?= in_array($n['nilai_huruf'], ['A','B'])?'badge-success':($n['nilai_huruf']=='C'?'badge-warning':'badge-danger') ?>"><?= $n['nilai_huruf'] ?></span></td>
                        <td><i style="color:#64748b; font-size:13px;">Terkunci</i></td>
                        <?php if ($role == 'admin'): ?>
                        <td>
                            <a href="?hapus=<?= $n['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus nilai ini?')">Hapus</a>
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