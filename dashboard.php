<?php
require 'config/koneksi.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$role    = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

$pengaturan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pengaturan_akademik WHERE id = 1"));
$info_mhs   = null;

if ($role == 'mahasiswa') {
    $profil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT u.username, u.status_akademik, u.jatah_sks, d.nama_lengkap AS nama_pa FROM users u LEFT JOIN users d ON u.dosen_pa_id = d.id WHERE u.id = $user_id"));
    $tunggakan = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pembayaran WHERE mahasiswa_id = $user_id AND status_bayar != 'Lunas'"))['jml'];

    $q_nilai = mysqli_query($conn, "SELECT mk.sks, n.nilai_huruf FROM krs JOIN mata_kuliah mk ON krs.mk_id = mk.id JOIN nilai n ON krs.id = n.krs_id WHERE krs.mahasiswa_id = $user_id AND krs.status_acc = 'Disetujui'");
    $total_sks = 0; $total_mutu = 0;
    $bobot = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'E' => 0];
    while ($r = mysqli_fetch_assoc($q_nilai)) {
        $total_sks  += (int)$r['sks'];
        $total_mutu += ((int)$r['sks'] * ($bobot[$r['nilai_huruf']] ?? 0));
    }

    $info_mhs = [
        'status_akademik' => $profil['status_akademik'],
        'tunggakan'       => $tunggakan,
        'status_bayar'    => $tunggakan > 0 ? "Belum Lunas ($tunggakan Tagihan)" : "Lunas / Bebas Tunggakan",
        'dosen_pa'        => $profil['nama_pa'] ?: 'Belum Ditentukan',
        'jatah_sks'       => $profil['jatah_sks'],
        'total_sks'       => $total_sks,
        'ipk'             => $total_sks > 0 ? number_format($total_mutu / $total_sks, 2) : '0.00'
    ];
}

// Daftar Menu Terstruktur per Kategori
$kategori_menu = [
    '1. Akademik (Perkuliahan & Evaluasi)' => [
        ['roles' => ['admin','kaprodi'], 'judul' => 'Kurikulum & Mata Kuliah', 'desc' => 'Pengaturan daftar mata kuliah, bobot SKS, dan dosen pengampu.', 'url' => 'modules/akademik/matkul.php', 'btn' => 'Buka Mata Kuliah'],
        ['roles' => ['admin','kaprodi','administrasi','dosen','mahasiswa'], 'judul' => 'Pengaturan Jam & Jadwal', 'desc' => 'Jadwal hari, jam kuliah, dan ruangan perkuliahan.', 'url' => 'modules/akademik/jadwal.php', 'btn' => 'Buka Jadwal'],
        ['roles' => ['admin','dosen','mahasiswa'], 'judul' => 'Absensi / Presensi', 'desc' => 'Input dan rekapitulasi kehadiran perkuliahan.', 'url' => 'modules/akademik/presensi.php', 'btn' => 'Buka Presensi'],
        ['roles' => ['admin','dosen','mahasiswa'], 'judul' => 'Input Nilai Semester', 'desc' => 'Pengisian dan hasil evaluasi nilai ujian semester.', 'url' => 'modules/akademik/nilai.php', 'btn' => 'Buka Nilai'],
        ['roles' => ['admin','kaprodi','mahasiswa'], 'judul' => 'Transkrip Nilai & IPK', 'desc' => 'Perhitungan otomatis total SKS, mutu, IPK, dan cetak transkrip.', 'url' => 'modules/akademik/transkrip.php', 'btn' => 'Buka Transkrip']
    ],
    '2. Registrasi (KRS, Akun, & Cuti)' => [
        ['roles' => ['admin','kaprodi','mahasiswa'], 'judul' => 'Registrasi KRS', 'desc' => 'Pengambilan mata kuliah sesuai jatah SKS & periode aktif.', 'url' => 'modules/registrasi/krs.php', 'btn' => 'Buka KRS'],
        ['roles' => ['admin','kaprodi','administrasi','mahasiswa'], 'judul' => 'Pengajuan Cuti Akademik', 'desc' => 'Permohonan dan persetujuan cuti kuliah sementara.', 'url' => 'modules/registrasi/cuti.php', 'btn' => 'Buka Cuti'],
        ['roles' => ['admin','administrasi'], 'judul' => 'Registrasi & Manajemen Akun', 'desc' => 'Kelola akun pengguna, Dosen PA, & jatah SKS.', 'url' => 'modules/registrasi/users.php', 'btn' => 'Buka Pengguna'],
        ['roles' => ['admin','administrasi'], 'judul' => 'Pengumuman Portal', 'desc' => 'Terbitkan berita akademik di halaman depan portal.', 'url' => 'modules/registrasi/pengumuman.php', 'btn' => 'Kelola Pengumuman']
    ],
    '3. Pembayaran & Keuangan' => [
        ['roles' => ['admin','bendahara','mahasiswa'], 'judul' => 'Tagihan & Pembayaran SPP', 'desc' => 'Tagihan semester, konfirmasi transfer, dan validasi lunas.', 'url' => 'modules/pembayaran/keuangan.php', 'btn' => 'Buka Pembayaran']
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard SIAKAD</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role) ?></span></div>
        <div>
            <span style="margin-right:15px; font-size:14px;">Halo, <b><?= htmlspecialchars($_SESSION['nama']) ?></b></span>
            <a href="modules/registrasi/profil.php" class="btn btn-secondary btn-sm" style="margin-right:6px;">Profil</a>
            <a href="portal.php" class="btn btn-secondary btn-sm" style="margin-right:6px;">Portal</a>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if ($info_mhs) { ?>
        <h3 class="section-title">Ringkasan Status Akademik (TA <?= htmlspecialchars($pengaturan['tahun_akademik']) ?>)</h3>
        <div class="table-wrap" style="margin-bottom: 24px;">
            <table>
                <tr>
                    <th style="width:22%; background:#f8fafc;">Status Akademik</th>
                    <td style="width:28%;"><span class="badge <?= $info_mhs['status_akademik']=='Aktif'?'badge-success':'badge-warning' ?>"><?= $info_mhs['status_akademik'] ?></span></td>
                    <th style="width:22%; background:#f8fafc;">Status Bayar</th>
                    <td style="width:28%;"><span class="badge <?= $info_mhs['tunggakan']==0?'badge-success':'badge-danger' ?>"><?= $info_mhs['status_bayar'] ?></span></td>
                </tr>
                <tr>
                    <th style="background:#f8fafc;">Dosen Pendamping (PA)</th>
                    <td><b><?= htmlspecialchars($info_mhs['dosen_pa']) ?></b></td>
                    <th style="background:#f8fafc;">Jatah SKS Semester Ini</th>
                    <td><b><?= $info_mhs['jatah_sks'] ?> SKS</b></td>
                </tr>
                <tr>
                    <th style="background:#f8fafc;">Periode KRS</th>
                    <td><?= date('d M Y', strtotime($pengaturan['periode_krs_mulai'])) ?> s/d <?= date('d M Y', strtotime($pengaturan['periode_krs_selesai'])) ?></td>
                    <th style="background:#f8fafc;">Periode Revisi KRS</th>
                    <td><?= date('d M Y', strtotime($pengaturan['revisi_krs_mulai'])) ?> s/d <?= date('d M Y', strtotime($pengaturan['revisi_krs_selesai'])) ?></td>
                </tr>
                <tr>
                    <th style="background:#f8fafc;">Total SKS Ditempuh</th>
                    <td><b><?= $info_mhs['total_sks'] ?> SKS</b></td>
                    <th style="background:#f8fafc;">IP Kumulatif (IPK)</th>
                    <td><span class="badge badge-neutral" style="font-size:14px;"><?= $info_mhs['ipk'] ?></span></td>
                </tr>
            </table>
        </div>
        <?php } ?>

        <?php foreach ($kategori_menu as $judul_bagian => $items) {
            $tampil = array_filter($items, fn($m) => in_array($role, $m['roles']));
            if (empty($tampil)) continue;
        ?>
            <h3 class="section-title"><?= $judul_bagian ?></h3>
            <div class="grid-menu">
                <?php foreach ($tampil as $m) { ?>
                <div class="card">
                    <div>
                        <h4><?= $m['judul'] ?></h4>
                        <p><?= $m['desc'] ?></p>
                    </div>
                    <a href="<?= $m['url'] ?>" class="btn btn-primary"><?= $m['btn'] ?></a>
                </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</body>
</html>