-- Unity Network Database Schema
-- Crear base de datos
CREATE DATABASE IF NOT EXISTS unity_network CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unity_network;

-- Tabla de usuarios
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(16) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    minecraft_uuid VARCHAR(36) NULL UNIQUE,
    role ENUM('user', 'staff', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Tabla de estadísticas de jugadores
CREATE TABLE player_stats (
    uuid VARCHAR(36) PRIMARY KEY,
    username VARCHAR(16) NOT NULL,
    online BOOLEAN DEFAULT FALSE,
    playtime INT DEFAULT 0, -- en minutos
    last_seen TIMESTAMP NULL,
    first_join TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_online (online),
    INDEX idx_last_seen (last_seen)
);

-- Tabla de logs del staff
CREATE TABLE staff_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    target_user VARCHAR(16) NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_staff_id (staff_id),
    INDEX idx_created_at (created_at)
);

-- Tabla de sesiones
CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
);

-- Tabla de configuración del servidor
CREATE TABLE server_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    server_ip VARCHAR(255) NOT NULL DEFAULT 'play.unitynetwork.net',
    server_port INT NOT NULL DEFAULT 25565,
    max_players INT NOT NULL DEFAULT 100,
    motd TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insertar configuración inicial del servidor
INSERT INTO server_config (server_ip, server_port, max_players, motd) 
VALUES ('play.unitynetwork.net', 25565, 100, 'Unity Network - Unidos en un solo mundo');

-- Crear usuario administrador por defecto
INSERT INTO users (username, email, password, role) 
VALUES ('admin', 'admin@unitynetwork.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- Contraseña por defecto: password (cambiar en producción)

-- Crear algunos jugadores de ejemplo
INSERT INTO player_stats (uuid, username, online, playtime, last_seen) VALUES
('550e8400-e29b-41d4-a716-446655440000', 'ShadowKnight', TRUE, 15420, NOW()),
('550e8400-e29b-41d4-a716-446655440001', 'CrystalMage', FALSE, 14890, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('550e8400-e29b-41d4-a716-446655440002', 'FireBuilder', TRUE, 13750, NOW()),
('550e8400-e29b-41d4-a716-446655440003', 'IceWarrior', FALSE, 12340, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('550e8400-e29b-41d4-a716-446655440004', 'StormCrafter', TRUE, 11920, NOW());

-- Procedimiento para limpiar sesiones expiradas
DELIMITER //
CREATE PROCEDURE CleanExpiredSessions()
BEGIN
    DELETE FROM sessions WHERE expires_at < NOW();
END //
DELIMITER ;

-- Evento para limpiar sesiones automáticamente (ejecutar cada hora)
CREATE EVENT IF NOT EXISTS clean_sessions
ON SCHEDULE EVERY 1 HOUR
DO
    CALL CleanExpiredSessions();

-- Habilitar el programador de eventos
SET GLOBAL event_scheduler = ON;