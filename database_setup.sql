-- ASMS Database Schema
-- Create database if not exists
CREATE DATABASE IF NOT EXISTS asms;
USE asms;

DROP TABLE IF EXISTS laporan, acara, pentadbir, guru, users;

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    kata_laluan VARCHAR(255) NOT NULL,
    jawatan ENUM('admin', 'pentadbir', 'guru') NOT NULL,
    ic VARCHAR(14) UNIQUE,
    status ENUM('Aktif', 'Tidak Aktif', 'Cuti') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Teachers table
CREATE TABLE guru (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    nama VARCHAR(100) NOT NULL,
    ic VARCHAR(14) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    jawatan VARCHAR(50),
    status ENUM('Aktif', 'Tidak Aktif', 'Cuti') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- School administrators table
CREATE TABLE pentadbir (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    nama VARCHAR(100) NOT NULL,
    ic VARCHAR(14) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    jawatan VARCHAR(50),
    status ENUM('Aktif', 'Tidak Aktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Reports table
CREATE TABLE laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis_laporan ENUM('RPH', 'Kehadiran') NOT NULL,
    pengguna_id INT NOT NULL,
    tarikh_lapor DATE NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengguna_id) REFERENCES users(id)
);

-- Events/Calendar table
CREATE TABLE acara (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tajuk VARCHAR(200) NOT NULL,
    keterangan TEXT,
    tarikh_mula DATE NOT NULL,
    tarikh_akhir DATE NOT NULL,
    lokasi VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- RPH table for lesson plans
CREATE TABLE rph (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guru_id INT NOT NULL,
    tajuk VARCHAR(200) NOT NULL,
    kelas VARCHAR(50),
    subjek VARCHAR(100),
    tarikh DATE NOT NULL,
    masa VARCHAR(50),
    objektif TEXT,
    aktiviti TEXT,
    refleksi TEXT,
    status ENUM('Draf', 'Selesai', 'Dihantar', 'Disahkan', 'Ditolak') DEFAULT 'Draf',
    pentadbir_id INT,
    komen_pentadbir TEXT,
    tarikh_disahkan TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES users(id),
    FOREIGN KEY (pentadbir_id) REFERENCES users(id)
);

-- Attendance table for daily attendance
CREATE TABLE kehadiran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guru_id INT NOT NULL,
    tarikh DATE NOT NULL,
    masa_masuk TIME,
    masa_keluar TIME,
    status ENUM('Hadir', 'Cuti', 'Sakit', 'Tidak Hadir') DEFAULT 'Hadir',
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES users(id)
);

-- User profiles for avatars
CREATE TABLE user_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    gambar_path VARCHAR(255),
    no_telefon VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample users with hashed passwords
INSERT INTO users (nama, email, kata_laluan, jawatan, ic) VALUES
('Shahrul Iqbal', 'admin@asms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '900101-10-1234'),
('Ahmad Jais', 'ahmadjais@asms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', '850101-10-5543'),
('Siti Aminah', 'sitiaminah@asms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', '900215-08-5222'),
('Mohd Ridzuan', 'ridzuan@asms.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pentadbir', '880520-14-6671');

-- Insert sample data
INSERT INTO guru (nama, ic, email, status) VALUES
('Ahmad Jais bin Zulkifli', '850101-10-5543', 'ahmadjais@asms.com', 'Aktif'),
('Siti Aminah binti Kassim', '900215-08-5222', 'sitiaminah@asms.com', 'Aktif'),
('Mohd Ridzuan bin Ali', '880520-14-6671', 'ridzuan@asms.com', 'Cuti'),
('Nurul Ain binti Mansor', '921130-01-5004', 'nurulain@asms.com', 'Aktif');

INSERT INTO pentadbir (nama, ic, email, jawatan) VALUES
('Mohd Ridzuan bin Ali', '880520-14-6671', 'ridzuan@asms.com', 'Pengetua');

INSERT INTO acara (tajuk, keterangan, tarikh_mula, tarikh_akhir, lokasi) VALUES
('Mesyuarat Mingguan', 'Mesyuarat pengurusan mingguan', '2025-05-09', '2025-05-09', 'Bilik Mesyuarat'),
('Peperiksaan Pertengahan Tahun', 'Peperiksaan pertengahan tahun 2025', '2025-05-23', '2025-05-31', 'SK Sg Buluh'),
('Hari Guru', 'Sambutan Hari Guru peringkat sekolah', '2025-05-16', '2025-05-16', 'Dewan Besar');

INSERT INTO laporan (jenis_laporan, pengguna_id, tarikh_lapor, keterangan) VALUES
('RPH', 2, '2025-01-10', 'RPH Minggu 1'),
('Kehadiran', 2, '2025-01-10', 'Kehadiran Januari'),
('RPH', 3, '2025-01-10', 'RPH Matematik'),
('Kehadiran', 3, '2025-01-10', 'Kehadiran Januari');
