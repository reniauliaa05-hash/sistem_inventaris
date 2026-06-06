<?php
session_start();
require_once '../config/config.php';

// Cek login admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil semua data peminjaman (untuk admin)
$peminjaman_list = [];
$sql = "SELECT p.*, u.nama as nama_user, b.nama_barang 
        FROM peminjaman p 
        JOIN user u ON p.id_user = u.id_user 
        JOIN barang b ON p.id_barang = b.id_barang 
        ORDER BY p.tanggal_pinjam DESC";
$result = mysqli_query($conn, $sql);
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $peminjaman_list[] = $row;
    }
}

// Hitung statistik
$total_peminjaman = count($peminjaman_list);
$total_dipinjam = 0;
$total_dikembalikan = 0;
$total_denda = 0;

foreach($peminjaman_list as $p) {
    if($p['status'] == 'Dipinjam') $total_dipinjam++;
    if($p['status'] == 'Dikembalikan') $total_dikembalikan++;
    $total_denda += $p['denda'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjaman - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; }
        
        .dashboard-container { display: flex; }
        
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
        .page-title { font-size: 24px; color: #2b2d42; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .badge-admin { background: #4361ee; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 13px; color: #6c757d; margin-bottom: 10px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #4361ee; }
        .stat-card .denda { color: #ef476f; }
        
        /* Card */
        .card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 20px 25px;
        }
        .card-header h3 { font-size: 18px; }
        .card-header h3 i { margin-right: 10px; }
        .card-body { padding: 20px 25px; overflow-x: auto; }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { 
            padding: 12px 15px; 
            text-align: left; 
            border-bottom: 1px solid #e0e0e0; 
        }
        table th { 
            background: #f8f9fa; 
            font-weight: 600; 
            color: #2b2d42;
        }
        table tbody tr:hover {
            background: rgba(67, 97, 238, 0.05);
        }
        
        .badge-warning { 
            background: #fff3cd; 
            color: #856404; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 12px; 
            display: inline-block; 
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i { font-size: 60px; margin-bottom: 15px; opacity: 0.5; }
        
        /* Menu Toggle */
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
            .menu-toggle { display: block; }
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 1000;
            }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr; }
            table th, table td { padding: 8px 10px; font-size: 12px; }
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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
                <li class="active"><a href="data_peminjaman.php"><i class="fas fa-clipboard-list"></i> Data Peminjaman</a></li>
                <li><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
                <li><a href="laporan.php"><i class="fas fa-chart-line"></i> Laporan</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Data Peminjaman</h2>
                <div class="user-info">
                    <span>👋 Halo, <?= $_SESSION['nama'] ?? 'Admin' ?></span>
                    <span class="badge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                </div>
            </div>

            <!-- Statistik -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Peminjaman</h3>
                    <div class="number"><?= $total_peminjaman ?></div>
                </div>
                <div class="stat-card">
                    <h3>Sedang Dipinjam</h3>
                    <div class="number"><?= $total_dipinjam ?></div>
                </div>
                <div class="stat-card">
                    <h3>Selesai Dikembalikan</h3>
                    <div class="number"><?= $total_dikembalikan ?></div>
                </div>
                <div class="stat-card">
                    <h3>Total Denda</h3>
                    <div class="number denda">Rp <?= number_format($total_denda, 0, ',', '.') ?></div>
                </div>
            </div>

            <!-- Tabel Data Peminjaman -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-clipboard-list"></i> Semua Data Peminjaman</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($peminjaman_list)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Belum ada data peminjaman</p>
                            <small>Silakan tunggu user melakukan peminjaman</small>
                        </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Peminjam</th>
                                    <th>Barang</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal Pinjam</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Status</th>
                                    <th>Denda</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($peminjaman_list as $pinjam): ?>
                                <tr>
                                    <td><?= $pinjam['id_pinjam'] ?></td>
                                    <td><?= htmlspecialchars($pinjam['nama_user']) ?></td>
                                    <td><?= htmlspecialchars($pinjam['nama_barang']) ?></p>
                                    <td><?= $pinjam['jumlah_pinjam'] ?> unit</p>
                                    <td><?= date('d/m/Y', strtotime($pinjam['tanggal_pinjam'])) ?></p>
                                    <td>
                                        <?php
                                        if(isset($pinjam['tanggal_kembali']) && $pinjam['tanggal_kembali'] != '' && $pinjam['tanggal_kembali'] != NULL) {
                                            echo date('d/m/Y', strtotime($pinjam['tanggal_kembali']));
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </p>
                                    <td>
                                        <?php
                                        $status = isset($pinjam['status']) ? $pinjam['status'] : 'Dipinjam';
                                        if($status == 'Dipinjam') {
                                            echo '<span class="badge-warning"><i class="fas fa-clock"></i> Dipinjam</span>';
                                        } elseif($status == 'Dikembalikan') {
                                            echo '<span class="badge-success"><i class="fas fa-check-circle"></i> Dikembalikan</span>';
                                        } elseif($status == 'Terlambat') {
                                            echo '<span class="badge-danger"><i class="fas fa-exclamation-triangle"></i> Terlambat</span>';
                                        } else {
                                            echo '<span class="badge-warning">' . $status . '</span>';
                                        }
                                        ?>
                                    </p>
                                    <td>
                                        <?php
                                        if(isset($pinjam['denda']) && $pinjam['denda'] > 0) {
                                            echo '<span style="color: #ef476f; font-weight: bold;">Rp ' . number_format($pinjam['denda'], 0, ',', '.') . '</span>';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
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