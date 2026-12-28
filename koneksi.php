<?php

$host = "localhost";
$user = "root";
$pass = "";
$db = "db_jasabordir_2559201010";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}