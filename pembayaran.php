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