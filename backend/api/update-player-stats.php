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
    if (!validateApiKey($apiKey, 'stats_update')) {
        http_response_code(401);
        die(json_encode(['error' => 'Invalid API key']));
    }

    // Validar entrada
    $playerUuid = $input['player_uuid'] ?? '';
    $playerName = $input['player_name'] ?? '';
    $stats = $input['stats'] ?? [];

    if (empty($playerUuid) || empty($playerName) || empty($stats)) {
        http_response_code(400);
        die(json_encode(['error' => 'Missing required fields']));
    }

    // Validar formato UUID
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $playerUuid)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid UUID format']));
    }

    // Preparar datos para actualización
    $updateFields = [];
    $params = [];

    $allowedStats = ['kills', 'deaths', 'blocks_broken', 'blocks_placed', 'messages_sent', 'playtime_minutes'];
    
    foreach ($allowedStats as $stat) {
        if (isset($stats[$stat]) && is_numeric($stats[$stat])) {
            $updateFields[] = "$stat = ?";
            $params[] = intval($stats[$stat]);
        }
    }

    if (empty($updateFields)) {
        http_response_code(400);
        die(json_encode(['error' => 'No valid stats provided']));
    }

    // Agregar campos adicionales
    $updateFields[] = "username = ?";
    $updateFields[] = "last_seen = NOW()";
    $params[] = $playerName;
    $params[] = $playerUuid;

    // Actualizar estadísticas
    $sql = "INSERT INTO advanced_stats (uuid, username, " . implode(', ', array_keys($stats)) . ", last_seen) 
            VALUES (?, ?, " . str_repeat('?, ', count($stats) - 1) . "?, NOW())
            ON DUPLICATE KEY UPDATE " . implode(', ', $updateFields);

    $insertParams = array_merge([$playerUuid, $playerName], array_values($stats), $params);
    
    $result = $db->query($sql, $insertParams);

    if ($result) {
        // Actualizar también player_stats si existe
        $db->query(
            "UPDATE player_stats SET username = ?, last_seen = NOW() WHERE uuid = ?",
            [$playerName, $playerUuid]
        );

        // Actualizar uso de API key
        updateApiKeyUsage($apiKey);

        echo json_encode([
            'success' => true,
            'message' => 'Stats updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update stats');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to update stats']);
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