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

// Ambil daftar barang
$barang_list = [];
$sql = "SELECT *, 
        CASE 
            WHEN jumlah <= 0 THEN 'Habis'
            WHEN jumlah <= 5 THEN 'Hampir Habis'
            ELSE 'Tersedia'
        END as status 
        FROM barang 
        ORDER BY id_barang DESC";
$result = mysqli_query($conn, $sql);
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $barang_list[] = $row;
    }
}

// Ambil pesan sukses/error
$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang - User</title>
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
        .btn-pinjam {
            background: #06d6a0;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-pinjam:hover {
            background: #05b888;
            transform: translateY(-2px);
        }

        .btn-pinjam:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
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

        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #4361ee;
        }

        .form-group input[readonly] {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .modal-footer {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-submit {
            background: #06d6a0;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
        }

        .btn-submit:hover {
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

        small {
            display: block;
            margin-top: 5px;
            color: #6c757d;
            font-size: 12px;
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
            .btn-pinjam {
                padding: 5px 10px;
                font-size: 11px;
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
            <li><a href="daftar_barang.php" class="active"><i class="fas fa-box"></i> Daftar Barang</a></li>
            <li><a href="data_peminjaman.php"><i class="fas fa-clipboard-list"></i> Peminjaman Saya</a></li>
            <li><a href="pengembalian.php"><i class="fas fa-undo-alt"></i> Pengembalian</a></li>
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

        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-box"></i> Daftar Barang Tersedia</h3>
            </div>
            <div class="card-body">
                <?php if(empty($barang_list)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Belum ada data barang</p>
                        <small>Silakan hubungi admin untuk menambah barang</small>
                    </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Barang</th>
                            <th>Tersedia</th>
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
                            <td><strong><?= $barang['jumlah'] ?></strong> unit</td>
                            <td>
                                <?php
                                $kondisi_class = 'success';
                                if($barang['kondisi_barang'] == 'Rusak') $kondisi_class = 'danger';
                                if($barang['kondisi_barang'] == 'Perbaikan') $kondisi_class = 'warning';
                                ?>
                                <span class="badge-<?= $kondisi_class ?>">
                                    <?= $barang['kondisi_barang'] ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_class = 'success';
                                if($barang['status'] == 'Habis') $status_class = 'danger';
                                if($barang['status'] == 'Hampir Habis') $status_class = 'warning';
                                ?>
                                <span class="badge-<?= $status_class ?>">
                                    <?= $barang['status'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if($barang['jumlah'] > 0 && $barang['kondisi_barang'] == 'Baik'): ?>
                                    <button class="btn-pinjam" onclick="openModal(<?= $barang['id_barang'] ?>, '<?= htmlspecialchars($barang['nama_barang']) ?>', <?= $barang['jumlah'] ?>)">
                                        <i class="fas fa-hand-holding"></i> Pinjam
                                    </button>
                                <?php else: ?>
                                    <button class="btn-pinjam" disabled>
                                        <i class="fas fa-ban"></i> Tidak Tersedia
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Form Peminjaman -->
    <div id="pinjamModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-hand-holding-heart"></i> Form Peminjaman Barang</h3>
            </div>
            <form action="proses_pinjam.php" method="POST">
                <input type="hidden" name="id_barang" id="id_barang">
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Nama Barang</label>
                    <input type="text" id="nama_barang" readonly>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Tanggal Pinjam</label>
                    <input type="text" value="<?= date('d/m/Y') ?>" readonly>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-sort-numeric-up"></i> Jumlah Pinjam</label>
                    <input type="number" name="jumlah_pinjam" id="jumlah_pinjam" required min="1">
                    <small id="max_stok"></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-check"></i> Pinjam Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('pinjamModal');
        
        function openModal(id, nama, stok) {
            document.getElementById('id_barang').value = id;
            document.getElementById('nama_barang').value = nama;
            const jumlahInput = document.getElementById('jumlah_pinjam');
            jumlahInput.max = stok;
            document.getElementById('max_stok').innerHTML = '<i class="fas fa-info-circle"></i> Maksimal: ' + stok + ' unit';
            jumlahInput.value = 1;
            modal.classList.add('active');
        }
        
        function closeModal() {
            modal.classList.remove('active');
        }
        
        // Validasi jumlah pinjam
        const jumlahInput = document.getElementById('jumlah_pinjam');
        if(jumlahInput) {
            jumlahInput.addEventListener('change', function() {
                let max = parseInt(this.max);
                let value = parseInt(this.value);
                if(value > max) {
                    alert('Jumlah pinjam melebihi stok yang tersedia! Maksimal ' + max + ' unit.');
                    this.value = max;
                }
                if(value < 1 || isNaN(value)) {
                    this.value = 1;
                }
            });
        }
        
        // Tutup modal klik di luar
        window.onclick = function(event) {
            if(event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>