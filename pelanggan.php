<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}
if (!isset($koneksi) && isset($mysqli)) {
    $koneksi = $mysqli;
}
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}
$koneksi->set_charset("utf8mb4");

$theme = $_SESSION['theme'] ?? 'light';

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_pelanggan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'create') {
            $id_pelanggan   = trim($_POST['id_pelanggan'] ?? '');
            $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
            $alamat       = trim($_POST['alamat'] ?? '');
            $no_hp        = trim($_POST['no_hp'] ?? '');

            if ($id_pelanggan === '' || $nama_pelanggan === ''
                || $alamat === '' || $no_hp === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_pelanggan) > 4 ||
                mb_strlen($nama_pelanggan) > 20 ||
                strlen($no_hp) > 13
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($no_hp)) {
                $message = "No HP harus berupa angka!";
            } else {
                $cek = $koneksi->prepare(
                    "SELECT id_pelanggan
                     FROM tbl_pelanggan_010
                     WHERE id_pelanggan = ?"
                );
                $cek->bind_param("s", $id_pelanggan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID pelanggan sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pelanggan_0010
                            (id_pelanggan, nama_pelanggan, alamat, no_hp)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssss",
                        $id_pelanggan,
                        $nama_pelanggan,
                        $alamat,
                        $no_hp
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: pelanggan.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_pelanggan   = trim($_POST['id_pelanggan'] ?? '');
            $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
            $alamat       = trim($_POST['alamat'] ?? '');
            $no_hp        = trim($_POST['no_hp'] ?? '');

            if ($id_pelanggan === '' || $nama_pelanggan === ''
                || $alamat === '' || $no_hp === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_pelanggan) > 4 ||
                mb_strlen($nama_pelanggan) > 20 ||
                strlen($no_hp) > 13
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($no_hp)) {
                $message = "No HP harus berupa angka!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_pelanggan_010
                     SET nama_pelanggan = ?,
                         alamat = ?,
                         no_hp = ?
                     WHERE id_pelanggan = ?"
                );
                $stmt->bind_param(
                    "ssss",
                    $nama_pelanggan,
                    $alamat,
                    $no_hp,
                    $id_pelanggan
                );
                $stmt->execute();
                $stmt->close();
                header("Location: pelanggan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_pelanggan_010 WHERE id_pelanggan = ?"
            );
            $stmt->bind_param("s", $id_pelanggan);
            $stmt->execute();
            $stmt->close();
            header("Location: pelanggan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 01062) {
            $message = "ID pelanggan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_pelanggan = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_pelanggan_010 WHERE id_pelanggan = ?"
    );
    $stmt->bind_param("s", $id_pelanggan);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_pelanggan = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_pelanggan) {
        $message = "Data pelanggan tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_pelanggan, nama_pelanggan, alamat, no_hp
     FROM tbl_pelanggan_010
     ORDER BY id_pelanggan ASC"
);

$pesan_sukses = [
    '1' => 'Data pelanggan berhasil ditambahkan!',
    '2' => 'Data pelanggan berhasil diperbarui!',
    '3' => 'Data pelanggan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';

$val_id     = $edit_pelanggan['id_pelanggan']   ?? ($_POST['id_pelanggan'] ?? '');
$val_nama   = $edit_pelanggan['nama_pelanggan'] ?? ($_POST['nama_pelanggan'] ?? '');
$val_alamat = $edit_pelanggan['alamat']       ?? ($_POST['alamat'] ?? '');
$val_hp     = $edit_pelanggan['no_hp']        ?? ($_POST['no_hp'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data pelanggan - Jasa Bordir</title>
    <link rel="stylesheet"
        href="css/style_theme-<?= aman($theme); ?>.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Valri_Jasa_Bordir</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="pelanggan.php">Data Pelanggan</a></li>
                <li><a href="kategori.php">Data Kategori</a></li>
                <li><a href="layanan.php">Data Layanan</a></li>
                <li><a href="pesanan.php">Data Pesanan</a></li>
                <li><a href="detail_pesanan.php">Data Detail Pesanan</a></li>
                <li><a href="pembayaran.php">Data Pembayaran</a></li>
            </ul>
        </nav>
    </header>

    <div class="sidebar">
        <h2>🐾 Jasa Bordir</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="pelanggan.php" class="active">👤 Data pelanggan</a>
        <a href="kategori.php">📋 Data Kategori</a>
        <a href="layanan.php">🤝 Data Layanan</a>
        <a href="pesanan.php">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>👤 Data pelanggan</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error">
                <?= aman($message); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success">
                <?= aman($pesan_sukses[$success]); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="pelanggan.php">
            <h3>
                <?= $edit_pelanggan
                    ? "✏️ Edit Data pelanggan"
                    : "➕ Tambah Data pelanggan"; ?>
            </h3>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden"
                   name="aksi"
                   value="<?= $edit_pelanggan ? 'update' : 'create'; ?>">

            <label>ID pelanggan:</label>
            <input type="text"
                   name="id_pelanggan"
                   maxlength="4"
                   placeholder="Contoh: P001"
                   value="<?= aman($val_id); ?>"
                   <?= $edit_pelanggan ? 'readonly' : ''; ?>
                   required>

            <label>Nama pelanggan:</label>
            <input type="text"
                   name="nama_pelanggan"
                   maxlength="20"
                   placeholder="Masukkan Nama pelanggan"
                   value="<?= aman($val_nama); ?>"
                   required>

            <label>Alamat:</label>
            <textarea name="alamat"
                      rows="3"
                      placeholder="Masukkan Alamat"
                      required><?= aman($val_alamat); ?></textarea>

            <label>No HP:</label>
            <input type="text"
                   name="no_hp"
                   maxlength="13"
                   inputmode="numeric"
                   pattern="[0-9]+"
                   title="Hanya angka"
                   placeholder="Contoh: 081234567890"
                   value="<?= aman($val_hp); ?>"
                   required>

            <button type="submit">
                <?= $edit_pelanggan ? "💾 Update" : "✅ Tambah"; ?>
            </button>

            <?php if ($edit_pelanggan): ?>
                <a href="pelanggan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar pelanggan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID pelanggan</th>
                    <th>Nama pelanggan</th>
                    <th>Alamat</th>
                    <th>No HP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_pelanggan']); ?></td>
                        <td><?= aman($row['nama_pelanggan']); ?></td>
                        <td><?= nl2br(aman($row['alamat'])); ?></td>
                        <td><?= aman($row['no_hp']); ?></td>
                        <td>
                            <a href="pelanggan.php?edit=<?= urlencode($row['id_pelanggan']); ?>"
                               class="btn-edit">Edit</a>

                            <form method="POST"
                                  action="pelanggan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data pelanggan ini?');">
                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden"
                                       name="aksi"
                                       value="delete">
                                <input type="hidden"
                                       name="id_pelanggan"
                                       value="<?= aman($row['id_pelanggan']); ?>">
                                <button type="submit" class="btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center;">
                        Belum ada data pelanggan.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <footer>
        <p>&copy; 2026 My Website. All rights reserved.</p>
        <p>
            <a href="https://www.instagram.com/alvivida_?utm_source=qr&amp;igsh=c3d4OGlhZTlpZHdh" target="_blank" rel="noopener">Instagram</a>
        </p>
        <p>Contact: <a href="mailto:255920010010@umko.ac.id">255920010010@umko.ac.id</a></p>
    </footer>
</body>
</html>