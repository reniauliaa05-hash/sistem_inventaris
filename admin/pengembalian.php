<?php
session_start();
require_once '../config/config.php';

// Cek login admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Ambil daftar peminjaman yang masih dipinjam
$peminjaman_list = [];
$sql = "SELECT p.*, u.nama as nama_user, b.nama_barang, b.kondisi_barang as kondisi_awal
        FROM peminjaman p 
        JOIN user u ON p.id_user = u.id_user 
        JOIN barang b ON p.id_barang = b.id_barang 
        WHERE p.status = 'Dipinjam'
        ORDER BY p.tanggal_pinjam ASC";
$result = mysqli_query($conn, $sql);
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        // Hitung hari peminjaman
        $tgl_pinjam = new DateTime($row['tanggal_pinjam']);
        $tgl_sekarang = new DateTime();
        $selisih = $tgl_pinjam->diff($tgl_sekarang);
        $row['hari_ke'] = $selisih->days;
        $row['terlambat'] = $selisih->days > 7 ? $selisih->days - 7 : 0;
        $row['denda_keterlambatan'] = $row['terlambat'] * 5000;
        $row['denda'] = $row['denda_keterlambatan'];
        $peminjaman_list[] = $row;
    }
}

// Proses pengembalian
$message = '';
$error = '';
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kembalikan'])) {
    $id_pinjam = (int)$_POST['id_pinjam'];
    $kondisi_barang = $_POST['kondisi_barang'];
    
    // Ambil data peminjaman
    $ambil = mysqli_query($conn, "SELECT p.*, b.nama_barang FROM peminjaman p JOIN barang b ON p.id_barang = b.id_barang WHERE p.id_pinjam = $id_pinjam AND p.status = 'Dipinjam'");
    
    if($ambil && mysqli_num_rows($ambil) > 0) {
        $data = mysqli_fetch_assoc($ambil);
        
        // Hitung denda keterlambatan
        $tgl_pinjam = new DateTime($data['tanggal_pinjam']);
        $tgl_sekarang = new DateTime();
        $selisih = $tgl_pinjam->diff($tgl_sekarang);
        $terlambat = $selisih->days > 7 ? $selisih->days - 7 : 0;
        $denda_keterlambatan = $terlambat * 5000;
        
        // Hitung denda kerusakan
        $denda_kerusakan = 0;
        if($kondisi_barang == 'Rusak') {
            $denda_kerusakan = $data['jumlah_pinjam'] * 25000;
        }
        
        $total_denda = $denda_keterlambatan + $denda_kerusakan;
        
        // Update peminjaman
        $tgl_kembali = date('Y-m-d');
        $update = "UPDATE peminjaman SET tanggal_kembali = '$tgl_kembali', status = 'Dikembalikan', denda = $total_denda WHERE id_pinjam = $id_pinjam";
        
        if(mysqli_query($conn, $update)) {
            // Update stok dan kondisi barang
            $update_barang = "UPDATE barang SET jumlah = jumlah + {$data['jumlah_pinjam']}, kondisi_barang = '$kondisi_barang' WHERE id_barang = {$data['id_barang']}";
            
            if(mysqli_query($conn, $update_barang)) {
                $message = "Pengembalian barang berhasil!";
                if($total_denda > 0) {
                    $message .= " Total denda: Rp " . number_format($total_denda, 0, ',', '.');
                }
                echo "<script>setTimeout(function() { window.location.href = 'pengembalian.php'; }, 1500);</script>";
            } else {
                $error = "Gagal update stok barang: " . mysqli_error($conn);
            }
        } else {
            $error = "Gagal update peminjaman: " . mysqli_error($conn);
        }
    } else {
        $error = "Data peminjaman tidak ditemukan atau sudah dikembalikan";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Barang - Admin</title>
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

        /* Alert */
        .alert {
            padding: 12px 20px;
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
                transform: translateX(-30px);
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

        /* Card */
        .card {
            background: white;
            border-radius: 15px;
            margin-bottom: 25px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 20px 25px;
        }

        .card-header h3 {
            font-size: 18px;
        }

        .card-header h3 i {
            margin-right: 10px;
        }

        .card-body {
            padding: 20px 25px;
            overflow-x: auto;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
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

        /* Badges */
        .badge-warning {
            background: #fff3cd;
            color: #856404;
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

        .badge-success {
            background: #d4edda;
            color: #155724;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }

        /* Button */
        .btn-submit {
            background: #06d6a0;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #05b888;
            transform: translateY(-2px);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            max-width: 450px;
            width: 90%;
            padding: 25px;
            animation: fadeInUp 0.3s ease;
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

        .modal-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
        }

        .modal-header h3 {
            color: #4361ee;
            font-size: 20px;
        }

        .modal-header h3 i {
            margin-right: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2b2d42;
        }

        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group select:focus {
            outline: none;
            border-color: #4361ee;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-confirm {
            background: #06d6a0;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-confirm:hover {
            background: #05b888;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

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
            table th,
            table td {
                padding: 8px 10px;
                font-size: 12px;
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
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="tambah_barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
                <li><a href="data_peminjaman.php"><i class="fas fa-clipboard-list"></i> Data Peminjaman</a></li>
                <li class="active"><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
                <li><a href="laporan.php"><i class="fas fa-chart-line"></i> Laporan</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="top-bar">
                <h2 class="page-title">Pengembalian Barang</h2>
                <div class="user-info">
                    <span>👋 Halo, <?= $_SESSION['nama'] ?? 'Admin' ?></span>
                    <span class="badge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $message ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-undo-alt"></i> Daftar Barang yang Sedang Dipinjam</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($peminjaman_list)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Tidak ada barang yang sedang dipinjam</p>
                            <small>Semua barang sudah dikembalikan</small>
                        </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Peminjam</th>
                                    <th>Barang</th>
                                    <th>Jumlah</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Hari ke-</th>
                                    <th>Denda</th>
                                    <th>Aksi</th>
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
                                        <?= $pinjam['hari_ke'] ?>
                                        <?php if($pinjam['terlambat'] > 0): ?>
                                            <span class="badge-danger" style="display: inline-block; margin-left: 5px;">Terlambat <?= $pinjam['terlambat'] ?> hari</span>
                                        <?php endif; ?>
                                    </p>
                                    <td>
                                        <?php if($pinjam['denda'] > 0): ?>
                                            <span style="color: #ef476f; font-weight: bold;">Rp <?= number_format($pinjam['denda'], 0, ',', '.') ?></span>
                                        <?php else: ?>
                                            <span class="badge-success">Tepat waktu</span>
                                        <?php endif; ?>
                                    </p>
                                    <td>
                                        <button class="btn-submit" onclick="openModal(<?= $pinjam['id_pinjam'] ?>, <?= $pinjam['terlambat'] ?>, <?= $pinjam['jumlah_pinjam'] ?>)">
                                            <i class="fas fa-undo-alt"></i> Kembalikan
                                        </button>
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

    <!-- Modal Konfirmasi Pengembalian -->
    <div id="kembaliModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-undo-alt"></i> Konfirmasi Pengembalian</h3>
            </div>
            <form method="POST">
                <input type="hidden" name="id_pinjam" id="id_pinjam">
                <div class="form-group">
                    <label><i class="fas fa-clipboard-list"></i> Kondisi Barang Saat Dikembalikan</label>
                    <select name="kondisi_barang" required>
                        <option value="Baik">✅ Baik</option>
                        <option value="Rusak">❌ Rusak - Denda Rp 25.000/unit</option>
                        <option value="Perbaikan">🔧 Perbaikan</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" name="kembalikan" class="btn-confirm">
                        <i class="fas fa-check"></i> Konfirmasi Kembalikan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentTerlambat = 0;
        let currentJumlah = 0;

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        function openModal(id, terlambat, jumlah) {
            document.getElementById('id_pinjam').value = id;
            currentTerlambat = terlambat;
            currentJumlah = jumlah;
            document.getElementById('kembaliModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('kembaliModal').classList.remove('active');
        }
        
        window.onclick = function(event) {
            if(event.target.classList.contains('modal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>