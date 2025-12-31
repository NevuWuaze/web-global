# Unity Network - Sistema Avanzado Completo

## 🚀 Resumen del Sistema

Sistema completo de integración web-servidor para Unity Network que incluye:
- ✅ Vinculación de cuentas Unity ↔ Minecraft
- ✅ Plugin Paper/Spigot con API bridge
- ✅ WebSocket para eventos en tiempo real
- ✅ Sistema anti-abuso y rate limiting
- ✅ Estadísticas avanzadas sincronizadas
- ✅ Panel de staff completo
- ✅ Seguridad y escalabilidad

---

## 📁 Estructura del Proyecto

```
unity-network/
├── frontend/                    # Web frontend existente
├── backend/                     # API PHP + MySQL
│   ├── api/
│   │   ├── generate-link-code.php
│   │   ├── verify-link-code.php
│   │   ├── update-player-stats.php
│   │   ├── player-event.php
│   │   └── stats/
│   │       ├── player.php
│   │       └── top.php
│   ├── config/database.php
│   ├── auth/middleware.php
│   └── sql/
│       ├── unity_network.sql
│       └── advanced_schema.sql
├── UnityBridge/                 # Plugin Paper/Spigot
│   ├── src/main/java/net/unitynetwork/bridge/
│   │   ├── UnityBridge.java
│   │   ├── api/ApiManager.java
│   │   ├── commands/
│   │   ├── listeners/
│   │   ├── managers/
│   │   └── websocket/
│   └── src/main/resources/
│       ├── plugin.yml
│       └── config.yml
├── websocket-server/            # Node.js WebSocket
│   ├── server.js
│   └── package.json
└── js/
    └── websocket-client.js      # Frontend WebSocket client
```

---

## 🔧 Instalación y Configuración

### 1. Base de Datos

```sql
-- Ejecutar ambos archivos SQL
mysql -u root -p < backend/sql/unity_network.sql
mysql -u root -p < backend/sql/advanced_schema.sql
```

### 2. Configurar Backend PHP

Editar `backend/config/database.php`:
```php
private $host = 'localhost';
private $db_name = 'unity_network';
private $username = 'tu_usuario';
private $password = 'tu_contraseña';
```

### 3. Compilar Plugin

```bash
cd UnityBridge
# Con Maven
mvn clean package

# Con Gradle
gradle build
```

### 4. Configurar Plugin

Editar `plugins/UnityBridge/config.yml`:
```yaml
api:
  url: "http://tu-dominio.com/backend/api"
  key: "tu_api_key_segura"

websocket:
  url: "ws://tu-dominio.com:3000"
```

### 5. Instalar WebSocket Server

```bash
cd websocket-server
npm install
npm start
```

### 6. Integrar Frontend

Agregar al HTML:
```html
<script src="js/websocket-client.js"></script>
```

---

## 🔑 Sistema de Vinculación de Cuentas

### Flujo Completo:

1. **Usuario en la web:**
   ```javascript
   // Generar código
   fetch('/backend/api/generate-link-code.php', {
       method: 'POST',
       headers: { 'Authorization': 'Bearer ' + sessionId }
   })
   ```

2. **En Minecraft:**
   ```
   /link ABC123
   ```

3. **Plugin verifica:**
   ```java
   apiManager.verifyLinkCode(code, uuid, name)
   ```

4. **Cuenta vinculada** ✅

### Endpoints:

- **POST** `/backend/api/generate-link-code.php`
- **POST** `/backend/api/verify-link-code.php`

---

## 🎮 Plugin UnityBridge

### Comandos:
- `/link <código>` - Vincular cuenta
- `/stats [jugador]` - Ver estadísticas
- `/playtime [jugador]` - Ver tiempo de juego

### Eventos Detectados:
- PlayerJoinEvent → API + WebSocket
- PlayerQuitEvent → API + WebSocket
- PlayerDeathEvent → Estadísticas + WebSocket
- BlockBreakEvent → Estadísticas
- BlockPlaceEvent → Estadísticas
- AsyncPlayerChatEvent → Estadísticas + WebSocket

### Configuración:
```yaml
api:
  url: "http://localhost:8000/backend/api"
  key: "unity_plugin_key_change_in_production"
  timeout: 10

stats:
  track_kills: true
  track_deaths: true
  track_blocks_broken: true
  update_interval: 300

cooldowns:
  link: 30
  stats: 5
```

---

## ⚡ WebSocket en Tiempo Real

### Servidor Node.js:
```bash
cd websocket-server
npm start
# Servidor en puerto 3000
```

### Eventos en Tiempo Real:
- `player_join` - Jugador se conecta
- `player_quit` - Jugador se desconecta
- `player_death` - Muerte de jugador
- `account_link` - Cuenta vinculada

### Frontend JavaScript:
```javascript
const unityWS = new UnityWebSocketClient('ws://localhost:3000');

unityWS.on('player_join', (data) => {
    console.log(`${data.player.name} joined!`);
    updatePlayerCount(data.online_count);
});
```

---

## 🛡️ Seguridad y Rate Limiting

### Rate Limits Implementados:
- **Login:** 5 intentos / 15 minutos
- **Register:** 3 intentos / 30 minutos
- **Link Code:** 3 intentos / 5 minutos

### API Keys:
```sql
-- Generar nueva API key
INSERT INTO api_config (api_key, name, permissions) 
VALUES ('nueva_key_segura', 'Plugin Name', '["player_events", "stats_update"]');
```

### Validación:
- Prepared Statements (PDO)
- Input sanitization
- UUID format validation
- Permission-based access

---

## 📊 Estadísticas Avanzadas

### Métricas Rastreadas:
- Kills / Deaths / K/D Ratio
- Tiempo de juego (minutos)
- Bloques rotos / colocados
- Mensajes enviados
- Primera conexión / Última vista

### Endpoints:
- **GET** `/backend/api/stats/player.php?uuid=xxx`
- **GET** `/backend/api/stats/top.php?type=kills&limit=10`

### Tipos de Rankings:
- `kills` - Top asesinos
- `deaths` - Top muertes
- `kd_ratio` - Top K/D
- `playtime` - Top tiempo de juego
- `blocks_broken` - Top mineros
- `blocks_placed` - Top constructores

---

## 🧩 Panel de Staff

### Endpoints Staff:
- **GET** `/backend/api/staff/dashboard.php`
- **GET** `/backend/api/staff/players.php`
- **GET** `/backend/api/staff/logs.php`

### Funcionalidades:
- Dashboard con estadísticas
- Lista de jugadores con filtros
- Logs de acciones del staff
- Control de permisos por rol

### Roles:
- **user** - Usuario normal
- **staff** - Moderador (acceso panel)
- **admin** - Administrador (acceso completo)

---

## 🚀 Despliegue en Producción

### Checklist de Seguridad:
- [ ] Cambiar contraseña admin por defecto
- [ ] Generar API keys seguras
- [ ] Configurar HTTPS
- [ ] Configurar CORS específicos
- [ ] Habilitar logs de errores
- [ ] Configurar firewall MySQL

### Optimizaciones:
- [ ] Índices de base de datos
- [ ] Caché de consultas MySQL
- [ ] Compresión gzip
- [ ] Rate limiting por IP
- [ ] Monitoreo de recursos

### Variables de Entorno:
```bash
# .env para producción
DB_HOST=localhost
DB_NAME=unity_network
DB_USER=unity_user
DB_PASS=contraseña_segura
API_SECRET=jwt_secret_muy_seguro
WS_PORT=3000
```

---

## 🔧 Comandos de Mantenimiento

### Limpiar Datos Antiguos:
```sql
CALL CleanOldData(); -- Ejecuta automáticamente cada 6 horas
```

### Verificar Estado del Sistema:
```bash
# Verificar WebSocket
curl -I http://localhost:3000

# Verificar API
curl -X GET http://localhost/backend/api/server-status.php

# Logs del plugin
tail -f logs/latest.log | grep "Unity"
```

### Backup Base de Datos:
```bash
mysqldump -u root -p unity_network > backup_$(date +%Y%m%d).sql
```

---

## 📈 Monitoreo y Métricas

### Métricas Clave:
- Jugadores online en tiempo real
- Eventos procesados por minuto
- Latencia de API requests
- Conexiones WebSocket activas
- Rate limits activados

### Logs Importantes:
- `/var/log/php/unity_network_errors.log`
- `plugins/UnityBridge/logs/`
- `websocket-server/logs/`

---

## 🔮 Funcionalidades Futuras

### Preparado para:
- Sistema de bans/mutes automático
- Integración con Discord bot
- Panel web de administración
- Sistema de tickets de soporte
- Estadísticas más avanzadas
- Integración con plugins de economía
- Sistema de rangos automático

### Estructura Escalable:
- Microservicios ready
- Load balancer compatible
- Multi-servidor support
- API versioning preparado

---

## 📞 Soporte y Troubleshooting

### Problemas Comunes:

**Plugin no conecta a API:**
```yaml
# Verificar config.yml
api:
  url: "http://IP_CORRECTA/backend/api"
  key: "API_KEY_CORRECTA"
```

**WebSocket no conecta:**
```bash
# Verificar puerto abierto
netstat -tulpn | grep 3000

# Verificar logs
npm run dev
```

**Rate limit activado:**
```sql
-- Limpiar rate limits
DELETE FROM rate_limits WHERE ip_address = 'IP_DEL_USUARIO';
```

### Contacto:
- GitHub Issues para bugs
- Discord para soporte
- Email para consultas comerciales

---

**Unity Network - Sistema Avanzado Completo** 🎮
*Listo para producción y escalabilidad*