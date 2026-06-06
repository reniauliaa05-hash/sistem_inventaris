<?php
session_start();
require_once '../config/config.php';

// Cek login
if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Jika admin mencoba akses, redirect
if($_SESSION['role'] == 'admin') {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Cek apakah ada data POST
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: daftar_barang.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$id_barang = (int)$_POST['id_barang'];
$jumlah = (int)$_POST['jumlah_pinjam'];

// Validasi jumlah
if($jumlah <= 0) {
    header("Location: daftar_barang.php?error=Jumlah pinjam harus lebih dari 0");
    exit();
}

// Cek stok barang
$cek = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang = $id_barang");
if(!$cek || mysqli_num_rows($cek) == 0) {
    header("Location: daftar_barang.php?error=Barang tidak ditemukan");
    exit();
}

$barang = mysqli_fetch_assoc($cek);

if($barang['jumlah'] < $jumlah) {
    header("Location: daftar_barang.php?error=Stok tidak mencukupi! Tersisa {$barang['jumlah']} unit");
    exit();
}

if($barang['kondisi_barang'] != 'Baik') {
    header("Location: daftar_barang.php?error=Barang sedang {$barang['kondisi_barang']}, tidak bisa dipinjam");
    exit();
}

// Proses peminjaman
$tgl_pinjam = date('Y-m-d');
$sql = "INSERT INTO peminjaman (id_user, id_barang, jumlah_pinjam, tanggal_pinjam, status) 
        VALUES ($id_user, $id_barang, $jumlah, '$tgl_pinjam', 'Dipinjam')";

if(mysqli_query($conn, $sql)) {
    // Update stok
    $stok_baru = $barang['jumlah'] - $jumlah;
    mysqli_query($conn, "UPDATE barang SET jumlah = $stok_baru WHERE id_barang = $id_barang");
    
    header("Location: daftar_barang.php?success=Berhasil meminjam {$barang['nama_barang']} sebanyak $jumlah unit");
} else {
    header("Location: daftar_barang.php?error=Gagal memproses peminjaman: " . mysqli_error($conn));
}
exit();
?>