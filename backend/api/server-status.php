<?php
require_once '../config/database.php';

class MinecraftServerQuery {
    private $host;
    private $port;
    private $timeout;

    public function __construct($host, $port = 25565, $timeout = 5) {
        $this->host = $host;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    public function getStatus() {
        try {
            // Intentar conexión básica
            $socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
            
            if (!$socket) {
                return [
                    'online' => false,
                    'players' => ['online' => 0, 'max' => 0],
                    'version' => 'Unknown',
                    'motd' => 'Server Offline',
                    'error' => "Connection failed: $errstr ($errno)"
                ];
            }

            // Query básico del servidor
            $query = $this->performQuery($socket);
            fclose($socket);

            return $query;
        } catch (Exception $e) {
            return [
                'online' => false,
                'players' => ['online' => 0, 'max' => 0],
                'version' => 'Unknown',
                'motd' => 'Server Offline',
                'error' => $e->getMessage()
            ];
        }
    }

    private function performQuery($socket) {
        // Enviar handshake packet
        $handshake = pack('C', 0xFE) . pack('C', 0x01);
        fwrite($socket, $handshake);

        // Leer respuesta
        $response = fread($socket, 2048);
        
        if (strlen($response) < 5) {
            throw new Exception('Invalid server response');
        }

        // Parsear respuesta básica
        $data = substr($response, 3);
        $data = mb_convert_encoding($data, 'UTF-8', 'UTF-16BE');
        $parts = explode('§', $data);

        $motd = $parts[0] ?? 'Unity Network';
        $playersOnline = intval($parts[1] ?? 0);
        $maxPlayers = intval($parts[2] ?? 100);

        return [
            'online' => true,
            'players' => [
                'online' => $playersOnline,
                'max' => $maxPlayers
            ],
            'version' => '1.20.x',
            'motd' => $motd,
            'ping' => $this->measurePing()
        ];
    }

    private function measurePing() {
        $start = microtime(true);
        $socket = @fsockopen($this->host, $this->port, $errno, $errstr, 1);
        $end = microtime(true);
        
        if ($socket) {
            fclose($socket);
            return round(($end - $start) * 1000);
        }
        
        return -1;
    }
}

// Endpoint principal
try {
    $db = new Database();
    
    // Obtener configuración del servidor
    $config = $db->fetch("SELECT * FROM server_config ORDER BY id DESC LIMIT 1");
    $serverIp = $config['server_ip'] ?? MINECRAFT_SERVER_IP;
    $serverPort = $config['server_port'] ?? MINECRAFT_SERVER_PORT;

    // Consultar estado del servidor
    $query = new MinecraftServerQuery($serverIp, $serverPort);
    $status = $query->getStatus();

    // Si el servidor está online, obtener jugadores de la base de datos
    if ($status['online']) {
        $onlinePlayers = $db->fetchAll("SELECT username FROM player_stats WHERE online = TRUE ORDER BY username");
        $status['players']['list'] = array_column($onlinePlayers, 'username');
        
        // Actualizar contador si es diferente
        $dbCount = count($onlinePlayers);
        if ($dbCount !== $status['players']['online']) {
            $status['players']['online'] = $dbCount;
        }
    } else {
        $status['players']['list'] = [];
    }

    // Agregar información adicional
    $status['server'] = [
        'ip' => $serverIp,
        'port' => $serverPort,
        'name' => 'Unity Network'
    ];

    echo json_encode($status);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'online' => false,
        'players' => ['online' => 0, 'max' => 0],
        'error' => 'Server query failed',
        'server' => [
            'ip' => MINECRAFT_SERVER_IP,
            'port' => MINECRAFT_SERVER_PORT,
            'name' => 'Unity Network'
        ]
    ]);
}
?>