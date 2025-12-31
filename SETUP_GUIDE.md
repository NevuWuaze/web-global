# Unity Network - Configuración de Ejemplo

## 🔧 Configuración Rápida

### 1. Base de Datos MySQL
```sql
-- Crear usuario y base de datos
CREATE DATABASE unity_network CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'unity_user'@'localhost' IDENTIFIED BY 'tu_contraseña_segura';
GRANT ALL PRIVILEGES ON unity_network.* TO 'unity_user'@'localhost';
FLUSH PRIVILEGES;

-- Importar esquemas
SOURCE backend/sql/unity_network.sql;
SOURCE backend/sql/advanced_schema.sql;
```

### 2. Configurar Backend PHP
```php
// backend/config/database.php
private $host = 'localhost';
private $db_name = 'unity_network';
private $username = 'unity_user';
private $password = 'tu_contraseña_segura';

// Cambiar también:
define('JWT_SECRET', 'tu_jwt_secret_muy_seguro_aqui');
```

### 3. Configurar Plugin
```yaml
# plugins/UnityBridge/config.yml
api:
  url: "http://tu-dominio.com/backend/api"
  key: "genera_una_api_key_segura_aqui"

websocket:
  enabled: true
  url: "ws://tu-dominio.com:3000"
```

### 4. Configurar WebSocket
```javascript
// websocket-server/server.js - línea 12
database: {
    host: 'localhost',
    user: 'unity_user',
    password: 'tu_contraseña_segura',
    database: 'unity_network'
}
```

### 5. Configurar Frontend
```javascript
// js/auth.js - línea 7
this.apiBase = '/backend/api'; // Cambiar si usas subdominio

// js/websocket-client.js - línea 2
constructor(url = 'ws://tu-dominio.com:3000') {
```

## 🚀 Comandos de Inicio

### Desarrollo Local:
```bash
# 1. Iniciar servidor web PHP
php -S localhost:8000

# 2. Iniciar WebSocket server
cd websocket-server
npm install
npm start

# 3. Compilar plugin
cd UnityBridge
mvn clean package
# Copiar target/UnityBridge-1.0.0.jar a plugins/
```

### Producción:
```bash
# 1. Configurar Apache/Nginx
# 2. Configurar SSL/HTTPS
# 3. Configurar proceso manager para WebSocket (PM2)
npm install -g pm2
pm2 start websocket-server/server.js --name unity-websocket
pm2 startup
pm2 save
```

## 🔐 Seguridad en Producción

### Generar API Keys Seguras:
```sql
-- Generar nueva API key para el plugin
INSERT INTO api_config (api_key, name, permissions) VALUES 
('$(openssl rand -hex 32)', 'Unity Bridge Plugin', '["player_events", "stats_update", "link_verify"]');
```

### Cambiar Contraseñas por Defecto:
```sql
-- Cambiar contraseña del admin
UPDATE users SET password = '$2y$10$TU_HASH_AQUI' WHERE username = 'admin';
```

## 📊 URLs de Prueba

### API Endpoints:
- `GET /backend/api/server-status.php` - Estado del servidor
- `GET /backend/api/players-online.php` - Jugadores online
- `POST /backend/api/login.php` - Login
- `POST /backend/api/register.php` - Registro

### WebSocket:
- `ws://localhost:3000` - Servidor WebSocket

### Panel de Staff:
- `/backend/api/staff/dashboard.php` - Dashboard
- `/backend/api/staff/players.php` - Gestión jugadores
- `/backend/api/staff/logs.php` - Logs del staff

## 🧪 Datos de Prueba

### Usuario Admin:
- **Username:** admin
- **Email:** admin@unitynetwork.net  
- **Password:** password (¡CAMBIAR!)

### Comandos de Minecraft:
```
/link ABC123    # Vincular cuenta
/stats          # Ver estadísticas
/playtime       # Ver tiempo de juego
```

## 🔍 Troubleshooting

### Plugin no conecta:
1. Verificar URL de API en config.yml
2. Verificar API key en base de datos
3. Revisar logs: `logs/latest.log`

### WebSocket no funciona:
1. Verificar puerto 3000 abierto
2. Verificar conexión MySQL
3. Revisar logs: `npm run dev`

### Frontend no carga datos:
1. Verificar rutas de API
2. Verificar CORS headers
3. Revisar consola del navegador

---

**Unity Network Sistema Avanzado** - ¡Listo para usar! 🎮