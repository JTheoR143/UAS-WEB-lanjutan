<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Ambil pengaturan periode KRS aktif
$pengaturan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pengaturan_akademik WHERE id = 1"));
$hari_ini   = date('Y-m-d');
$buka_krs   = ($hari_ini >= $pengaturan['periode_krs_mulai'] && $hari_ini <= $pengaturan['periode_krs_selesai']);
$buka_rev   = ($hari_ini >= $pengaturan['revisi_krs_mulai'] && $hari_ini <= $pengaturan['revisi_krs_selesai']);
$masa_aktif = ($buka_krs || $buka_rev);

// UPDATE PERIODE KRS (Khusus Admin & Kaprodi)
if (isset($_POST['simpan_periode']) && in_array($role, ['admin', 'kaprodi'])) {
    $ta   = mysqli_real_escape_string($conn, $_POST['tahun_akademik']);
    $k_m  = mysqli_real_escape_string($conn, $_POST['periode_krs_mulai']);
    $k_s  = mysqli_real_escape_string($conn, $_POST['periode_krs_selesai']);
    $r_m  = mysqli_real_escape_string($conn, $_POST['revisi_krs_mulai']);
    $r_s  = mysqli_real_escape_string($conn, $_POST['revisi_krs_selesai']);

    mysqli_query($conn, "UPDATE pengaturan_akademik SET 
                         tahun_akademik='$ta', periode_krs_mulai='$k_m', periode_krs_selesai='$k_s',
                         revisi_krs_mulai='$r_m', revisi_krs_selesai='$r_s' WHERE id=1");
    header("Location: krs.php");
    exit;
}

// Cek tunggakan, jatah SKS, & total SKS yang sudah diambil mahasiswa
$tunggakan  = 0;
$jatah_sks  = 24;
$sks_diambil = 0;

if ($role == 'mahasiswa') {
    $cek_spp   = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pembayaran WHERE mahasiswa_id=$user_id AND status_bayar != 'Lunas'");
    $tunggakan = (int)mysqli_fetch_assoc($cek_spp)['jml'];

    $q_mhs     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT jatah_sks FROM users WHERE id=$user_id"));
    $jatah_sks = (int)$q_mhs['jatah_sks'];

    $q_sks     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(mk.sks),0) AS tot FROM krs JOIN mata_kuliah mk ON krs.mk_id=mk.id WHERE krs.mahasiswa_id=$user_id AND krs.status_acc != 'Ditolak'"));
    $sks_diambil = (int)$q_sks['tot'];
}

$error_krs = "";
// CREATE: Mahasiswa mengajukan KRS
if (isset($_POST['ambil_krs']) && $role == 'mahasiswa') {
    $mk_id = (int)$_POST['mk_id'];
    $mk_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT sks FROM mata_kuliah WHERE id=$mk_id"));
    $sks_baru = $mk_data ? (int)$mk_data['sks'] : 0;

    if ($tunggakan > 0) {
        $error_krs = "Akses ditolak: Selesaikan tagihan pembayaran terlebih dahulu!";
    } elseif (!$masa_aktif) {
        $error_krs = "Akses ditolak: Di luar periode pengisian maupun revisi KRS!";
    } elseif (($sks_diambil + $sks_baru) > $jatah_sks) {
        $error_krs = "Gagal: Total SKS akan melebihi jatah maksimal Anda ($jatah_sks SKS)!";
    } else {
        $cek = mysqli_query($conn, "SELECT id FROM krs WHERE mahasiswa_id=$user_id AND mk_id=$mk_id");
        if (mysqli_num_rows($cek) == 0) {
            mysqli_query($conn, "INSERT INTO krs (mahasiswa_id, mk_id) VALUES ($user_id, $mk_id)");
        }
        header("Location: krs.php");
        exit;
    }
}

// DELETE: Mahasiswa membatalkan KRS (Pending, atau Disetujui jika sedang masa Revisi KRS)
if (isset($_GET['batal']) && $role == 'mahasiswa') {
    $id = (int)$_GET['batal'];
    $kondisi = $buka_rev ? "status_acc IN ('Pending', 'Disetujui')" : "status_acc='Pending'";
    mysqli_query($conn, "DELETE FROM krs WHERE id=$id AND mahasiswa_id=$user_id AND $kondisi");
    header("Location: krs.php");
    exit;
}

// UPDATE: Kaprodi / Admin ACC atau Tolak
if (isset($_GET['aksi']) && in_array($role, ['admin', 'kaprodi'])) {
    $id     = (int)$_GET['id'];
    $status = ($_GET['aksi'] == 'acc') ? 'Disetujui' : 'Ditolak';
    mysqli_query($conn, "UPDATE krs SET status_acc='$status' WHERE id=$id");
    header("Location: krs.php");
    exit;
}

$where    = ($role == 'mahasiswa') ? "WHERE krs.mahasiswa_id = $user_id" : "";
$krs_list = mysqli_query($conn, "SELECT krs.*, u.nama_lengkap AS mhs, u.username AS nim, mk.kode_mk, mk.nama_mk, mk.sks 
                                 FROM krs 
                                 JOIN users u ON krs.mahasiswa_id = u.id 
                                 JOIN mata_kuliah mk ON krs.mk_id = mk.id $where ORDER BY krs.id DESC");
$mk_list  = mysqli_query($conn, "SELECT * FROM mata_kuliah");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi KRS - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Kartu Rencana Studi (KRS) - <?= htmlspecialchars($pengaturan['tahun_akademik']) ?></h3>

        <?php if ($error_krs != ""): ?>
            <div class="alert alert-danger"><?= $error_krs ?></div>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'kaprodi'])): ?>
        <div class="form-card">
            <h4 style="margin-bottom:10px;">Pengaturan Periode KRS & Revisi KRS</h4>
            <form method="POST" class="form-inline">
                <div>
                    <label style="font-size:12px;">Tahun Akademik</label>
                    <input type="text" name="tahun_akademik" value="<?= htmlspecialchars($pengaturan['tahun_akademik']) ?>" required>
                </div>
                <div>
                    <label style="font-size:12px;">KRS Mulai</label>
                    <input type="date" name="periode_krs_mulai" value="<?= $pengaturan['periode_krs_mulai'] ?>" required>
                </div>
                <div>
                    <label style="font-size:12px;">KRS Selesai</label>
                    <input type="date" name="periode_krs_selesai" value="<?= $pengaturan['periode_krs_selesai'] ?>" required>
                </div>
                <div>
                    <label style="font-size:12px;">Revisi Mulai</label>
                    <input type="date" name="revisi_krs_mulai" value="<?= $pengaturan['revisi_krs_mulai'] ?>" required>
                </div>
                <div>
                    <label style="font-size:12px;">Revisi Selesai</label>
                    <input type="date" name="revisi_krs_selesai" value="<?= $pengaturan['revisi_krs_selesai'] ?>" required>
                </div>
                <div style="align-self:flex-end;">
                    <button type="submit" name="simpan_periode" class="btn btn-success">Simpan Jadwal</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($role == 'mahasiswa'): ?>
            <div class="alert alert-info">
                <b>Kuota SKS Anda:</b> <?= $sks_diambil ?> / <?= $jatah_sks ?> SKS terpakai | 
                <b>Status Periode:</b> <?= $buka_krs ? 'Periode Pengisian KRS Aktif' : ($buka_rev ? 'Periode Revisi KRS Aktif' : 'Periode KRS Ditutup') ?>
            </div>

            <?php if ($tunggakan > 0): ?>
                <div class="alert alert-danger">
                    <b>Akses KRS Terkunci:</b> Anda masih memiliki <b><?= $tunggakan ?> tagihan pembayaran</b> yang belum Lunas. 
                    Selesaikan pembayaran di menu <a href="../pembayaran/keuangan.php" style="font-weight:bold; text-decoration:underline;">Tagihan & Pembayaran</a>.
                </div>
            <?php elseif (!$masa_aktif): ?>
                <div class="alert alert-danger">
                    <b>Pengisian Ditutup:</b> Saat ini berada di luar jadwal Periode KRS maupun Periode Revisi KRS.
                </div>
            <?php else: ?>
                <div class="form-card">
                    <h4 style="margin-bottom:10px;">Ambil Mata Kuliah</h4>
                    <form method="POST" class="form-inline">
                        <select name="mk_id" required>
                            <option value="">-- Pilih Mata Kuliah --</option>
                            <?php while ($mk = mysqli_fetch_assoc($mk_list)): ?>
                                <option value="<?= $mk['id'] ?>"><?= $mk['kode_mk'] ?> - <?= htmlspecialchars($mk['nama_mk']) ?> (<?= $mk['sks'] ?> SKS)</option>
                            <?php endwhile; ?>
                        </select>
                        <button type="submit" name="ambil_krs" class="btn btn-primary">Ajukan KRS</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Status ACC</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($k = mysqli_fetch_assoc($krs_list)): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($k['mhs']) ?></b><br><small><?= $k['nim'] ?></small></td>
                        <td><?= $k['kode_mk'] ?> - <?= htmlspecialchars($k['nama_mk']) ?></td>
                        <td><?= $k['sks'] ?></td>
                        <td>
                            <span class="badge <?= $k['status_acc']=='Disetujui'?'badge-success':($k['status_acc']=='Ditolak'?'badge-danger':'badge-warning') ?>">
                                <?= $k['status_acc'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($role, ['admin', 'kaprodi'])): ?>
                                <a href="?aksi=acc&id=<?= $k['id'] ?>" class="btn btn-success btn-sm">ACC</a>
                                <a href="?aksi=tolak&id=<?= $k['id'] ?>" class="btn btn-danger btn-sm">Tolak</a>
                            <?php elseif ($role == 'mahasiswa' && ($k['status_acc'] == 'Pending' || ($buka_rev && $k['status_acc'] == 'Disetujui'))): ?>
                                <a href="?batal=<?= $k['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Batalkan mata kuliah ini?')">Batalkan</a>
                            <?php else: ?>
                                <i style="color:#94a3b8; font-size:13px;">Terkunci</i>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>