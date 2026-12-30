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
$edit_layanan = null;

// Ambil daftar kategori untuk dropdown (foreign key id_kategori)
$kategori_list = [];
$res_kat = $koneksi->query(
    "SELECT id_kategori, nama_kategori
     FROM tbl_kategori_010
     ORDER BY id_kategori ASC"
);
if ($res_kat) {
    while ($k = $res_kat->fetch_assoc()) {
        $kategori_list[] = $k;
    }
}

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
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $id_kategori  = trim($_POST['id_kategori'] ?? '');
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $tarif        = trim($_POST['tarif'] ?? '');

            if ($id_layanan === '' || $id_kategori === ''
                || $nama_layanan === '' || $tarif === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_layanan) > 4 ||
                mb_strlen($id_kategori) > 4 ||
                mb_strlen($nama_layanan) > 50
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $tarif)) {
                $message = "Tarif harus berupa angka (maks. 999999.99, 2 angka desimal)!";
            } else {
                $cek = $koneksi->prepare(
                    "SELECT id_layanan
                     FROM tbl_layanan_010
                     WHERE id_layanan = ?"
                );
                $cek->bind_param("s", $id_layanan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID layanan sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_layanan_010
                            (id_layanan, id_kategori, nama_layanan, tarif)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssss",
                        $id_layanan,
                        $id_kategori,
                        $nama_layanan,
                        $tarif
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: layanan.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_layanan   = trim($_POST['id_layanan'] ?? '');
            $id_kategori  = trim($_POST['id_kategori'] ?? '');
            $nama_layanan = trim($_POST['nama_layanan'] ?? '');
            $tarif        = trim($_POST['tarif'] ?? '');

            if ($id_layanan === '' || $id_kategori === ''
                || $nama_layanan === '' || $tarif === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_layanan) > 4 ||
                mb_strlen($id_kategori) > 4 ||
                mb_strlen($nama_layanan) > 50
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $tarif)) {
                $message = "Tarif harus berupa angka (maks. 999999.99, 2 angka desimal)!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_layanan_010
                     SET id_kategori = ?,
                         nama_layanan = ?,
                         tarif = ?
                     WHERE id_layanan = ?"
                );
                $stmt->bind_param(
                    "ssss",
                    $id_kategori,
                    $nama_layanan,
                    $tarif,
                    $id_layanan
                );
                $stmt->execute();
                $stmt->close();
                header("Location: layanan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_layanan = trim($_POST['id_layanan'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_layanan_010 WHERE id_layanan = ?"
            );
            $stmt->bind_param("s", $id_layanan);
            $stmt->execute();
            $stmt->close();
            header("Location: layanan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID kategori tidak valid atau belum terdaftar!";
        } elseif ($e->getCode() == 1062) {
            $message = "ID layanan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_layanan = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_layanan_010 WHERE id_layanan = ?"
    );
    $stmt->bind_param("s", $id_layanan);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_layanan = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_layanan) {
        $message = "Data layanan tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT l.id_layanan, l.id_kategori, k.nama_kategori, l.nama_layanan, l.tarif
     FROM tbl_layanan_010 l
     LEFT JOIN tbl_kategori_010 k ON l.id_kategori = k.id_kategori
     ORDER BY l.id_layanan ASC"
);

$pesan_sukses = [
    '1' => 'Data layanan berhasil ditambahkan!',
    '2' => 'Data layanan berhasil diperbarui!',
    '3' => 'Data layanan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';

$val_id       = $edit_layanan['id_layanan']   ?? ($_POST['id_layanan'] ?? '');
$val_kategori = $edit_layanan['id_kategori']  ?? ($_POST['id_kategori'] ?? '');
$val_nama     = $edit_layanan['nama_layanan'] ?? ($_POST['nama_layanan'] ?? '');
$val_tarif    = $edit_layanan['tarif']        ?? ($_POST['tarif'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Layanan - Jasa Bordir</title>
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
        <a href="pelanggan.php">👤 Data Pelanggan</a>
        <a href="kategori.php">📋 Data Kategori</a>
        <a href="layanan.php" class="active">🤝 Data Layanan</a>
        <a href="pesanan.php">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>🤝 Data Layanan</h2>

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

        <form method="POST" action="layanan.php">
            <h3>
                <?= $edit_layanan
                    ? "✏️ Edit Data Layanan"
                    : "➕ Tambah Data Layanan"; ?>
            </h3>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden"
                   name="aksi"
                   value="<?= $edit_layanan ? 'update' : 'create'; ?>">

            <label>ID Layanan:</label>
            <input type="text"
                   name="id_layanan"
                   maxlength="4"
                   placeholder="Contoh: L001"
                   value="<?= aman($val_id); ?>"
                   <?= $edit_layanan ? 'readonly' : ''; ?>
                   required>

            <label>Kategori:</label>
            <select name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori_list as $kat): ?>
                    <option value="<?= aman($kat['id_kategori']); ?>"
                        <?= ($val_kategori === $kat['id_kategori']) ? 'selected' : ''; ?>>
                        <?= aman($kat['id_kategori']); ?> - <?= aman($kat['nama_kategori']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Nama Layanan:</label>
            <input type="text"
                   name="nama_layanan"
                   maxlength="50"
                   placeholder="Contoh: Bordir Logo"
                   value="<?= aman($val_nama); ?>"
                   required>

            <label>Tarif:</label>
            <input type="number"
                   name="tarif"
                   min="0"
                   max="999999.99"
                   step="0.01"
                   placeholder="Contoh: 25000"
                   value="<?= aman($val_tarif); ?>"
                   required>

            <button type="submit">
                <?= $edit_layanan ? "💾 Update" : "✅ Tambah"; ?>
            </button>

            <?php if ($edit_layanan): ?>
                <a href="layanan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Layanan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Layanan</th>
                    <th>Kategori</th>
                    <th>Nama Layanan</th>
                    <th>Tarif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_layanan']); ?></td>
                        <td>
                            <?= aman($row['id_kategori']); ?>
                            <?php if (!empty($row['nama_kategori'])): ?>
                                - <?= aman($row['nama_kategori']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?= aman($row['nama_layanan']); ?></td>
                        <td>Rp <?= aman(number_format((float)$row['tarif'], 2, ',', '.')); ?></td>
                        <td>
                            <a href="layanan.php?edit=<?= urlencode($row['id_layanan']); ?>"
                               class="btn-edit">Edit</a>

                            <form method="POST"
                                  action="layanan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data layanan ini?');">
                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden"
                                       name="aksi"
                                       value="delete">
                                <input type="hidden"
                                       name="id_layanan"
                                       value="<?= aman($row['id_layanan']); ?>">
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
                        Belum ada data layanan.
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