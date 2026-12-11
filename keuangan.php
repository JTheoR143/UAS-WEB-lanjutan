<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'bendahara', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// CREATE: Admin & Bendahara menerbitkan tagihan mahasiswa
if (isset($_POST['buat_tagihan']) && in_array($role, ['admin', 'bendahara'])) {
    $mhs_id = (int)$_POST['mahasiswa_id'];
    $jenis  = mysqli_real_escape_string($conn, trim($_POST['jenis_tagihan']));
    $jumlah = (float)$_POST['jumlah'];
    $status = mysqli_real_escape_string($conn, $_POST['status_bayar']);

    mysqli_query($conn, "INSERT INTO pembayaran (mahasiswa_id, jenis_tagihan, jumlah, status_bayar) VALUES ($mhs_id, '$jenis', $jumlah, '$status')");
    header("Location: keuangan.php");
    exit;
}

// UPDATE: Mahasiswa mengirim referensi bukti bayar
if (isset($_POST['konfirmasi_bayar']) && $role == 'mahasiswa') {
    $id  = (int)$_POST['id'];
    $ref = mysqli_real_escape_string($conn, trim($_POST['bukti_referensi']));

    mysqli_query($conn, "UPDATE pembayaran SET bukti_referensi='$ref', status_bayar='Menunggu Validasi' WHERE id=$id AND mahasiswa_id=$user_id");
    header("Location: keuangan.php");
    exit;
}

// UPDATE: Admin & Bendahara memvalidasi pembayaran menjadi Lunas / Ditolak
if (isset($_GET['validasi']) && isset($_GET['id']) && in_array($role, ['admin', 'bendahara'])) {
    $id     = (int)$_GET['id'];
    $status = ($_GET['validasi'] == 'lunas') ? 'Lunas' : 'Belum Lunas';

    mysqli_query($conn, "UPDATE pembayaran SET status_bayar='$status', tanggal_bayar=NOW() WHERE id=$id");
    header("Location: keuangan.php");
    exit;
}

// DELETE: Hanya Admin yang dapat menghapus data tagihan
if (isset($_GET['hapus']) && $role == 'admin') {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pembayaran WHERE id=$id");
    header("Location: keuangan.php");
    exit;
}

$mhs_list = mysqli_query($conn, "SELECT id, username, nama_lengkap FROM users WHERE role='mahasiswa' ORDER BY nama_lengkap");
$where    = ($role == 'mahasiswa') ? "WHERE p.mahasiswa_id = $user_id" : "";
$tagihan  = mysqli_query($conn, "SELECT p.*, u.username AS nim, u.nama_lengkap AS mhs 
                                 FROM pembayaran p 
                                 JOIN users u ON p.mahasiswa_id = u.id 
                                 $where ORDER BY p.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran & Keuangan - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div>
            <button onclick="window.print()" class="btn btn-secondary btn-sm no-print" style="margin-right:6px;">Cetak Laporan</button>
            <a href="../../dashboard.php" class="btn btn-primary btn-sm no-print">&larr; Dashboard</a>
        </div>
    </div>

    <div class="container">
        <h3 class="section-title">Tagihan & Pembayaran Keuangan Mahasiswa</h3>

        <?php if (in_array($role, ['admin', 'bendahara'])) { ?>
        <div class="form-card no-print">
            <h4 style="margin-bottom:10px;">Terbitkan Tagihan Baru</h4>
            <form method="POST" class="form-inline">
                <select name="mahasiswa_id" required>
                    <option value="">-- Pilih Mahasiswa --</option>
                    <?php while ($m = mysqli_fetch_assoc($mhs_list)) { ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_lengkap']) ?> (<?= $m['username'] ?>)</option>
                    <?php } ?>
                </select>
                <input type="text" name="jenis_tagihan" placeholder="Jenis Tagihan (cth: SPP Semester Ganjil)" required>
                <input type="number" name="jumlah" placeholder="Nominal (Rp)" min="0" required style="max-width:170px;">
                <select name="status_bayar" style="max-width:160px;">
                    <option value="Belum Lunas">Belum Lunas</option>
                    <option value="Lunas">Lunas</option>
                </select>
                <button type="submit" name="buat_tagihan" class="btn btn-success">Terbitkan</button>
            </form>
        </div>
        <?php } ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Jenis Tagihan</th>
                        <th>Nominal</th>
                        <th>Bukti / Referensi Transfer</th>
                        <th>Status Bayar</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($t = mysqli_fetch_assoc($tagihan)) { ?>
                    <tr>
                        <td><b><?= htmlspecialchars($t['mhs']) ?></b><br><small style="color:#64748b;"><?= $t['nim'] ?></small></td>
                        <td><?= htmlspecialchars($t['jenis_tagihan']) ?></td>
                        <td><b>Rp <?= number_format($t['jumlah'], 0, ',', '.') ?></b></td>
                        <td><?= htmlspecialchars($t['bukti_referensi'] ?: '-') ?></td>
                        <td>
                            <span class="badge <?= $t['status_bayar'] == 'Lunas' ? 'badge-success' : ($t['status_bayar'] == 'Menunggu Validasi' ? 'badge-warning' : 'badge-danger') ?>">
                                <?= htmlspecialchars($t['status_bayar']) ?>
                            </span>
                        </td>
                        <td class="no-print">
                            <?php if ($role == 'mahasiswa' && $t['status_bayar'] != 'Lunas') { ?>
                                <form method="POST" class="form-inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="text" name="bukti_referensi" placeholder="No. Ref / Bank" value="<?= htmlspecialchars($t['bukti_referensi'] ?? '') ?>" required style="max-width:150px; padding:6px 10px; font-size:13px;">
                                    <button type="submit" name="konfirmasi_bayar" class="btn btn-primary btn-sm">Kirim</button>
                                </form>
                            <?php } elseif (in_array($role, ['admin', 'bendahara'])) { ?>
                                <?php if ($t['status_bayar'] != 'Lunas') { ?>
                                    <a href="?validasi=lunas&id=<?= $t['id'] ?>" class="btn btn-success btn-sm">Validasi Lunas</a>
                                <?php } else { ?>
                                    <a href="?validasi=batal&id=<?= $t['id'] ?>" class="btn btn-warning btn-sm">Batalkan</a>
                                <?php } ?>
                                <?php if ($role == 'admin') { ?>
                                    <a href="?hapus=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tagihan ini?')">Hapus</a>
                                <?php } ?>
                            <?php } else { ?>
                                <span style="color:#16a34a; font-size:13px; font-weight:600;">Terverifikasi</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>