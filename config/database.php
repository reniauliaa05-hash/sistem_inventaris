-- Membuat Database
CREATE DATABASE IF NOT EXISTS inventaris_rpl1;
USE inventaris_rpl1;

-- Tabel User
CREATE TABLE user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100),
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    role ENUM('admin','user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Barang
CREATE TABLE barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    nama_barang VARCHAR(100),
    jumlah INT DEFAULT 0,
    kondisi_barang ENUM('Baik','Rusak','Perbaikan') DEFAULT 'Baik',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Peminjaman
CREATE TABLE peminjaman (
    id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT,
    id_barang INT,
    jumlah_pinjam INT,
    tanggal_pinjam DATE,
    tanggal_kembali DATE NULL,
    status ENUM('Dipinjam','Dikembalikan','Terlambat') DEFAULT 'Dipinjam',
    FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE
);

-- Stored Procedure Peminjaman
DELIMITER //

CREATE PROCEDURE pinjam_barang(
    IN p_id_user INT,
    IN p_id_barang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE stok_tersedia INT;
    
    SELECT jumlah INTO stok_tersedia FROM barang WHERE id_barang = p_id_barang;
    
    IF stok_tersedia >= p_jumlah THEN
        INSERT INTO peminjaman(id_user, id_barang, jumlah_pinjam, tanggal_pinjam, status)
        VALUES(p_id_user, p_id_barang, p_jumlah, CURDATE(), 'Dipinjam');
        
        UPDATE barang SET jumlah = jumlah - p_jumlah WHERE id_barang = p_id_barang;
        
        SELECT 'SUCCESS' as status, 'Peminjaman berhasil' as message;
    ELSE
        SELECT 'ERROR' as status, 'Stok tidak mencukupi' as message;
    END IF;
    
END //

-- Stored Procedure Pengembalian (Bonus)
CREATE PROCEDURE kembali_barang(
    IN p_id_pinjam INT
)
BEGIN
    DECLARE v_id_barang INT;
    DECLARE v_jumlah_pinjam INT;
    
    SELECT id_barang, jumlah_pinjam INTO v_id_barang, v_jumlah_pinjam
    FROM peminjaman WHERE id_pinjam = p_id_pinjam AND status = 'Dipinjam';
    
    IF v_id_barang IS NOT NULL THEN
        UPDATE peminjaman 
        SET tanggal_kembali = CURDATE(), status = 'Dikembalikan'
        WHERE id_pinjam = p_id_pinjam;
        
        UPDATE barang SET jumlah = jumlah + v_jumlah_pinjam 
        WHERE id_barang = v_id_barang;
        
        SELECT 'SUCCESS' as status, 'Pengembalian berhasil' as message;
    ELSE
        SELECT 'ERROR' as status, 'Data peminjaman tidak ditemukan' as message;
    END IF;
    
END //

-- Function Status Barang
CREATE FUNCTION status_barang(jumlah INT)
RETURNS VARCHAR(20)
DETERMINISTIC
BEGIN
    DECLARE hasil VARCHAR(20);
    
    IF jumlah <= 0 THEN
        SET hasil = 'Habis';
    ELSEIF jumlah <= 5 THEN
        SET hasil = 'Hampir Habis';
    ELSE
        SET hasil = 'Tersedia';
    END IF;
    
    RETURN hasil;
END //

DELIMITER ;

-- Insert Data Awal
INSERT INTO user (nama, username, password, role) VALUES
('Admin Utama', 'admin', MD5('admin123'), 'admin'),
('User Biasa', 'user', MD5('user123'), 'user');

INSERT INTO barang (nama_barang, jumlah, kondisi_barang) VALUES
('Proyektor Epson', 5, 'Baik'),
('Laptop Asus', 10, 'Baik'),
('Meja Belajar', 20, 'Baik'),
('Kursi Lipat', 30, 'Baik'),
('Whiteboard', 3, 'Baik'),
('AC Portable', 2, 'Perbaikan');