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

function validTanggal($tgl) {
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_pesanan = null;

$pelanggan_list = [];
$res_plg = $koneksi->query(
    "SELECT id_pelanggan, nama_pelanggan
     FROM tbl_pelanggan_010
     ORDER BY id_pelanggan ASC"
);
if ($res_plg) {
    while ($p = $res_plg->fetch_assoc()) {
        $pelanggan_list[] = $p;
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
            $id_pesanan      = trim($_POST['id_pesanan'] ?? '');
            $id_pelanggan    = trim($_POST['id_pelanggan'] ?? '');
            $tanggal_pesanan = trim($_POST['tanggal_pesanan'] ?? '');
            $tanggal_selesai = trim($_POST['tanggal_selesai'] ?? '');

            if ($id_pesanan === '' || $id_pelanggan === ''
                || $tanggal_pesanan === '' || $tanggal_selesai === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_pesanan) > 4 ||
                mb_strlen($id_pelanggan) > 4
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (
                !validTanggal($tanggal_pesanan) ||
                !validTanggal($tanggal_selesai)
            ) {
                $message = "Format tanggal tidak valid!";
            } elseif ($tanggal_selesai < $tanggal_pesanan) {
                $message = "Tanggal selesai tidak boleh lebih awal dari tanggal pesanan!";
            } else {
                $cek = $koneksi->prepare(
                    "SELECT id_pesanan
                     FROM tbl_pesanan_010
                     WHERE id_pesanan = ?"
                );
                $cek->bind_param("s", $id_pesanan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID pesanan sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pesanan_010
                            (id_pesanan, id_pelanggan, tanggal_pesanan, tanggal_selesai)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssss",
                        $id_pesanan,
                        $id_pelanggan,
                        $tanggal_pesanan,
                        $tanggal_selesai
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: pesanan.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_pesanan      = trim($_POST['id_pesanan'] ?? '');
            $id_pelanggan    = trim($_POST['id_pelanggan'] ?? '');
            $tanggal_pesanan = trim($_POST['tanggal_pesanan'] ?? '');
            $tanggal_selesai = trim($_POST['tanggal_selesai'] ?? '');

            if ($id_pesanan === '' || $id_pelanggan === ''
                || $tanggal_pesanan === '' || $tanggal_selesai === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_pesanan) > 4 ||
                mb_strlen($id_pelanggan) > 4
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (
                !validTanggal($tanggal_pesanan) ||
                !validTanggal($tanggal_selesai)
            ) {
                $message = "Format tanggal tidak valid!";
            } elseif ($tanggal_selesai < $tanggal_pesanan) {
                $message = "Tanggal selesai tidak boleh lebih awal dari tanggal pesanan!";
            } else {
                $stmt = $koneksi->prepare(
                    "UPDATE tbl_pesanan_010
                     SET id_pelanggan = ?,
                         tanggal_pesanan = ?,
                         tanggal_selesai = ?
                     WHERE id_pesanan = ?"
                );
                $stmt->bind_param(
                    "ssss",
                    $id_pelanggan,
                    $tanggal_pesanan,
                    $tanggal_selesai,
                    $id_pesanan
                );
                $stmt->execute();
                $stmt->close();
                header("Location: pesanan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_pesanan = trim($_POST['id_pesanan'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_pesanan_010 WHERE id_pesanan = ?"
            );
            $stmt->bind_param("s", $id_pesanan);
            $stmt->execute();
            $stmt->close();
            header("Location: pesanan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID pelanggan tidak valid atau belum terdaftar!";
        } elseif ($e->getCode() == 1062) {
            $message = "ID pesanan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_pesanan = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_pesanan_010 WHERE id_pesanan = ?"
    );
    $stmt->bind_param("s", $id_pesanan);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_pesanan = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_pesanan) {
        $message = "Data pesanan tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT p.id_pesanan, p.id_pelanggan, pl.nama_pelanggan,
            p.tanggal_pesanan, p.tanggal_selesai
     FROM tbl_pesanan_010 p
     LEFT JOIN tbl_pelanggan_010 pl ON p.id_pelanggan = pl.id_pelanggan
     ORDER BY p.id_pesanan ASC"
);

$pesan_sukses = [
    '1' => 'Data pesanan berhasil ditambahkan!',
    '2' => 'Data pesanan berhasil diperbarui!',
    '3' => 'Data pesanan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';

$val_id        = $edit_pesanan['id_pesanan']      ?? ($_POST['id_pesanan'] ?? '');
$val_pelanggan = $edit_pesanan['id_pelanggan']    ?? ($_POST['id_pelanggan'] ?? '');
$val_tgl_pesan = $edit_pesanan['tanggal_pesanan'] ?? ($_POST['tanggal_pesanan'] ?? '');
$val_tgl_seles = $edit_pesanan['tanggal_selesai'] ?? ($_POST['tanggal_selesai'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pesanan - Jasa Bordir</title>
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
        <h2>🧵 Jasa Bordir</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="pelanggan.php">👤 Data Pelanggan</a>
        <a href="kategori.php">📋 Data Kategori</a>
        <a href="layanan.php">🤝 Data Layanan</a>
        <a href="pesanan.php" class="active">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>✂️ Data Pesanan</h2>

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

        <form method="POST" action="pesanan.php">
            <h3>
                <?= $edit_pesanan
                    ? "✏️ Edit Data Pesanan"
                    : "➕ Tambah Data Pesanan"; ?>
            </h3>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden"
                   name="aksi"
                   value="<?= $edit_pesanan ? 'update' : 'create'; ?>">

            <label>ID Pesanan:</label>
            <input type="text"
                   name="id_pesanan"
                   maxlength="4"
                   placeholder="Contoh: P001"
                   value="<?= aman($val_id); ?>"
                   <?= $edit_pesanan ? 'readonly' : ''; ?>
                   required>

            <label>Pelanggan:</label>
            <select name="id_pelanggan" required>
                <option value="">-- Pilih Pelanggan --</option>
                <?php foreach ($pelanggan_list as $plg): ?>
                    <option value="<?= aman($plg['id_pelanggan']); ?>"
                        <?= ($val_pelanggan === $plg['id_pelanggan']) ? 'selected' : ''; ?>>
                        <?= aman($plg['id_pelanggan']); ?> - <?= aman($plg['nama_pelanggan']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Tanggal Pesanan:</label>
            <input type="date"
                   name="tanggal_pesanan"
                   value="<?= aman($val_tgl_pesan); ?>"
                   required>

            <label>Tanggal Selesai:</label>
            <input type="date"
                   name="tanggal_selesai"
                   value="<?= aman($val_tgl_seles); ?>"
                   required>

            <button type="submit">
                <?= $edit_pesanan ? "💾 Update" : "✅ Tambah"; ?>
            </button>

            <?php if ($edit_pesanan): ?>
                <a href="pesanan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Pesanan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal Pesanan</th>
                    <th>Tanggal Selesai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= aman($row['id_pesanan']); ?></td>
                        <td>
                            <?= aman($row['id_pelanggan']); ?>
                            <?php if (!empty($row['nama_pelanggan'])): ?>
                                - <?= aman($row['nama_pelanggan']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?= aman($row['tanggal_pesanan']); ?></td>
                        <td><?= aman($row['tanggal_selesai']); ?></td>
                        <td>
                            <a href="pesanan.php?edit=<?= urlencode($row['id_pesanan']); ?>"
                               class="btn-edit">Edit</a>

                            <form method="POST"
                                  action="pesanan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data pesanan ini?');">
                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden"
                                       name="aksi"
                                       value="delete">
                                <input type="hidden"
                                       name="id_pesanan"
                                       value="<?= aman($row['id_pesanan']); ?>">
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
                        Belum ada data pesanan.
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