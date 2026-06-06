<?php
session_start();
require_once '../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Filter tanggal
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-t');

// Ambil data peminjaman
$peminjaman_list = [];
$sql = "SELECT p.*, u.nama as nama_user, b.nama_barang 
        FROM peminjaman p 
        JOIN user u ON p.id_user = u.id_user 
        JOIN barang b ON p.id_barang = b.id_barang 
        WHERE p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ORDER BY p.tanggal_pinjam DESC";
$result = mysqli_query($conn, $sql);
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $peminjaman_list[] = $row;
    }
}

// Hitung statistik dengan pengecekan aman
$total_peminjaman = count($peminjaman_list);
$total_denda = 0;
$total_dipinjam = 0;
$total_dikembalikan = 0;

foreach($peminjaman_list as $p) {
    // Cek denda dengan aman
    $total_denda += isset($p['denda']) ? (int)$p['denda'] : 0;
    
    // Cek status dengan aman
    $status = isset($p['status']) ? $p['status'] : 'Dipinjam';
    if($status == 'Dipinjam' || $status == 'Terlambat') {
        $total_dipinjam++;
    }
    if($status == 'Dikembalikan') {
        $total_dikembalikan++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman - Admin</title>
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
        .navbar-menu { display: flex; list-style: none; gap: 20px; flex-wrap: wrap; }
        .navbar-menu a { color: #2b2d42; text-decoration: none; padding: 8px 16px; border-radius: 8px; transition: 0.3s; }
        .navbar-menu a:hover { background: #4361ee; color: white; }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        .filter-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .filter-form { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .filter-group { flex: 1; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #2b2d42; }
        .filter-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; }
        .btn-filter { background: #4361ee; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; transition: 0.3s; }
        .btn-filter:hover { background: #3a0ca3; }
        .btn-print { background: #06d6a0; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; transition: 0.3s; }
        .btn-print:hover { background: #05b888; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .stat-card { background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 13px; color: #6c757d; margin-bottom: 10px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #4361ee; }
        .stat-card .denda { color: #ef476f; }
        
        .card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; padding: 20px 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .card-header h3 { font-size: 18px; }
        .card-header h3 i { margin-right: 10px; }
        .card-header small { font-size: 12px; opacity: 0.9; }
        .card-body { padding: 20px 25px; overflow-x: auto; }
        
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        table th { background: #f8f9fa; font-weight: 600; color: #2b2d42; }
        table tbody tr:hover { background: rgba(67, 97, 238, 0.05); }
        
        .badge-warning { background: #fff3cd; color: #856404; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .badge-success { background: #d4edda; color: #155724; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
        .badge-danger { background: #f8d7da; color: #721c24; padding: 4px 12px; border-radius: 20px; font-size: 12px; display: inline-block; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 60px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        @media print {
            .navbar, .filter-card, .btn-print, .btn-filter { display: none; }
            body { background: white; }
            .container { margin: 0; padding: 0; }
            .card { box-shadow: none; }
        }
        
        @media (max-width: 768px) {
            .navbar { flex-direction: column; }
            .navbar-menu { justify-content: center; }
            .card-header { flex-direction: column; align-items: flex-start; }
            table th, table td { padding: 8px 10px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="dashboard.php" class="navbar-logo">📦 InventarisApp</a>
        <ul class="navbar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="tambah_barang.php">Tambah Barang</a></li>
            <li><a href="pengembalian.php">Pengembalian</a></li>
            <li><a href="laporan.php" style="background:#4361ee; color:white;">Laporan</a></li>
            <li><a href="../logout.php">Logout</a></li>
        </ul>
        <div>Admin: <?= htmlspecialchars($_SESSION['nama']) ?></div>
    </nav>

    <div class="container">
        <div class="filter-card">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Tanggal Awal</label>
                    <input type="date" name="tgl_awal" value="<?= $tgl_awal ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Tanggal Akhir</label>
                    <input type="date" name="tgl_akhir" value="<?= $tgl_akhir ?>">
                </div>
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                <button type="button" class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak Laporan</button>
            </form>
        </div>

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

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Laporan Peminjaman Barang</h3>
                <small>Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> - <?= date('d/m/Y', strtotime($tgl_akhir)) ?></small>
            </div>
            <div class="card-body">
                <?php if(empty($peminjaman_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada data peminjaman pada periode ini</p>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID</th>
                            <th>Peminjam</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Tgl Pinjam</th>
                            <th>Tgl Kembali</th>
                            <th>Status</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach($peminjaman_list as $pinjam): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $pinjam['id_pinjam'] ?></td>
                            <td><?= htmlspecialchars($pinjam['nama_user']) ?></td>
                            <td><?= htmlspecialchars($pinjam['nama_barang']) ?></td>
                            <td><?= $pinjam['jumlah_pinjam'] ?> unit</td>
                            <td><?= date('d/m/Y', strtotime($pinjam['tanggal_pinjam'])) ?></td>
                            <td>
                                <?php
                                // Cek tanggal_kembali dengan aman
                                if(isset($pinjam['tanggal_kembali']) && $pinjam['tanggal_kembali'] != NULL && $pinjam['tanggal_kembali'] != '') {
                                    echo date('d/m/Y', strtotime($pinjam['tanggal_kembali']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                // Cek status dengan aman
                                $status = isset($pinjam['status']) ? $pinjam['status'] : 'Dipinjam';
                                $status_class = 'warning';
                                if($status == 'Dikembalikan') $status_class = 'success';
                                if($status == 'Terlambat') $status_class = 'danger';
                                ?>
                                <span class="badge-<?= $status_class ?>">
                                    <?= $status ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                // Cek denda dengan aman
                                $denda = isset($pinjam['denda']) ? (int)$pinjam['denda'] : 0;
                                echo $denda > 0 ? 'Rp ' . number_format($denda, 0, ',', '.') : '-';
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td colspan="8" style="text-align: right;">Total Denda:</td>
                            <td>Rp <?= number_format($total_denda, 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>