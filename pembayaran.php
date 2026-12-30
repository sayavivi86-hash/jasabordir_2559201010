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