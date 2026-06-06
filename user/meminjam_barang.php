<?php
session_start();
require_once '../config/config.php';

// Cek login admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Cek apakah ada parameter id
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: daftar_barang.php?error=ID barang tidak ditemukan");
    exit();
}

$id_barang = (int)$_GET['id'];

// Ambil data barang
$barang = null;
$query = "SELECT * FROM barang WHERE id_barang = $id_barang";
$result = mysqli_query($conn, $query);

if($result && mysqli_num_rows($result) > 0) {
    $barang = mysqli_fetch_assoc($result);
} else {
    header("Location: daftar_barang.php?error=Data barang tidak ditemukan");
    exit();
}

$error = '';
$success = '';

// Proses update data
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_barang = mysqli_real_escape_string($conn, trim($_POST['nama_barang']));
    $jumlah = (int)$_POST['jumlah'];
    $kondisi_barang = $_POST['kondisi_barang'];
    
    // Validasi
    if(empty($nama_barang)) {
        $error = "Nama barang tidak boleh kosong!";
    } elseif($jumlah < 0) {
        $error = "Jumlah barang tidak boleh negatif!";
    } else {
        $sql = "UPDATE barang SET 
                nama_barang = '$nama_barang',
                jumlah = '$jumlah',
                kondisi_barang = '$kondisi_barang'
                WHERE id_barang = $id_barang";
        
        if(mysqli_query($conn, $sql)) {
            $success = "Barang berhasil diupdate!";
            // Refresh data barang
            $result = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang = $id_barang");
            $barang = mysqli_fetch_assoc($result);
        } else {
            $error = "Gagal mengupdate barang: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - Inventaris</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
        }

        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .navbar-logo {
            font-size: 22px;
            font-weight: bold;
            color: #4361ee;
            text-decoration: none;
        }

        .navbar-logo i {
            margin-right: 5px;
        }

        .navbar-menu {
            display: flex;
            list-style: none;
            gap: 20px;
            flex-wrap: wrap;
        }

        .navbar-menu a {
            color: #2b2d42;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 14px;
        }

        .navbar-menu a:hover {
            background: #4361ee;
            color: white;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-name {
            font-weight: 500;
            font-size: 14px;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .badge-success {
            background: #4361ee;
            color: white;
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 20px 25px;
            font-size: 18px;
            font-weight: 600;
        }

        .card-header i {
            margin-right: 10px;
        }

        .card-body {
            padding: 30px;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #06d6a0;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #ef476f;
        }

        .alert i {
            font-size: 18px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2b2d42;
            font-size: 14px;
        }

        .form-group label i {
            margin-right: 8px;
            color: #4361ee;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4361ee;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .info-barang {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
        }

        .info-barang p {
            font-size: 13px;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .info-barang p i {
            margin-right: 8px;
            color: #4361ee;
        }

        .info-barang p:last-child {
            margin-bottom: 0;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .btn-primary {
            background: #06d6a0;
            color: white;
        }

        .btn-primary:hover {
            background: #05b888;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(6, 214, 160, 0.3);
        }

        .btn-danger {
            background: #ef476f;
            color: white;
        }

        .btn-danger:hover {
            background: #d63a5c;
            transform: translateY(-2px);
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
            }
            .navbar-menu {
                justify-content: center;
            }
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .button-group {
                flex-direction: column;
            }
            .btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="navbar-logo">
            <i class="fas fa-boxes"></i> InventarisApp
        </a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
            <li><a href="daftar_barang.php"><i class="fas fa-list"></i> Daftar Barang</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-name">
                <i class="fas fa-user-circle"></i> Halo, <?= htmlspecialchars($_SESSION['nama']) ?>
            </span>
            <span class="badge badge-success">
                <i class="fas fa-shield-alt"></i> Admin
            </span>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-edit"></i> Edit Barang
            </div>
            <div class="card-body">
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="info-barang">
                    <p><i class="fas fa-info-circle"></i> ID Barang: <strong>#<?= $barang['id_barang'] ?></strong></p>
                    <p><i class="fas fa-clock"></i> Dibuat pada: <?= date('d/m/Y H:i', strtotime($barang['created_at'] ?? date('Y-m-d'))) ?></p>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Nama Barang</label>
                        <input type="text" name="nama_barang" value="<?= htmlspecialchars($barang['nama_barang']) ?>" placeholder="Masukkan nama barang" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> Jumlah</label>
                            <input type="number" name="jumlah" value="<?= $barang['jumlah'] ?>" placeholder="Jumlah barang" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clipboard-list"></i> Kondisi Barang</label>
                            <select name="kondisi_barang" required>
                                <option value="Baik" <?= $barang['kondisi_barang'] == 'Baik' ? 'selected' : '' ?>>Baik</option>
                                <option value="Rusak" <?= $barang['kondisi_barang'] == 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                                <option value="Perbaikan" <?= $barang['kondisi_barang'] == 'Perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                            </select>
                        </div>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Barang
                        </button>
                        <a href="daftar_barang.php" class="btn btn-danger">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>