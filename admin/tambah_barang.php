<?php
session_start();
require_once '../config/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_barang = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $jumlah = (int)$_POST['jumlah'];
    $kondisi_barang = $_POST['kondisi_barang'];
    
    $sql = "INSERT INTO barang (nama_barang, jumlah, kondisi_barang) VALUES ('$nama_barang', '$jumlah', '$kondisi_barang')";
    
    if(mysqli_query($conn, $sql)) {
        header("Location: dashboard.php?success=Barang berhasil ditambahkan");
    } else {
        $error = "Gagal menambahkan barang";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tambah Barang</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        .card { background: white; border-radius: 15px; padding: 30px; }
        .card-header { margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .btn { background: #4361ee; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; }
        .btn-back { background: #6c757d; text-decoration: none; padding: 10px 20px; border-radius: 8px; color: white; display: inline-block; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>Tambah Barang Baru</h2>
            </div>
            <?php if(isset($error)): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 8px; margin-bottom: 20px;"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="nama_barang" required>
                </div>
                <div class="form-group">
                    <label>Jumlah</label>
                    <input type="number" name="jumlah" required>
                </div>
                <div class="form-group">
                    <label>Kondisi Barang</label>
                    <select name="kondisi_barang" required>
                        <option value="Baik">Baik</option>
                        <option value="Rusak">Rusak</option>
                        <option value="Perbaikan">Perbaikan</option>
                    </select>
                </div>
                <button type="submit" class="btn">Simpan</button>
                <a href="dashboard.php" class="btn-back">Kembali</a>
            </form>
        </div>
    </div>
</body>
</html>