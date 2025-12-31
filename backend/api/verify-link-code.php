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
    if (!validateApiKey($apiKey, 'link_verify')) {
        http_response_code(401);
        die(json_encode(['error' => 'Invalid API key']));
    }

    // Validar entrada
    $linkCode = $input['link_code'] ?? '';
    $playerUuid = $input['player_uuid'] ?? '';
    $playerName = $input['player_name'] ?? '';

    if (empty($linkCode) || empty($playerUuid) || empty($playerName)) {
        http_response_code(400);
        die(json_encode(['error' => 'Missing required fields']));
    }

    // Validar formato UUID
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $playerUuid)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid UUID format']));
    }

    // Buscar código de vinculación
    $linkData = $db->fetch(
        "SELECT al.*, u.username, u.minecraft_uuid 
         FROM account_links al
         JOIN users u ON al.user_id = u.id
         WHERE al.link_code = ? AND al.used = FALSE AND al.expires_at > NOW()",
        [$linkCode]
    );

    if (!$linkData) {
        http_response_code(404);
        die(json_encode(['error' => 'Invalid or expired link code']));
    }

    // Verificar si el UUID ya está vinculado a otra cuenta
    $existingUuid = $db->fetch(
        "SELECT id, username FROM users WHERE minecraft_uuid = ? AND id != ?",
        [$playerUuid, $linkData['user_id']]
    );

    if ($existingUuid) {
        http_response_code(409);
        die(json_encode(['error' => 'Minecraft account already linked to another user']));
    }

    // Iniciar transacción
    $db->getConnection()->beginTransaction();

    try {
        // Marcar código como usado
        $db->query(
            "UPDATE account_links SET used = TRUE, used_at = NOW() WHERE id = ?",
            [$linkData['id']]
        );

        // Actualizar usuario con UUID
        $db->query(
            "UPDATE users SET minecraft_uuid = ? WHERE id = ?",
            [$playerUuid, $linkData['user_id']]
        );

        // Crear/actualizar estadísticas del jugador
        $db->query(
            "INSERT INTO advanced_stats (uuid, username, first_join, last_seen) 
             VALUES (?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE username = ?, last_seen = NOW()",
            [$playerUuid, $playerName, $playerName]
        );

        // Actualizar player_stats si existe
        $db->query(
            "INSERT INTO player_stats (uuid, username, online, last_seen, first_join) 
             VALUES (?, ?, TRUE, NOW(), NOW())
             ON DUPLICATE KEY UPDATE username = ?, online = TRUE, last_seen = NOW()",
            [$playerUuid, $playerName, $playerName]
        );

        // Registrar evento
        $db->query(
            "INSERT INTO realtime_events (event_type, player_uuid, player_name, data) 
             VALUES ('link', ?, ?, ?)",
            [$playerUuid, $playerName, json_encode(['web_username' => $linkData['username']])]
        );

        $db->getConnection()->commit();

        // Actualizar última vez que se usó la API key
        updateApiKeyUsage($apiKey);

        echo json_encode([
            'success' => true,
            'message' => 'Account linked successfully',
            'data' => [
                'web_username' => $linkData['username'],
                'minecraft_uuid' => $playerUuid,
                'minecraft_username' => $playerName
            ]
        ]);

    } catch (Exception $e) {
        $db->getConnection()->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Link verification failed']);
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