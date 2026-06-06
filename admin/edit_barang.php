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
            if($result) {
                $barang = mysqli_fetch_assoc($result);
            }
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 12px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-logo {
            font-size: 20px;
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
            gap: 15px;
            flex-wrap: wrap;
        }

        .navbar-menu a {
            color: #2b2d42;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 8px;
            transition: 0.3s;
            font-size: 13px;
        }

        .navbar-menu a:hover {
            background: #4361ee;
            color: white;
        }

        /* Container */
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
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
            padding: 25px 30px;
        }

        .card-header h2 {
            font-size: 22px;
            font-weight: 600;
        }

        .card-header h2 i {
            margin-right: 10px;
        }

        .card-header p {
            font-size: 13px;
            opacity: 0.8;
            margin-top: 5px;
        }

        .card-body {
            padding: 30px;
        }

        /* Alert */
        .alert {
            padding: 12px 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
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

        /* Info Barang */
        .info-barang {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid #e0e0e0;
        }

        .info-barang .title {
            font-size: 14px;
            font-weight: 600;
            color: #4361ee;
            margin-bottom: 12px;
        }

        .info-barang .title i {
            margin-right: 8px;
        }

        .info-barang .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-barang .info-row:last-child {
            border-bottom: none;
        }

        .info-barang .info-label {
            font-weight: 500;
            color: #2b2d42;
        }

        .info-barang .info-value {
            color: #6c757d;
        }

        .info-barang .info-value strong {
            color: #4361ee;
            font-size: 18px;
        }

        /* Form */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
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
            border-radius: 12px;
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

        /* Button */
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #06d6a0 0%, #05b888 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(6, 214, 160, 0.3);
        }

        .btn-danger {
            background: #ef476f;
            color: white;
        }

        .btn-danger:hover {
            background: #d63a5c;
            transform: translateY(-2px);
        }

        /* Badge */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-baik {
            background: #d4edda;
            color: #155724;
        }

        .badge-rusak {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-perbaikan {
            background: #fff3cd;
            color: #856404;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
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
            .card-body {
                padding: 25px;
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
            <li><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah</a></li>
            <li><a href="daftar_barang.php"><i class="fas fa-list"></i> Barang</a></li>
            <li><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-edit"></i> Edit Barang
                </h2>
                <p><i class="fas fa-info-circle"></i> Silakan ubah data barang sesuai kebutuhan</p>
            </div>
            <div class="card-body">
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($success) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Info Barang -->
                <div class="info-barang">
                    <div class="title">
                        <i class="fas fa-info-circle"></i> Informasi Barang
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hashtag"></i> ID Barang</span>
                        <span class="info-value"><strong>#<?= $barang['id_barang'] ?></strong></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-tag"></i> Nama Barang</span>
                        <span class="info-value"><?= htmlspecialchars($barang['nama_barang']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-boxes"></i> Stok Saat Ini</span>
                        <span class="info-value"><strong><?= $barang['jumlah'] ?></strong> unit</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-clipboard-list"></i> Kondisi Saat Ini</span>
                        <span class="info-value">
                            <span class="badge badge-<?= strtolower($barang['kondisi_barang']) ?>">
                                <?= $barang['kondisi_barang'] ?>
                            </span>
                        </span>
                    </div>
                </div>
                
                <!-- Form Edit -->
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Nama Barang</label>
                        <input type="text" name="nama_barang" value="<?= htmlspecialchars($barang['nama_barang']) ?>" placeholder="Masukkan nama barang" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> Jumlah Stok</label>
                            <input type="number" name="jumlah" value="<?= $barang['jumlah'] ?>" placeholder="Jumlah barang" required min="0">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clipboard-list"></i> Kondisi Barang</label>
                            <select name="kondisi_barang" required>
                                <option value="Baik" <?php echo ($barang['kondisi_barang'] == 'Baik') ? 'selected' : ''; ?>>✅ Baik</option>
                                <option value="Rusak" <?php echo ($barang['kondisi_barang'] == 'Rusak') ? 'selected' : ''; ?>>❌ Rusak</option>
                                <option value="Perbaikan" <?php echo ($barang['kondisi_barang'] == 'Perbaikan') ? 'selected' : ''; ?>>🔧 Perbaikan</option>
                            </select>
                        </div>
                    </div>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update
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