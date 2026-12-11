<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'kaprodi', 'mahasiswa']);

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role == 'mahasiswa') {
    $target_mhs = $user_id;
} else {
    $mhs_list   = mysqli_query($conn, "SELECT id, username, nama_lengkap FROM users WHERE role='mahasiswa'");
    $first_mhs  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM users WHERE role='mahasiswa' LIMIT 1"));
    $default_id = $first_mhs ? $first_mhs['id'] : 0;
    $target_mhs = isset($_GET['mhs_id']) ? (int)$_GET['mhs_id'] : $default_id;
}

$info_mhs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT username, nama_lengkap FROM users WHERE id=$target_mhs"));

$transkrip = mysqli_query($conn, "SELECT mk.kode_mk, mk.nama_mk, mk.sks, n.nilai_angka, n.nilai_huruf 
                                  FROM krs 
                                  JOIN mata_kuliah mk ON krs.mk_id = mk.id 
                                  JOIN nilai n ON krs.id = n.krs_id 
                                  WHERE krs.mahasiswa_id = $target_mhs AND krs.status_acc = 'Disetujui'");

function bobot_nilai($huruf) {
    switch ($huruf) {
        case 'A': return 4.00;
        case 'B': return 3.00;
        case 'C': return 2.00;
        case 'D': return 1.00;
        default:  return 0.00;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transkrip Nilai & IPK - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div>
            <button onclick="window.print()" class="btn btn-secondary btn-sm no-print">Cetak Transkrip</button>
            <a href="../../dashboard.php" class="btn btn-primary btn-sm no-print">&larr; Dashboard</a>
        </div>
    </div>

    <div class="container">
        <h3 class="section-title">Transkrip Nilai Akademik Sementara</h3>

        <?php if (in_array($role, ['admin', 'kaprodi'])): ?>
        <div class="form-card no-print">
            <form method="GET" class="form-inline">
                <label style="font-weight:600; font-size:14px;">Pilih Mahasiswa:</label>
                <select name="mhs_id" onchange="this.form.submit()">
                    <?php while ($m = mysqli_fetch_assoc($mhs_list)): ?>
                        <option value="<?= $m['id'] ?>" <?= $m['id']==$target_mhs?'selected':'' ?>>
                            <?= htmlspecialchars($m['nama_lengkap']) ?> (<?= $m['username'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
        <?php endif; ?>

        <?php if ($info_mhs): ?>
        <div class="card" style="margin-bottom:18px;">
            <div>
                <p style="margin-bottom:4px; color:#1e293b;"><b>Nama Mahasiswa:</b> <?= htmlspecialchars($info_mhs['nama_lengkap']) ?></p>
                <p style="margin-bottom:0; color:#1e293b;"><b>NIM / Username:</b> <?= htmlspecialchars($info_mhs['username']) ?></p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Nilai Angka</th>
                        <th>Nilai Huruf</th>
                        <th>Bobot</th>
                        <th>Mutu (SKS x Bobot)</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $no = 1;
                $total_sks  = 0;
                $total_mutu = 0;
                while ($t = mysqli_fetch_assoc($transkrip)): 
                    $bobot = bobot_nilai($t['nilai_huruf']);
                    $mutu  = $t['sks'] * $bobot;
                    $total_sks  += $t['sks'];
                    $total_mutu += $mutu;
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><b><?= $t['kode_mk'] ?></b></td>
                        <td><?= htmlspecialchars($t['nama_mk']) ?></td>
                        <td><?= $t['sks'] ?></td>
                        <td><?= number_format($t['nilai_angka'], 2) ?></td>
                        <td><b><?= $t['nilai_huruf'] ?></b></td>
                        <td><?= number_format($bobot, 2) ?></td>
                        <td><?= number_format($mutu, 2) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f8fafc;">
                        <td colspan="3" style="text-align:right; font-weight:bold;">TOTAL SKS & MUTU</td>
                        <td><b><?= $total_sks ?> SKS</b></td>
                        <td colspan="3"></td>
                        <td><b><?= number_format($total_mutu, 2) ?></b></td>
                    </tr>
                    <tr style="background:#eff6ff;">
                        <td colspan="7" style="text-align:right; font-weight:bold; color:#1e3a8a;">INDEKS PRESTASI KUMULATIF (IPK)</td>
                        <td><span class="badge badge-success" style="font-size:15px;"><?= $total_sks > 0 ? number_format($total_mutu / $total_sks, 2) : '0.00' ?></span></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php else: ?>
            <div class="alert alert-danger">Data mahasiswa tidak ditemukan.</div>
        <?php endif; ?>
    </div>
</body>
</html>