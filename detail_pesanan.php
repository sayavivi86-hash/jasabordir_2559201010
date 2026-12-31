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
$edit_detail = null;

$pesanan_list = [];
$res_psn = $koneksi->query(
    "SELECT id_pesanan, id_pelanggan, tanggal_pesanan
     FROM tbl_pesanan_010
     ORDER BY id_pesanan ASC"
);
if ($res_psn) {
    while ($p = $res_psn->fetch_assoc()) {
        $pesanan_list[] = $p;
    }
}

$layanan_list = [];
$res_lyn = $koneksi->query(
    "SELECT id_layanan, nama_layanan, tarif
     FROM tbl_layanan_010
     ORDER BY id_layanan ASC"
);
if ($res_lyn) {
    while ($l = $res_lyn->fetch_assoc()) {
        $layanan_list[] = $l;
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
            $id_detail         = trim($_POST['id_detail'] ?? '');
            $id_pesanan        = trim($_POST['id_pesanan'] ?? '');
            $id_layanan        = trim($_POST['id_layanan'] ?? '');
            $keterangan_desain = trim($_POST['keterangan_desain'] ?? '');
            $jumlah            = trim($_POST['jumlah'] ?? '');
            $tarif             = trim($_POST['tarif'] ?? '');

            if ($id_detail === '' || $id_pesanan === '' || $id_layanan === ''
                || $keterangan_desain === '' || $jumlah === '' || $tarif === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_detail) > 4 ||
                mb_strlen($id_pesanan) > 4 ||
                mb_strlen($id_layanan) > 4 ||
                mb_strlen($keterangan_desain) > 50
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($jumlah) || (int)$jumlah <= 0 || (int)$jumlah > 2147483647) {
                $message = "Jumlah harus berupa angka bulat lebih dari 0!";
            } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $tarif)) {
                $message = "Tarif harus berupa angka (maks. 999999.99, 2 angka desimal)!";
            } else {
                $jumlah_int = (int)$jumlah;

                $cek = $koneksi->prepare(
                    "SELECT id_detail
                     FROM tbl_detail_pesanan_010
                     WHERE id_detail = ?"
                );
                $cek->bind_param("s", $id_detail);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID detail sudah terdaftar!";
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_detail_pesanan_010
                            (id_detail, id_pesanan, id_layanan, keterangan_desain, jumlah, tarif)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssssis",
                        $id_detail,
                        $id_pesanan,
                        $id_layanan,
                        $keterangan_desain,
                        $jumlah_int,
                        $tarif
                    );
                    $stmt->execute();
                    $stmt->close();
                    header("Location: detail_pesanan.php?success=1");
                    exit();
                }
                $cek->close();
            }
        }

        if ($aksi === 'update') {
            $id_detail         = trim($_POST['id_detail'] ?? '');
            $id_pesanan        = trim($_POST['id_pesanan'] ?? '');
            $id_layanan        = trim($_POST['id_layanan'] ?? '');
            $keterangan_desain = trim($_POST['keterangan_desain'] ?? '');
            $jumlah            = trim($_POST['jumlah'] ?? '');
            $tarif             = trim($_POST['tarif'] ?? '');

            if ($id_detail === '' || $id_pesanan === '' || $id_layanan === ''
                || $keterangan_desain === '' || $jumlah === '' || $tarif === '') {
                $message = "Semua field wajib diisi!";
            } elseif (
                mb_strlen($id_detail) > 4 ||
                mb_strlen($id_pesanan) > 4 ||
                mb_strlen($id_layanan) > 4 ||
                mb_strlen($keterangan_desain) > 50
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } elseif (!ctype_digit($jumlah) || (int)$jumlah <= 0 || (int)$jumlah > 2147483647) {
                $message = "Jumlah harus berupa angka bulat lebih dari 0!";
            } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $tarif)) {
                $message = "Tarif harus berupa angka (maks. 999999.99, 2 angka desimal)!";
            } else {
                $jumlah_int = (int)$jumlah;

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_detail_pesanan_010
                     SET id_pesanan = ?,
                         id_layanan = ?,
                         keterangan_desain = ?,
                         jumlah = ?,
                         tarif = ?
                     WHERE id_detail = ?"
                );
                $stmt->bind_param(
                    "sssiss",
                    $id_pesanan,
                    $id_layanan,
                    $keterangan_desain,
                    $jumlah_int,
                    $tarif,
                    $id_detail
                );
                $stmt->execute();
                $stmt->close();
                header("Location: detail_pesanan.php?success=2");
                exit();
            }
        }

        if ($aksi === 'delete') {
            $id_detail = trim($_POST['id_detail'] ?? '');
            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_detail_pesanan_010 WHERE id_detail = ?"
            );
            $stmt->bind_param("s", $id_detail);
            $stmt->execute();
            $stmt->close();
            header("Location: detail_pesanan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena "
                     . "digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1452) {
            $message = "ID pesanan atau ID layanan tidak valid / belum terdaftar!";
        } elseif ($e->getCode() == 1062) {
            $message = "ID detail sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. "
                     . "Periksa koneksi dan struktur tabel.";
        }
    }
}

if (isset($_GET['edit'])) {
    $id_detail = trim($_GET['edit']);
    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_detail_pesanan_010 WHERE id_detail = ?"
    );
    $stmt->bind_param("s", $id_detail);
    $stmt->execute();
    $result_edit = $stmt->get_result();
    $edit_detail = $result_edit->fetch_assoc();
    $stmt->close();

    if (!$edit_detail) {
        $message = "Data detail pesanan tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT d.id_detail, d.id_pesanan, d.id_layanan,
            l.nama_layanan, d.keterangan_desain, d.jumlah, d.tarif
     FROM tbl_detail_pesanan_010 d
     LEFT JOIN tbl_layanan_010 l ON d.id_layanan = l.id_layanan
     ORDER BY d.id_detail ASC"
);

$pesan_sukses = [
    '1' => 'Data detail pesanan berhasil ditambahkan!',
    '2' => 'Data detail pesanan berhasil diperbarui!',
    '3' => 'Data detail pesanan berhasil dihapus!'
];
$success = $_GET['success'] ?? '';

$val_id         = $edit_detail['id_detail']         ?? ($_POST['id_detail'] ?? '');
$val_pesanan    = $edit_detail['id_pesanan']        ?? ($_POST['id_pesanan'] ?? '');
$val_layanan    = $edit_detail['id_layanan']        ?? ($_POST['id_layanan'] ?? '');
$val_keterangan = $edit_detail['keterangan_desain'] ?? ($_POST['keterangan_desain'] ?? '');
$val_jumlah     = $edit_detail['jumlah']            ?? ($_POST['jumlah'] ?? '');
$val_tarif      = $edit_detail['tarif']             ?? ($_POST['tarif'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Detail Pesanan - Jasa Bordir</title>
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
        <a href="pesanan.php">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php" class="active">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>📝 Data Detail Pesanan</h2>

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

        <form method="POST" action="detail_pesanan.php">
            <h3>
                <?= $edit_detail
                    ? "✏️ Edit Data Detail Pesanan"
                    : "➕ Tambah Data Detail Pesanan"; ?>
            </h3>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden"
                   name="aksi"
                   value="<?= $edit_detail ? 'update' : 'create'; ?>">

            <label>ID Detail:</label>
            <input type="text"
                   name="id_detail"
                   maxlength="4"
                   placeholder="Contoh: D001"
                   value="<?= aman($val_id); ?>"
                   <?= $edit_detail ? 'readonly' : ''; ?>
                   required>

            <label>ID Pesanan:</label>
            <select name="id_pesanan" required>
                <option value="">-- Pilih Pesanan --</option>
                <?php foreach ($pesanan_list as $psn): ?>
                    <option value="<?= aman($psn['id_pesanan']); ?>"
                        <?= ($val_pesanan === $psn['id_pesanan']) ? 'selected' : ''; ?>>
                        <?= aman($psn['id_pesanan']); ?> (<?= aman($psn['tanggal_pesanan']); ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Layanan:</label>
            <select name="id_layanan" id="id_layanan" required>
                <option value="">-- Pilih Layanan --</option>
                <?php foreach ($layanan_list as $lyn): ?>
                    <option value="<?= aman($lyn['id_layanan']); ?>"
                            data-tarif="<?= aman($lyn['tarif']); ?>"
                        <?= ($val_layanan === $lyn['id_layanan']) ? 'selected' : ''; ?>>
                        <?= aman($lyn['id_layanan']); ?> - <?= aman($lyn['nama_layanan']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Keterangan Desain:</label>
            <input type="text"
                   name="keterangan_desain"
                   maxlength="50"
                   placeholder="Contoh: Logo perusahaan warna emas"
                   value="<?= aman($val_keterangan); ?>"
                   required>

            <label>Jumlah:</label>
            <input type="number"
                   name="jumlah"
                   min="1"
                   step="1"
                   placeholder="Contoh: 10"
                   value="<?= aman($val_jumlah); ?>"
                   required>

            <label>Tarif:</label>
            <input type="number"
                   name="tarif"
                   id="tarif"
                   min="0"
                   max="999999.99"
                   step="0.01"
                   placeholder="Contoh: 25000"
                   value="<?= aman($val_tarif); ?>"
                   required>

            <button type="submit">
                <?= $edit_detail ? "💾 Update" : "✅ Tambah"; ?>
            </button>

            <?php if ($edit_detail): ?>
                <a href="detail_pesanan.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>

        <h3>📋 Daftar Detail Pesanan</h3>
        <table>
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>ID Pesanan</th>
                    <th>Layanan</th>
                    <th>Keterangan Desain</th>
                    <th>Jumlah</th>
                    <th>Tarif</th>
                    <th>Subtotal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php $subtotal = (int)$row['jumlah'] * (float)$row['tarif']; ?>
                    <tr>
                        <td><?= aman($row['id_detail']); ?></td>
                        <td><?= aman($row['id_pesanan']); ?></td>
                        <td>
                            <?= aman($row['id_layanan']); ?>
                            <?php if (!empty($row['nama_layanan'])): ?>
                                - <?= aman($row['nama_layanan']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?= aman($row['keterangan_desain']); ?></td>
                        <td><?= aman($row['jumlah']); ?></td>
                        <td>Rp <?= aman(number_format((float)$row['tarif'], 2, ',', '.')); ?></td>
                        <td>Rp <?= aman(number_format($subtotal, 2, ',', '.')); ?></td>
                        <td>
                            <a href="detail_pesanan.php?edit=<?= urlencode($row['id_detail']); ?>"
                               class="btn-edit">Edit</a>

                            <form method="POST"
                                  action="detail_pesanan.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus data detail pesanan ini?');">
                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden"
                                       name="aksi"
                                       value="delete">
                                <input type="hidden"
                                       name="id_detail"
                                       value="<?= aman($row['id_detail']); ?>">
                                <button type="submit" class="btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;">
                        Belum ada data detail pesanan.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn-back">⬅️ Kembali ke Dashboard</a>
    </div>

    <script>
        const selectLayanan = document.getElementById('id_layanan');
        const inputTarif = document.getElementById('tarif');
        if (selectLayanan && inputTarif) {
            selectLayanan.addEventListener('change', function () {
                const selected = this.options[this.selectedIndex];
                const tarifDefault = selected ? selected.getAttribute('data-tarif') : '';
                if (tarifDefault && inputTarif.value === '') {
                    inputTarif.value = tarifDefault;
                }
            });
        }
    </script>

    <footer>
        <p>&copy; 2026 My Website. All rights reserved.</p>
        <p>
            <a href="https://www.instagram.com/alvivida_?utm_source=qr&amp;igsh=c3d4OGlhZTlpZHdh" target="_blank" rel="noopener">Instagram</a>
        </p>
        <p>Contact: <a href="mailto:255920010010@umko.ac.id">255920010010@umko.ac.id</a></p>
    </footer>
</body>
</html>