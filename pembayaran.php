<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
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

function rp($nilai) {
    return 'Rp ' . number_format((float)$nilai, 2, ',', '.');
}

function daftarKolom($db, $namaTabel) {
    $kolom = [];
    $s = $db->prepare(
        "SELECT COLUMN_NAME FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ?"
    );
    $s->bind_param('s', $namaTabel);
    $s->execute();
    $res = $s->get_result();
    while ($row = $res->fetch_assoc()) {
        $kolom[] = $row['COLUMN_NAME'];
    }
    $s->close();
    return $kolom;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$kolByr = daftarKolom($koneksi, 'tbl_pembayaran_010');
$hasJumlahBayarCol = in_array('jumlah_bayar', $kolByr, true);

$kolPlg = daftarKolom($koneksi, 'tbl_pelanggan_010');
$colPlgNama = in_array('nama_pelanggan', $kolPlg, true) ? 'nama_pelanggan' : null;

$metode = ['Tunai', 'Transfer', 'QRIS'];
$jenis  = ['DP / Bertahap', 'Pelunasan'];

$message = "";
$edit = false;
$input = [
    'id_pembayaran'    => '',
    'id_pesanan'       => '',
    'tanggal_bayar'    => date('Y-m-d\TH:i'),
    'metode_bayar'     => 'Tunai',
    'jenis_pembayaran' => 'Pelunasan',
    'jumlah_bayar'     => ''
];

$pelangganMap = [];
if ($colPlgNama) {
    $rPlg = $koneksi->query("SELECT id_pelanggan, `$colPlgNama` AS nama FROM tbl_pelanggan_010");
    while ($p = $rPlg->fetch_assoc()) {
        $pelangganMap[(string)$p['id_pelanggan']] = (string)$p['nama'];
    }
}

$totalTransaksiPerPesanan = [];
$rDet = $koneksi->query(
    "SELECT id_pesanan, COALESCE(SUM(jumlah * tarif), 0) AS total_transaksi
     FROM tbl_detail_pesanan_010
     GROUP BY id_pesanan"
);
while ($d = $rDet->fetch_assoc()) {
    $totalTransaksiPerPesanan[(string)$d['id_pesanan']] = (float)$d['total_transaksi'];
}

$ringkasanPesanan = [];
$rPsn = $koneksi->query(
    "SELECT id_pesanan, id_pelanggan, tanggal_pesanan
     FROM tbl_pesanan_010
     ORDER BY id_pesanan ASC"
);
while ($psn = $rPsn->fetch_assoc()) {
    $pid = (string)$psn['id_pesanan'];
    $plgId = (string)$psn['id_pelanggan'];
    $ringkasanPesanan[$pid] = [
        'id_pesanan'      => $pid,
        'id_pelanggan'    => $plgId,
        'nama_pelanggan'  => $pelangganMap[$plgId] ?? '-',
        'tanggal_pesanan' => (string)$psn['tanggal_pesanan'],
        'total_transaksi' => (float)($totalTransaksiPerPesanan[$pid] ?? 0.0)
    ];
}

// Ambil data pembayaran
$selByr = $hasJumlahBayarCol
    ? "id_pembayaran, id_pesanan, tanggal_bayar, metode_bayar, jumlah_bayar"
    : "id_pembayaran, id_pesanan, tanggal_bayar, metode_bayar";
$rByr = $koneksi->query(
    "SELECT $selByr
     FROM tbl_pembayaran_010
     ORDER BY tanggal_bayar DESC, id_pembayaran ASC"
);
$allPembayaranRows = $rByr ? $rByr->fetch_all(MYSQLI_ASSOC) : [];

// Hitung total pembayaran per pesanan
$totalBayarPerPesanan = [];
foreach ($allPembayaranRows as $bRow) {
    $pid = (string)($bRow['id_pesanan'] ?? '');
    if ($pid === '') continue;
    $nominalRow = $hasJumlahBayarCol
        ? (float)($bRow['jumlah_bayar'] ?? 0)
        : (float)($ringkasanPesanan[$pid]['total_transaksi'] ?? 0);
    $totalBayarPerPesanan[$pid] = ($totalBayarPerPesanan[$pid] ?? 0.0) + $nominalRow;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';
    $id   = trim((string)($_POST['id_pembayaran'] ?? ''));

    try {
        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || mb_strlen($id) > 4) {
            throw new RuntimeException("ID pembayaran atau aksi tidak valid.");
        }

        $edit = ($aksi === 'update');

        if ($aksi !== 'delete') {
            $input['id_pembayaran']    = $id;
            $input['id_pesanan']       = trim((string)($_POST['id_pesanan'] ?? ''));
            $input['tanggal_bayar']    = trim((string)($_POST['tanggal_bayar'] ?? ''));
            $input['metode_bayar']     = trim((string)($_POST['metode_bayar'] ?? ''));
            $input['jenis_pembayaran'] = trim((string)($_POST['jenis_pembayaran'] ?? 'Pelunasan'));
            $input['jumlah_bayar']     = trim((string)($_POST['jumlah_bayar'] ?? ''));

            $pid = $input['id_pesanan'];
            $m   = $input['metode_bayar'];
            $j   = $input['jenis_pembayaran'];
            $dt  = DateTime::createFromFormat('!Y-m-d\TH:i', $input['tanggal_bayar']);

            if (
                $pid === '' || mb_strlen($pid) > 4 ||
                !isset($ringkasanPesanan[$pid]) ||
                !$dt || $dt->format('Y-m-d\TH:i') !== $input['tanggal_bayar'] ||
                !in_array($m, $metode, true) ||
                !in_array($j, $jenis, true)
            ) {
                throw new RuntimeException("Lengkapi data pembayaran dengan benar.");
            }

            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $input['jumlah_bayar'])) {
                throw new RuntimeException("Jumlah bayar harus berupa angka valid (maks. 2 desimal).");
            }
            $nominal = (float)$input['jumlah_bayar'];
            if ($nominal <= 0) {
                throw new RuntimeException("Jumlah pembayaran harus lebih dari 0.");
            }

            $totalTrans = (float)$ringkasanPesanan[$pid]['total_transaksi'];
            if ($totalTrans <= 0) {
                throw new RuntimeException("Pesanan ini belum memiliki detail layanan / total transaksi.");
            }
            
            $sudahBayar = (float)($totalBayarPerPesanan[$pid] ?? 0.0);
            if ($edit && $hasJumlahBayarCol) {
                $stmtOld = $koneksi->prepare("SELECT jumlah_bayar FROM tbl_pembayaran_010 WHERE id_pembayaran = ?");
                $stmtOld->bind_param("s", $id);
                $stmtOld->execute();
                $oldRow = $stmtOld->get_result()->fetch_assoc();
                $stmtOld->close();
                if ($oldRow) {
                    $sudahBayar = max(0.0, $sudahBayar - (float)$oldRow['jumlah_bayar']);
                }
            }

            $sisaTagihan = max(0.0, $totalTrans - $sudahBayar);

            if ($j === 'Pelunasan' && abs($nominal - $sisaTagihan) > 0.01) {
                throw new RuntimeException("Pelunasan harus sama dengan sisa tagihan (" . rp($sisaTagihan) . ").");
            }

            $tanggalSql = $dt->format('Y-m-d H:i:s');

            if ($aksi === 'create') {
                $cek = $koneksi->prepare("SELECT id_pembayaran FROM tbl_pembayaran_010 WHERE id_pembayaran = ?");
                $cek->bind_param("s", $id);
                $cek->execute();
                $cek->store_result();
                if ($cek->num_rows > 0) {
                    $cek->close();
                    throw new RuntimeException("ID pembayaran sudah terdaftar!");
                }
                $cek->close();

                if ($hasJumlahBayarCol) {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pembayaran_010
                            (id_pembayaran, id_pesanan, tanggal_bayar, metode_bayar, jumlah_bayar)
                         VALUES (?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("ssssd", $id, $pid, $tanggalSql, $m, $nominal);
                } else {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pembayaran_010
                            (id_pembayaran, id_pesanan, tanggal_bayar, metode_bayar)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param("ssss", $id, $pid, $tanggalSql, $m);
                }
                $stmt->execute();
                $stmt->close();
                header("Location: pembayaran.php?success=1");
                exit();
            } else {
                if ($hasJumlahBayarCol) {
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_pembayaran_010
                         SET id_pesanan = ?, tanggal_bayar = ?, metode_bayar = ?, jumlah_bayar = ?
                         WHERE id_pembayaran = ?"
                    );
                    $stmt->bind_param("sssds", $pid, $tanggalSql, $m, $nominal, $id);
                } else {
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_pembayaran_010
                         SET id_pesanan = ?, tanggal_bayar = ?, metode_bayar = ?
                         WHERE id_pembayaran = ?"
                    );
                    $stmt->bind_param("ssss", $pid, $tanggalSql, $m, $id);
                }
                $stmt->execute();
                $stmt->close();
                header("Location: pembayaran.php?success=2");
                exit();
            }
        } else {
            $stmt = $koneksi->prepare("DELETE FROM tbl_pembayaran_010 WHERE id_pembayaran = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();
            header("Location: pembayaran.php?success=3");
            exit();
        }
    } catch (Throwable $e) {
        if ($e instanceof mysqli_sql_exception) {
            if ($e->getCode() == 1451) {
                $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
            } elseif ($e->getCode() == 1452) {
                $message = "ID pesanan tidak valid atau belum terdaftar.";
            } elseif ($e->getCode() == 1062) {
                $message = "ID pembayaran sudah terdaftar!";
            } else {
                error_log($e->getMessage());
                $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
            }
        } else {
            $message = $e->getMessage();
        }
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $editId = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare("SELECT $selByr FROM tbl_pembayaran_010 WHERE id_pembayaran = ?");
    $stmt->bind_param("s", $editId);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $input = array_merge($input, $data);
        $input['tanggal_bayar'] = date('Y-m-d\TH:i', strtotime($data['tanggal_bayar']));
        if (!$hasJumlahBayarCol) {
            $pid = (string)$data['id_pesanan'];
            $input['jumlah_bayar'] = (string)($ringkasanPesanan[$pid]['total_transaksi'] ?? 0);
        }
        $edit = true;
    } else {
        $message = "Data pembayaran tidak ditemukan!";
    }
}

$pesan_sukses = [
    '1' => 'Data pembayaran berhasil ditambahkan!',
    '2' => 'Data pembayaran berhasil diperbarui!',
    '3' => 'Data pembayaran berhasil dihapus!'
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran - Jasa Bordir</title>
    <link rel="stylesheet" href="css/style_theme-<?= aman($theme); ?>.css">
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
                <li><a href="pembayaran.php" class="active">Data Pembayaran</a></li>
            </ul>
        </nav>
    </header>

    <div class="sidebar">
        <h2>🐾 Jasa Bordir</h2>
        <a href="index.php">🏠 Dashboard</a>
        <a href="pelanggan.php">👤 Data Pelanggan</a>
        <a href="kategori.php">📋 Data Kategori</a>
        <a href="layanan.php">🤝 Data Layanan</a>
        <a href="pesanan.php">✂️ Data Pesanan</a>
        <a href="detail_pesanan.php">📝 Data Detail Pesanan</a>
        <a href="pembayaran.php" class="active">💳 Data Pembayaran</a>
    </div>

    <div class="container">
        <h2>💳 Data Pembayaran</h2>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>

        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <div class="info-box">
            <h4>📌 Ketentuan Transaksi & Pembayaran (Jasa Bordir)</h4>
            <ul>
                <li>Jumlah setiap layanan harus lebih dari 0; <strong>Subtotal = jumlah × tarif</strong>.</li>
                <li><strong>Total transaksi</strong> = jumlah seluruh subtotal pada pesanan; <strong>Total pembayaran</strong> = jumlah seluruh pembayaran; <strong>Sisa tagihan</strong> = total transaksi − total pembayaran.</li>
                <li>Atribut hasil perhitungan tidak disimpan permanen di tabel agar data tetap konsisten.</li>
                <li>Metode pembayaran yang didukung: <strong>Tunai</strong>, <strong>Transfer</strong>, dan <strong>QRIS</strong> (langsung/pelunasan maupun bertahap/DP).</li>
            </ul>
        </div>

        <form method="POST" action="pembayaran.php">
            <h3><?= $edit ? "✏️ Edit Data Pembayaran" : "➕ Tambah Data Pembayaran"; ?></h3>

            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create'; ?>">

            <label for="id_pembayaran">ID Pembayaran:</label>
            <input type="text" id="id_pembayaran" name="id_pembayaran" maxlength="4" placeholder="Contoh: B003"
                   value="<?= aman($input['id_pembayaran']); ?>" <?= $edit ? 'readonly' : ''; ?> required>

            <label for="id_pesanan">ID Pesanan:</label>
            <select id="id_pesanan" name="id_pesanan" required>
                <option value="">-- Pilih Pesanan --</option>
                <?php foreach ($ringkasanPesanan as $pid => $p):
                    $totalTrans = (float)$p['total_transaksi'];
                    $sudahBayar = (float)($totalBayarPerPesanan[$pid] ?? 0.0);
                    $sisa = max(0.0, $totalTrans - $sudahBayar);
                ?>
                    <option value="<?= aman($pid); ?>"
                            data-total="<?= aman($totalTrans); ?>"
                            data-bayar="<?= aman($sudahBayar); ?>"
                            data-sisa="<?= aman($sisa); ?>"
                        <?= ($input['id_pesanan'] === $pid) ? 'selected' : ''; ?>>
                        <?= aman($pid . ' - ' . $p['nama_pelanggan'] . ' (' . $p['tanggal_pesanan'] . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>