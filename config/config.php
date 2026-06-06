<?php
$host = 'localhost';
$user = 'root';
$password = 'reniaulia';
$database = 'inventaris_rpl1';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");

function query($sql) {
    global $conn;
    return mysqli_query($conn, $sql);
}

function fetch_all($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    $data = [];
    while($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data;
}

function fetch_one($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_assoc($result);
}
?>