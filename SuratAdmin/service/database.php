<?php

$hostname = "localhost";
$username = "root";
$password = "";
$database_name = "daftar_surat";

$db = mysqli_connect($hostname, $username, $password, $database_name);

if($db->connect_error) {
    echo "koneksi database rusak";
    die("error!");
}
?>