<?php
require 'config/koneksi.php';
$sudah_login = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eCampus - STMIK PESAT NABIRE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag">STMIK PESAT NABIRE</span></div>
        <div>
            <?php if ($sudah_login) { ?>
                <span style="margin-right:12px; font-size:14px;">Halo, <b><?= htmlspecialchars($_SESSION['nama']) ?></b></span>
                <a href="dashboard.php" class="btn btn-secondary btn-sm">Ke Dashboard</a>
            <?php } else { ?>
                <a href="index.php" class="btn btn-secondary btn-sm">Login Sistem</a>
            <?php } ?>
        </div>
    </div>

    <div class="container">
        <div class="portal-layout">
            <!-- Kartu Identitas Kampus (Kiri - Putih Biru) -->
            <div class="campus-card">
                <div class="campus-logo-area">
                    <?php if (file_exists('assets/logo.png')) { ?>
                        <img src="assets/logo.png" alt="Logo STMIK Pesat Nabire">
                    <?php } else { ?>
                        <svg width="115" height="115" viewBox="0 0 120 120">
                            <circle cx="60" cy="60" r="54" fill="#eff6ff" stroke="#1e3a8a" stroke-width="3"/>
                            <circle cx="60" cy="60" r="44" fill="#dbeafe" stroke="#2563eb" stroke-width="1.5"/>
                            <polygon points="60,24 86,52 60,92 34,52" fill="#1e3a8a"/>
                            <circle cx="60" cy="54" r="13" fill="#3b82f6"/>
                            <path d="M53 56 Q60 40 67 56 Z" fill="#ffffff"/>
                            <rect x="30" y="80" width="60" height="13" rx="3" fill="#1e3a8a"/>
                            <text x="60" y="89" font-size="6.2" font-weight="bold" text-anchor="middle" fill="#ffffff">STMIK PESAT NABIRE</text>
                        </svg>
                    <?php } ?>
                    <h3 style="margin-top:14px; color:#1e3a8a; font-size:17px;">STMIK PESAT NABIRE</h3>
                    <p style="font-size:13px; color:#64748b; margin-top:4px;">Sistem Informasi Akademik Terpadu</p>
                </div>

                <div class="campus-footer">
                    PORTAL LAYANAN KAMPUS
                </div>
            </div>

            <!-- Grid Kanan: 4 Modul Utama (Putih Biru) -->
            <div class="portal-modules">
                <?php
                $layanan = [
                    ['nama' => 'Akademik',   'sub' => 'Sistem Informasi Akademik Back Office',  'url' => $sudah_login ? 'modules/akademik/jadwal.php' : 'index.php'],
                    ['nama' => 'Pembayaran', 'sub' => 'Sistem Informasi Pembayaran Mahasiswa', 'url' => $sudah_login ? 'modules/pembayaran/keuangan.php' : 'index.php'],
                    ['nama' => 'Registrasi', 'sub' => 'Sistem Informasi Registrasi Mahasiswa', 'url' => $sudah_login ? 'modules/registrasi/krs.php' : 'index.php'],
                    ['nama' => 'Portal',     'sub' => 'Portal Akademik Mahasiswa & Dosen',     'url' => $sudah_login ? 'dashboard.php' : 'index.php'],
                ];

                foreach ($layanan as $item) { ?>
                    <a href="<?= $item['url'] ?>" class="portal-card">
                        <div class="portal-card-head">
                            <span class="portal-badge">e</span>
                            <span class="portal-title"><?= $item['nama'] ?></span>
                        </div>
                        <p class="portal-sub"><?= $item['sub'] ?></p>
                    </a>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>