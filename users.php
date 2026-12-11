<?php
require '../../config/koneksi.php';
require '../../config/auth_check.php';
cek_akses(['admin', 'administrasi']);

$role_login = $_SESSION['role'];

// CREATE USER
if (isset($_POST['tambah'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $pass     = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role_new = $_POST['role'];
    $status   = $_POST['status_akademik'] ?? 'Aktif';
    $jatah    = (int)($_POST['jatah_sks'] ?? 24);
    $pa_id    = !empty($_POST['dosen_pa_id']) ? (int)$_POST['dosen_pa_id'] : "NULL";

    if ($role_login == 'administrasi' && !in_array($role_new, ['mahasiswa', 'dosen'])) {
        die("Akses ditolak: Bagian Administrasi hanya boleh menambah akun Mahasiswa atau Dosen!");
    }

    mysqli_query($conn, "INSERT INTO users (username, password, nama_lengkap, role, status_akademik, dosen_pa_id, jatah_sks) 
                         VALUES ('$username', '$pass', '$nama', '$role_new', '$status', $pa_id, $jatah)");
    header("Location: users.php");
    exit;
}

// UPDATE USER
if (isset($_POST['update'])) {
    $id     = (int)$_POST['id'];
    $nama   = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $status = $_POST['status_akademik'];
    $jatah  = (int)$_POST['jatah_sks'];
    $pa_id  = !empty($_POST['dosen_pa_id']) ? (int)$_POST['dosen_pa_id'] : "NULL";

    $target = mysqli_fetch_assoc(mysqli_query($conn, "SELECT role FROM users WHERE id=$id"));
    if ($role_login == 'administrasi' && !in_array($target['role'], ['mahasiswa', 'dosen'])) {
        die("Akses ditolak: Anda tidak berhak mengubah data akun dengan role tersebut!");
    }

    $role_sql = ($role_login == 'admin') ? ", role='" . mysqli_real_escape_string($conn, $_POST['role']) . "'" : "";
    $pass_sql = (!empty($_POST['password'])) ? ", password='" . password_hash($_POST['password'], PASSWORD_DEFAULT) . "'" : "";

    mysqli_query($conn, "UPDATE users SET nama_lengkap='$nama', status_akademik='$status', dosen_pa_id=$pa_id, jatah_sks=$jatah $role_sql $pass_sql WHERE id=$id");
    header("Location: users.php");
    exit;
}

// DELETE USER (Khusus Admin)
if (isset($_GET['hapus'])) {
    if ($role_login !== 'admin') {
        die("Akses ditolak: Hanya Admin yang berhak menghapus user!");
    }
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM users WHERE id=$id");
    header("Location: users.php");
    exit;
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$id"));
}

$dosen_list = mysqli_query($conn, "SELECT id, nama_lengkap FROM users WHERE role='dosen'");
$users = mysqli_query($conn, "SELECT u.*, d.nama_lengkap AS nama_pa FROM users u LEFT JOIN users d ON u.dosen_pa_id = d.id ORDER BY u.id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi & Manajemen Akun - SIAKAD</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
    <div class="navbar">
        <div class="brand">SIAKAD KAMPUS <span class="role-tag"><?= strtoupper($role_login) ?></span></div>
        <div><a href="../../dashboard.php" class="btn btn-primary btn-sm">&larr; Dashboard</a></div>
    </div>

    <div class="container">
        <h3 class="section-title">Manajemen Pengguna, Dosen PA, & Kuota SKS</h3>

        <div class="form-card">
            <h4 style="margin-bottom:10px;"><?= $edit_data ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' ?></h4>
            <form method="POST" class="form-inline">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                <?php else: ?>
                    <input type="text" name="username" placeholder="Username / NIM / NIDN" required>
                <?php endif; ?>

                <input type="text" name="nama_lengkap" placeholder="Nama Lengkap" value="<?= htmlspecialchars($edit_data['nama_lengkap'] ?? '') ?>" required>
                <input type="password" name="password" placeholder="<?= $edit_data ? 'Password baru (opsional)' : 'Password' ?>" <?= $edit_data ? '' : 'required' ?>>

                <?php if ($role_login == 'admin' || !$edit_data): ?>
                <select name="role" required>
                    <?php if ($role_login == 'admin'): ?>
                        <option value="mahasiswa" <?= ($edit_data['role']??'')=='mahasiswa'?'selected':'' ?>>Mahasiswa</option>
                        <option value="dosen" <?= ($edit_data['role']??'')=='dosen'?'selected':'' ?>>Dosen</option>
                        <option value="kaprodi" <?= ($edit_data['role']??'')=='kaprodi'?'selected':'' ?>>Kaprodi</option>
                        <option value="administrasi" <?= ($edit_data['role']??'')=='administrasi'?'selected':'' ?>>Administrasi</option>
                        <option value="bendahara" <?= ($edit_data['role']??'')=='bendahara'?'selected':'' ?>>Bendahara</option>
                        <option value="admin" <?= ($edit_data['role']??'')=='admin'?'selected':'' ?>>Admin</option>
                    <?php else: ?>
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="dosen">Dosen</option>
                    <?php endif; ?>
                </select>
                <?php endif; ?>

                <select name="status_akademik">
                    <option value="Aktif" <?= ($edit_data['status_akademik']??'')=='Aktif'?'selected':'' ?>>Status: Aktif</option>
                    <option value="Cuti" <?= ($edit_data['status_akademik']??'')=='Cuti'?'selected':'' ?>>Status: Cuti</option>
                    <option value="Non-Aktif" <?= ($edit_data['status_akademik']??'')=='Non-Aktif'?'selected':'' ?>>Status: Non-Aktif</option>
                    <option value="Lulus" <?= ($edit_data['status_akademik']??'')=='Lulus'?'selected':'' ?>>Status: Lulus</option>
                </select>

                <select name="dosen_pa_id">
                    <option value="">-- Dosen PA (Khusus Mhs) --</option>
                    <?php mysqli_data_seek($dosen_list, 0); while ($d = mysqli_fetch_assoc($dosen_list)): ?>
                        <option value="<?= $d['id'] ?>" <?= ($edit_data['dosen_pa_id']??'')==$d['id']?'selected':'' ?>>PA: <?= htmlspecialchars($d['nama_lengkap']) ?></option>
                    <?php endwhile; ?>
                </select>

                <input type="number" name="jatah_sks" placeholder="Jatah SKS" value="<?= $edit_data['jatah_sks'] ?? 24 ?>" min="0" max="24" style="max-width:110px;">

                <button type="submit" name="<?= $edit_data ? 'update' : 'tambah' ?>" class="btn btn-success">
                    <?= $edit_data ? 'Simpan Perubahan' : 'Tambah User' ?>
                </button>
                <?php if ($edit_data): ?>
                    <a href="users.php" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Username / NIM</th>
                        <th>Nama Lengkap</th>
                        <th>Role</th>
                        <th>Status Akademik</th>
                        <th>Dosen Pendamping (PA)</th>
                        <th>Jatah SKS</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($u = mysqli_fetch_assoc($users)): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($u['username']) ?></b></td>
                        <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                        <td><span class="badge badge-neutral"><?= strtoupper($u['role']) ?></span></td>
                        <td>
                            <?php if ($u['role'] == 'mahasiswa'): ?>
                                <span class="badge <?= $u['status_akademik']=='Aktif'?'badge-success':'badge-warning' ?>"><?= $u['status_akademik'] ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?= $u['role'] == 'mahasiswa' ? htmlspecialchars($u['nama_pa'] ?: 'Belum ditentukan') : '-' ?></td>
                        <td><?= $u['role'] == 'mahasiswa' ? $u['jatah_sks'] . ' SKS' : '-' ?></td>
                        <td>
                            <?php if ($role_login == 'admin' || in_array($u['role'], ['mahasiswa', 'dosen'])): ?>
                                <a href="?edit=<?= $u['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <?php endif; ?>
                            <?php if ($role_login == 'admin'): ?>
                                <a href="?hapus=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus user ini?')">Hapus</a>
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