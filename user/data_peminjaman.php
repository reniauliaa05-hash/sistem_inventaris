<?php
session_start();
require_once '../config/config.php';

// Cek login
if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Jika admin mencoba akses, redirect ke admin
if($_SESSION['role'] == 'admin') {
    header("Location: ../admin/dashboard.php");
    exit();
}

// Ambil riwayat peminjaman user
$peminjaman_list = [];
$sql = "SELECT p.*, b.nama_barang 
        FROM peminjaman p 
        JOIN barang b ON p.id_barang = b.id_barang 
        WHERE p.id_user = {$_SESSION['user_id']} 
        ORDER BY p.tanggal_pinjam DESC";
$result = mysqli_query($conn, $sql);
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $peminjaman_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - User</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f0f2f5; }
        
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
        .navbar-logo { font-size: 22px; font-weight: bold; color: #4361ee; text-decoration: none; }
        .navbar-logo i { margin-right: 5px; }
        .navbar-menu { display: flex; list-style: none; gap: 20px; flex-wrap: wrap; }
        .navbar-menu a { 
            color: #2b2d42; 
            text-decoration: none; 
            padding: 8px 16px; 
            border-radius: 8px; 
            transition: 0.3s;
            font-size: 14px;
        }
        .navbar-menu a:hover, 
        .navbar-menu a.active { 
            background: #4361ee; 
            color: white; 
        }
        .navbar-user { display: flex; align-items: center; gap: 15px; }
        .badge-user { background: #06d6a0; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        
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
        
        @media (max-width: 768px) {
            .navbar { flex-direction: column; }
            .navbar-menu { justify-content: center; }
            table th, table td { padding: 8px 10px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="daftar_barang.php" class="navbar-logo">
            <i class="fas fa-boxes"></i> InventarisApp
        </a>
        <ul class="navbar-menu">
            <li><a href="daftar_barang.php"><i class="fas fa-box"></i> Daftar Barang</a></li>
            <li><a href="data_peminjaman.php" class="active"><i class="fas fa-clipboard-list"></i> Peminjaman Saya</a></li>
            <li><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        <div class="navbar-user">
            <span><i class="fas fa-user-circle"></i> Halo, <?= htmlspecialchars($_SESSION['nama']) ?></span>
            <span class="badge-user"><i class="fas fa-user"></i> User</span>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Riwayat Peminjaman Saya</h3>
            </div>
            <div class="card-body">
                <?php if(empty($peminjaman_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Belum ada riwayat peminjaman</p>
                        <small>Silakan pinjam barang terlebih dahulu</small>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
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
                            <td><?= htmlspecialchars($pinjam['nama_barang']) ?></td>
                            <td><?= $pinjam['jumlah_pinjam'] ?> unit</td>
                            <td><?= date('d/m/Y', strtotime($pinjam['tanggal_pinjam'])) ?></td>
                            <td>
                                <?php
                                if(isset($pinjam['tanggal_kembali']) && $pinjam['tanggal_kembali'] != '') {
                                    echo date('d/m/Y', strtotime($pinjam['tanggal_kembali']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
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
                            </td>
                            <td>
                                <?php
                                if(isset($pinjam['denda']) && $pinjam['denda'] > 0) {
                                    echo '<span style="color: #ef476f; font-weight: bold;">Rp ' . number_format($pinjam['denda'], 0, ',', '.') . '</span>';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>