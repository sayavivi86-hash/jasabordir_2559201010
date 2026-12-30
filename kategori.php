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
$edit_kategori = null;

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
            $id_kategori   = trim($_POST['id_kategori'] ?? '');
            $nama_kategori = trim($_POST['nama_kategori'] ?? '');

            if ($id_kategori === '' || $nama_kategori === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_kategori) > 4 ||
                mb_strlen($nama_kategori) > 20 ||
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $cek = $koneksi->prepare(
                    "SELECT id_kategori
                     FROM tbl_kategori_010
                     WHERE id_kategori = ?"
                );
                $cek->bind_param("s", $id_kategori);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID kategori sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_kategori_0010
                            (id_kategori, nama_kategori)
                         VALUES (?, ?,)"
                    );
                    $stmt->bind_param(
                        "ss",
                        $id_kategori,
                        $nama_kategori,
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: kategori.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_kategori   = trim($_POST['id_kategori'] ?? '');
            $nama_kategori = trim($_POST['nama_kategori'] ?? '');

            if ($id_kategori === '' || $nama_kategori === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_kategori) > 4 ||
                mb_strlen($nama_kategori) > 20 ||
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_kategori_010
                     SET nama_kategori = ?,
                     WHERE id_kategori = ?"
                );
                $stmt->bind_param(
                    "ss",
                    $nama_kategori,
                    $id_kategori
                );
                $stmt->execute();
                $stmt->close();
                header("Location: kategori.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_kategori = trim($_POST['id_kategori'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_kategori_010 WHERE id_kategori = ?"
            );
            $stmt->bind_param("s", $id_kategori);
            $stmt->execute();
            $stmt->close();
            header("Location: kategori.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 01062) {
            $message = "ID kategori sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_kategori = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_kategori_010 WHERE id_kategori = ?"
    );
    $stmt->bind_param("s", $id_kategori);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_kategori = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_kategori) {
        $message = "Data kategori tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_kategori, nama_kategori
     FROM tbl_kategori_010
     ORDER BY id_kategori ASC"
);

$pesan_sukses = [
    '1' => 'Data kategori berhasil ditambahkan!',
    '2' => 'Data kategori berhasil diperbarui!',
    '3' => 'Data kategori berhasil dihapus!'
];
$success = $_GET['success'] ?? '';

$val_id     = $edit_kategori['id_kategori']   ?? ($_POST['id_kategori'] ?? '');
$val_nama   = $edit_kategori['nama_kategori'] ?? ($_POST['nama_kategori'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data kategori - Jasa Bordir</title>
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
                <li><a href="kategori.php">Data kategori</a></li>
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
        <a href="kategori.php" class="active">👤 Data kategori</a>
        <a href="kategori.php">📋 Data Kategori</a>
        <a href="layanan.php">🤝 Data Layanan</a>
        <a href="pesanan.php">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>👤 Data kategori</h2>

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

        <form method="POST" action="kategori.php">
            <h3>
                <?= $edit_kategori
                    ? "✏️ Edit Data kategori"
                    : "➕ Tambah Data kategori"; ?>
            </h3>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden"
                   name="aksi"
                   value="<?= $edit_kategori ? 'update' : 'create'; ?>">

            <label>ID kategori:</label>
            <input type="text"
                   name="id_kategori"
                   maxlength="4"
                   placeholder="Contoh: K001"
                   value="<?= aman($val_id); ?>"
                   <?= $edit_kategori ? 'readonly' : ''; ?>
                   required>

            <label>Nama kategori:</label>
            <input type="text"
                   name="nama_kategori"
                   maxlength="20"
                   placeholder="Masukkan Nama kategori"
                   value="<?= aman($val_nama); ?>"
                   required>

            <button type="submit">
                <?= $edit_kategori ? "💾 Update" : "✅ Tambah"; ?>
            </button>

            <?php if ($edit_kategori): ?>
                <a href="kategori.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar kategori</h3>
        <table>
            <thead>
                <tr>
                    <th>ID kategori</th>
                    <th>Nama kategori</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_kategori']); ?></td>
                        <td><?= aman($row['nama_kategori']); ?></td>
                        <td>
                            <a href="kategori.php?edit=<?= urlencode($row['id_kategori']); ?>"
                               class="btn-edit">Edit</a>

                            <form method="POST"
                                  action="kategori.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data kategori ini?');">
                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden"
                                       name="aksi"
                                       value="delete">
                                <input type="hidden"
                                       name="id_kategori"
                                       value="<?= aman($row['id_kategori']); ?>">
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
                        Belum ada data kategori.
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