<?php
session_start();
if ($_SESSION['role'] != 'admin') header("Location: ../login.php");
include '../config/database.php';

$id = $_GET['id'];
$query = "DELETE FROM barang WHERE id_barang = $id";
mysqli_query($conn, $query);
header("Location: dashboard.php");
?>