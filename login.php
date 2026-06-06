<?php
session_start();

// Jika sudah login, redirect sesuai role
if(isset($_SESSION['user_id'])) {
    if($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/daftar_barang.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventaris Barang</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .login-card { background: white; border-radius: 30px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; width: 100%; max-width: 450px; animation: fadeInUp 0.6s ease; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        .login-header { background: linear-gradient(135deg, #4361ee, #3a0ca3); padding: 35px; text-align: center; color: white; }
        .login-header h1 { font-size: 32px; margin-bottom: 8px; font-weight: 700; letter-spacing: 1px; }
        .login-header h1 i { margin-right: 10px; font-size: 36px; }
        .login-header p { font-size: 14px; opacity: 0.9; }
        .login-body { padding: 35px; }
        .alert { padding: 12px 15px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; animation: shake 0.5s ease; }
        @keyframes shake { 0%,100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #ef476f; }
        .form-group { margin-bottom: 25px; position: relative; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #2b2d42; }
        .form-group input { width: 100%; padding: 14px 15px 14px 45px; border: 2px solid #e0e0e0; border-radius: 12px; font-size: 14px; transition: 0.3s; }
        .form-group input:focus { outline: none; border-color: #4361ee; box-shadow: 0 0 0 3px rgba(67,97,238,0.1); }
        .input-icon { position: absolute; left: 15px; top: 42px; color: #4361ee; }
        .btn-login { width: 100%; padding: 14px; background: linear-gradient(135deg, #4361ee, #3a0ca3); color: white; border: none; border-radius: 12px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(67,97,238,0.3); }
        .demo-info { margin-top: 25px; padding: 15px; background: #f8f9fa; border-radius: 12px; text-align: center; font-size: 13px; }
        .demo-info strong { color: #4361ee; }
        .login-footer { background: #f8f9fa; padding: 15px; text-align: center; font-size: 11px; color: #6c757d; border-top: 1px solid #e0e0e0; }
        @media (max-width: 768px) { .login-body { padding: 25px; } .login-header { padding: 25px; } .login-header h1 { font-size: 26px; } .login-header h1 i { font-size: 30px; } }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <h1>
                <i class="fas fa-boxes"></i> InventarisApp
            </h1>
            <p>Silakan login untuk mengakses sistem</p>
        </div>
        <div class="login-body">
            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['error']) ?>
                </div>
            <?php endif; ?>
            <form action="cek_login.php" method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" name="username" placeholder="Masukkan username" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required id="password">
                    <i class="fas fa-eye" style="position: absolute; right: 15px; top: 42px; cursor: pointer; color: #6c757d;" onclick="togglePassword()"></i>
                </div>
                <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt"></i> Login</button>
            </form>
            <div class="demo-info">
                <p><strong>Demo Account:</strong></p>
                <p>👑 Admin: <strong>admin</strong> / <strong>admin123</strong></p>
                <p>👤 User: <strong>user</strong> / <strong>user123</strong></p>
            </div>
        </div>
        <div class="login-footer">
            <i class="fas fa-building"></i> Aplikasi Inventaris Barang | v1.0
        </div>
    </div>
    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.querySelector('.fa-eye');
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>