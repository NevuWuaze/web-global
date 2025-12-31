-- Unity Network Advanced Schema
-- Agregar a unity_network.sql existente

USE unity_network;

-- Tabla de códigos de vinculación
CREATE TABLE account_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    link_code VARCHAR(8) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_link_code (link_code),
    INDEX idx_expires_at (expires_at)
);

-- Tabla de rate limiting
CREATE TABLE rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    attempts INT DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    blocked_until TIMESTAMP NULL,
    UNIQUE KEY unique_ip_endpoint (ip_address, endpoint),
    INDEX idx_ip_endpoint (ip_address, endpoint),
    INDEX idx_blocked_until (blocked_until)
);

-- Tabla de estadísticas avanzadas
CREATE TABLE advanced_stats (
    uuid VARCHAR(36) PRIMARY KEY,
    username VARCHAR(16) NOT NULL,
    kills INT DEFAULT 0,
    deaths INT DEFAULT 0,
    kd_ratio DECIMAL(5,2) DEFAULT 0.00,
    playtime_minutes INT DEFAULT 0,
    blocks_broken INT DEFAULT 0,
    blocks_placed INT DEFAULT 0,
    messages_sent INT DEFAULT 0,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    first_join TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_kills (kills),
    INDEX idx_playtime (playtime_minutes),
    INDEX idx_kd_ratio (kd_ratio),
    INDEX idx_last_seen (last_seen)
);

-- Tabla de eventos en tiempo real
CREATE TABLE realtime_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type ENUM('join', 'quit', 'death', 'kill', 'chat') NOT NULL,
    player_uuid VARCHAR(36) NOT NULL,
    player_name VARCHAR(16) NOT NULL,
    data JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed BOOLEAN DEFAULT FALSE,
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at),
    INDEX idx_processed (processed)
);

-- Tabla de configuración API
CREATE TABLE api_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    permissions JSON NOT NULL,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used TIMESTAMP NULL,
    INDEX idx_api_key (api_key)
);

-- Insertar API key por defecto para el plugin
INSERT INTO api_config (api_key, name, permissions) VALUES 
('unity_plugin_key_change_in_production', 'Unity Bridge Plugin', '["player_events", "stats_update", "link_verify"]');

-- Procedimiento para limpiar datos antiguos
DELIMITER //
CREATE PROCEDURE CleanOldData()
BEGIN
    -- Limpiar códigos de vinculación expirados
    DELETE FROM account_links WHERE expires_at < NOW() AND used = FALSE;
    
    -- Limpiar rate limits antiguos
    DELETE FROM rate_limits WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 24 HOUR);
    
    -- Limpiar eventos procesados antiguos (más de 7 días)
    DELETE FROM realtime_events WHERE processed = TRUE AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
END //
DELIMITER ;

-- Evento para limpieza automática
CREATE EVENT IF NOT EXISTS clean_old_data
ON SCHEDULE EVERY 6 HOUR
DO
    CALL CleanOldData();

-- Trigger para actualizar K/D ratio automáticamente
DELIMITER //
CREATE TRIGGER update_kd_ratio 
BEFORE UPDATE ON advanced_stats
FOR EACH ROW
BEGIN
    IF NEW.deaths > 0 THEN
        SET NEW.kd_ratio = NEW.kills / NEW.deaths;
    ELSE
        SET NEW.kd_ratio = NEW.kills;
    END IF;
END //
DELIMITER ;