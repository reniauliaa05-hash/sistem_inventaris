<?php
session_start();
require_once '../config/config.php';

// Cek login admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get statistics
$total_barang = 0;
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang");
if($result) $total_barang = mysqli_fetch_assoc($result)['total'];

$total_peminjaman = 0;
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman");
if($result) $total_peminjaman = mysqli_fetch_assoc($result)['total'];

$barang_tersedia = 0;
$result = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM barang WHERE jumlah > 0");
if($result) $barang_tersedia = mysqli_fetch_assoc($result)['total'] ?? 0;

$peminjaman_aktif = 0;
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'Dipinjam'");
if($result) $peminjaman_aktif = mysqli_fetch_assoc($result)['total'];

// Get daftar barang
$barang_list = [];
$result = mysqli_query($conn, "SELECT *, 
    CASE 
        WHEN jumlah <= 0 THEN 'Habis'
        WHEN jumlah <= 5 THEN 'Hampir Habis'
        ELSE 'Tersedia'
    END as status 
    FROM barang ORDER BY id_barang DESC");
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $barang_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Inventaris</title>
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
        .dashboard-container {
            display: flex;
        }
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
            transition: all 0.3s;
            z-index: 100;
        }
        .sidebar-header {
            padding: 25px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header .navbar-logo {
            font-size: 22px;
            font-weight: bold;
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        .sidebar-header .navbar-logo i {
            margin-right: 8px;
            font-size: 24px;
        }
        .sidebar-header p {
            font-size: 12px;
            opacity: 0.7;
            margin-top: 8px;
        }
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            gap: 12px;
            transition: 0.3s;
            border-left: 4px solid transparent;
        }
        .sidebar-menu li a:hover,
        .sidebar-menu li.active a {
            background: rgba(67,97,238,0.3);
            border-left-color: #4361ee;
            color: white;
        }
        .sidebar-menu li a i {
            width: 22px;
            font-size: 18px;
        }
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 20px;
            width: 100%;
        }
        .top-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .page-title {
            font-size: 24px;
            color: #2b2d42;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .badge-admin {
            background: #4361ee;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-info h3 {
            font-size: 13px;
            color: #6c757d;
            margin-bottom: 8px;
        }
        .stat-info h2 {
            font-size: 28px;
            color: #2b2d42;
        }
        .stat-icon {
            font-size: 40px;
            opacity: 0.3;
        }
        /* Card */
        .card {
            background: white;
            border-radius: 15px;
            margin-bottom: 25px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .card-header h3 {
            font-size: 18px;
            color: #2b2d42;
        }
        .card-header h3 i {
            margin-right: 10px;
            color: #4361ee;
        }
        .btn-add {
            background: #06d6a0;
            color: white;
            padding: 8px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-add:hover {
            background: #05b888;
            transform: translateY(-2px);
        }
        .card-body {
            padding: 20px 25px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        table th {
            background: #f8f9fa;
            font-weight: 600;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .badge-warning {
            background: #fff3cd;
            color: #856404;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .btn-edit {
            background: #fb8500;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
            margin-right: 5px;
        }
        .btn-delete {
            background: #ef476f;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            display: inline-block;
        }
        .btn-edit:hover, .btn-delete:hover {
            transform: translateY(-2px);
        }
        /* Menu Toggle untuk mobile */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: #4361ee;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 20px;
        }
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1000;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard-container">
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="dashboard.php" class="navbar-logo">
                    <i class="fas fa-boxes"></i> InventarisApp
                </a>
                <p>Admin Panel</p>
            </div>
            <ul class="sidebar-menu">
                <li class="active"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
                <li><a href="data_peminjaman.php"><i class="fas fa-clipboard-list"></i> Data Peminjaman</a></li>
                <li><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
                <li><a href="laporan.php"><i class="fas fa-chart-line"></i> Laporan</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Dashboard Admin</h2>
                <div class="user-info">
                    <span>👋 Halo, <?= $_SESSION['nama'] ?? 'Admin' ?></span>
                    <span class="badge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>TOTAL BARANG</h3>
                        <h2><?= $total_barang ?></h2>
                    </div>
                    <div class="stat-icon">📦</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>BARANG TERSEDIA</h3>
                        <h2><?= $barang_tersedia ?></h2>
                    </div>
                    <div class="stat-icon">✅</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>TOTAL PEMINJAMAN</h3>
                        <h2><?= $total_peminjaman ?></h2>
                    </div>
                    <div class="stat-icon">📋</div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>PEMINJAMAN AKTIF</h3>
                        <h2><?= $peminjaman_aktif ?></h2>
                    </div>
                    <div class="stat-icon">⏳</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-box"></i> Daftar Barang</h3>
                    <a href="tambah_barang.php" class="btn-add"><i class="fas fa-plus"></i> Tambah Barang</a>
                </div>
                <div class="card-body">
                    <?php if(empty($barang_list)): ?>
                        <p style="text-align: center; padding: 40px;">Belum ada data barang. Silakan tambah barang terlebih dahulu.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Barang</th>
                                    <th>Jumlah</th>
                                    <th>Kondisi</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($barang_list as $barang): ?>
                                <tr>
                                    <td><?= $barang['id_barang'] ?></td>
                                    <td><?= htmlspecialchars($barang['nama_barang']) ?></td>
                                    <td><?= $barang['jumlah'] ?> unit</p>
                                    <td>
                                        <span class="badge-<?= $barang['kondisi_barang'] == 'Baik' ? 'success' : 'danger' ?>">
                                            <?= $barang['kondisi_barang'] ?>
                                        </span>
                                    </p>
                                    <td>
                                        <span class="badge-<?= $barang['status'] == 'Tersedia' ? 'success' : ($barang['status'] == 'Hampir Habis' ? 'warning' : 'danger') ?>">
                                            <?= $barang['status'] ?>
                                        </span>
                                    </p>
                                    <td>
                                        <a href="edit_barang.php?id=<?= $barang['id_barang'] ?>" class="btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="hapus_barang.php?id=<?= $barang['id_barang'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i> Hapus</a>
                                    </p>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>