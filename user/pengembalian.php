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

$id_user = $_SESSION['user_id'];

// Ambil daftar peminjaman user yang masih dipinjam
$peminjaman_list = [];
$sql = "SELECT p.*, b.nama_barang, b.kondisi_barang 
        FROM peminjaman p 
        JOIN barang b ON p.id_barang = b.id_barang 
        WHERE p.id_user = $id_user AND p.status = 'Dipinjam'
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
    $ambil = mysqli_query($conn, "SELECT p.*, b.nama_barang FROM peminjaman p JOIN barang b ON p.id_barang = b.id_barang WHERE p.id_pinjam = $id_pinjam AND p.id_user = $id_user AND p.status = 'Dipinjam'");
    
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
                $message = "Pengembalian barang {$data['nama_barang']} berhasil!";
                if($total_denda > 0) {
                    $message .= " Total denda: Rp " . number_format($total_denda, 0, ',', '.');
                }
                echo "<script>setTimeout(function() { window.location.href = 'pengembalian.php'; }, 2000);</script>";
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
    <title>Pengembalian Barang - User</title>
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

        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 25px;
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

        .navbar-menu a:hover,
        .navbar-menu a.active {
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

        .badge-user {
            background: #06d6a0;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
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

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
            }
            .navbar-menu {
                justify-content: center;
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
    <nav class="navbar">
        <a href="daftar_barang.php" class="navbar-logo">
            <i class="fas fa-boxes"></i> InventarisApp
        </a>
        <ul class="navbar-menu">
            <li><a href="daftar_barang.php"><i class="fas fa-box"></i> Daftar Barang</a></li>
            <li><a href="data_peminjaman.php"><i class="fas fa-clipboard-list"></i> Peminjaman Saya</a></li>
            <li><a href="pengembalian.php" class="active"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        <div class="navbar-user">
            <span class="user-name">
                <i class="fas fa-user-circle"></i> Halo, <?= htmlspecialchars($_SESSION['nama']) ?>
            </span>
            <span class="badge-user">
                <i class="fas fa-user"></i> User
            </span>
        </div>
    </nav>

    <div class="container">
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
                <h3><i class="fas fa-undo-alt"></i> Pengembalian Barang</h3>
            </div>
            <div class="card-body">
                <?php if(empty($peminjaman_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada barang yang sedang dipinjam</p>
                        <small>Anda belum meminjam barang atau semua sudah dikembalikan</small>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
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
                            <td><?= htmlspecialchars($pinjam['nama_barang']) ?></td>
                            <td><?= $pinjam['jumlah_pinjam'] ?> unit</td>
                            <td><?= date('d/m/Y', strtotime($pinjam['tanggal_pinjam'])) ?></td>
                            <td>
                                <?= $pinjam['hari_ke'] ?>
                                <?php if($pinjam['terlambat'] > 0): ?>
                                    <span class="badge-danger" style="display: inline-block; margin-left: 5px;">Terlambat <?= $pinjam['terlambat'] ?> hari</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($pinjam['denda_keterlambatan'] > 0): ?>
                                    <span class="badge-warning">Rp <?= number_format($pinjam['denda_keterlambatan'], 0, ',', '.') ?></span>
                                <?php else: ?>
                                    <span class="badge-success">Tepat waktu</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn-submit" onclick="openModal(<?= $pinjam['id_pinjam'] ?>, <?= $pinjam['terlambat'] ?>, <?= $pinjam['jumlah_pinjam'] ?>)">
                                    <i class="fas fa-undo-alt"></i> Kembalikan
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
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
                    <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" name="kembalikan" class="btn-confirm">Konfirmasi Kembalikan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentTerlambat = 0;
        let currentJumlah = 0;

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