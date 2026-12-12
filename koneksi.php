<?php

$host = "localhost";
$user = "root";
$pass = "";
$db = "dbpetshop_2559201019";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
