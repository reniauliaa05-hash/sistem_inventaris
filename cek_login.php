<?php
session_start();
require_once 'config/config.php';

$username = mysqli_real_escape_string($conn, $_POST['username']);
$password = md5($_POST['password']);

$sql = "SELECT * FROM user WHERE username = '$username' AND password = '$password'";
$result = mysqli_query($conn, $sql);

if(mysqli_num_rows($result) == 1) {
    $user = mysqli_fetch_assoc($result);
    $_SESSION['user_id'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $user['role'];
    
    // Redirect berdasarkan ROLE
    if($user['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/daftar_barang.php");
    }
    exit();
} else {
    header("Location: login.php?error=Username atau password salah");
    exit();
}
?>