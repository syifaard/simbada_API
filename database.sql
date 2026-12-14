CREATE DATABASE IF NOT EXISTS oseanografi;
USE oseanografi;

-- Tabel data sensor
CREATE TABLE IF NOT EXISTS data_sensor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_perangkat VARCHAR(20) NOT NULL,
    suhu_air FLOAT NOT NULL,
    tinggi_gelombang FLOAT NOT NULL,
    tegangan_baterai FLOAT NOT NULL,
    waktu_rekam TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel token API (dipakai token.php dan auth.php)
CREATE TABLE IF NOT EXISTS api_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(255) NOT NULL UNIQUE,
    waktu_dibuat DATETIME NOT NULL,
    waktu_kadaluarsa DATETIME NOT NULL
);

INSERT INTO data_sensor (id_perangkat, suhu_air, tinggi_gelombang, tegangan_baterai) VALUES
('SENSOR-001', 28.5, 1.2, 12.6),
('SENSOR-002', 29.1, 0.8, 12.4),
('SENSOR-001', 28.3, 1.5, 12.5);