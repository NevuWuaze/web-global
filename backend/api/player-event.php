<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $db = new Database();

    // Validar API key
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $input['api_key'] ?? '';
    if (!validateApiKey($apiKey, 'player_events')) {
        http_response_code(401);
        die(json_encode(['error' => 'Invalid API key']));
    }

    // Validar entrada
    $eventType = $input['event_type'] ?? '';
    $playerUuid = $input['player_uuid'] ?? '';
    $playerName = $input['player_name'] ?? '';
    $eventData = $input['event_data'] ?? [];

    if (empty($eventType) || empty($playerUuid) || empty($playerName)) {
        http_response_code(400);
        die(json_encode(['error' => 'Missing required fields']));
    }

    // Validar tipo de evento
    $allowedEvents = ['join', 'quit', 'death', 'kill', 'chat'];
    if (!in_array($eventType, $allowedEvents)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid event type']));
    }

    // Validar formato UUID
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $playerUuid)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid UUID format']));
    }

    // Procesar evento específico
    switch ($eventType) {
        case 'join':
            handlePlayerJoin($db, $playerUuid, $playerName, $eventData);
            break;
        case 'quit':
            handlePlayerQuit($db, $playerUuid, $playerName, $eventData);
            break;
        case 'death':
            handlePlayerDeath($db, $playerUuid, $playerName, $eventData);
            break;
        case 'kill':
            handlePlayerKill($db, $playerUuid, $playerName, $eventData);
            break;
        case 'chat':
            handlePlayerChat($db, $playerUuid, $playerName, $eventData);
            break;
    }

    // Insertar evento en tiempo real
    $sql = "INSERT INTO realtime_events (event_type, player_uuid, player_name, data) VALUES (?, ?, ?, ?)";
    $db->query($sql, [$eventType, $playerUuid, $playerName, json_encode($eventData)]);

    // Actualizar uso de API key
    updateApiKeyUsage($apiKey);

    echo json_encode([
        'success' => true,
        'message' => 'Event processed successfully'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to process event']);
}

function handlePlayerJoin($db, $uuid, $name, $data) {
    // Actualizar estado online
    $db->query(
        "INSERT INTO player_stats (uuid, username, online, last_seen, first_join) 
         VALUES (?, ?, TRUE, NOW(), NOW())
         ON DUPLICATE KEY UPDATE username = ?, online = TRUE, last_seen = NOW()",
        [$uuid, $name, $name]
    );

    // Actualizar advanced_stats
    $db->query(
        "INSERT INTO advanced_stats (uuid, username, last_seen) 
         VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE username = ?, last_seen = NOW()",
        [$uuid, $name, $name]
    );
}

function handlePlayerQuit($db, $uuid, $name, $data) {
    // Actualizar estado offline
    $db->query(
        "UPDATE player_stats SET online = FALSE, last_seen = NOW() WHERE uuid = ?",
        [$uuid]
    );

    // Actualizar tiempo de juego si se proporciona
    if (isset($data['session_time']) && is_numeric($data['session_time'])) {
        $sessionMinutes = intval($data['session_time']) / 60; // Convertir segundos a minutos
        $db->query(
            "UPDATE advanced_stats SET playtime_minutes = playtime_minutes + ?, last_seen = NOW() WHERE uuid = ?",
            [$sessionMinutes, $uuid]
        );
    }
}

function handlePlayerDeath($db, $uuid, $name, $data) {
    // Incrementar muertes
    $db->query(
        "UPDATE advanced_stats SET deaths = deaths + 1, last_seen = NOW() WHERE uuid = ?",
        [$uuid]
    );

    // Si hay un asesino, incrementar sus kills
    if (isset($data['killer_uuid']) && !empty($data['killer_uuid'])) {
        $db->query(
            "UPDATE advanced_stats SET kills = kills + 1, last_seen = NOW() WHERE uuid = ?",
            [$data['killer_uuid']]
        );
    }
}

function handlePlayerKill($db, $uuid, $name, $data) {
    // Incrementar kills
    $db->query(
        "UPDATE advanced_stats SET kills = kills + 1, last_seen = NOW() WHERE uuid = ?",
        [$uuid]
    );
}

function handlePlayerChat($db, $uuid, $name, $data) {
    // Incrementar mensajes enviados
    $db->query(
        "UPDATE advanced_stats SET messages_sent = messages_sent + 1, last_seen = NOW() WHERE uuid = ?",
        [$uuid]
    );
}

function validateApiKey($apiKey, $permission) {
    global $db;
    
    $api = $db->fetch(
        "SELECT permissions, active FROM api_config WHERE api_key = ?",
        [$apiKey]
    );
    
    if (!$api || !$api['active']) {
        return false;
    }
    
    $permissions = json_decode($api['permissions'], true);
    return in_array($permission, $permissions);
}

function updateApiKeyUsage($apiKey) {
    global $db;
    $db->query(
        "UPDATE api_config SET last_used = NOW() WHERE api_key = ?",
        [$apiKey]
    );
}
?>