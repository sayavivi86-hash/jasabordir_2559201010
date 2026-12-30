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