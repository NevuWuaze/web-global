<?php
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    $db = new Database();
    
    $uuid = $_GET['uuid'] ?? '';
    $username = $_GET['username'] ?? '';

    if (empty($uuid) && empty($username)) {
        http_response_code(400);
        die(json_encode(['error' => 'UUID or username required']));
    }

    // Construir consulta
    if (!empty($uuid)) {
        $whereClause = "uuid = ?";
        $param = $uuid;
    } else {
        $whereClause = "username = ?";
        $param = $username;
    }

    // Obtener estadísticas del jugador
    $stats = $db->fetch(
        "SELECT * FROM advanced_stats WHERE $whereClause",
        [$param]
    );

    if (!$stats) {
        http_response_code(404);
        die(json_encode(['error' => 'Player not found']));
    }

    // Calcular estadísticas adicionales
    $kd_ratio = $stats['deaths'] > 0 ? round($stats['kills'] / $stats['deaths'], 2) : $stats['kills'];
    
    // Obtener ranking del jugador
    $killsRank = $db->fetch(
        "SELECT COUNT(*) + 1 as rank FROM advanced_stats WHERE kills > ?",
        [$stats['kills']]
    );
    
    $playtimeRank = $db->fetch(
        "SELECT COUNT(*) + 1 as rank FROM advanced_stats WHERE playtime_minutes > ?",
        [$stats['playtime_minutes']]
    );

    // Formatear respuesta
    $response = [
        'success' => true,
        'data' => [
            'uuid' => $stats['uuid'],
            'username' => $stats['username'],
            'kills' => intval($stats['kills']),
            'deaths' => intval($stats['deaths']),
            'kd_ratio' => $kd_ratio,
            'blocks_broken' => intval($stats['blocks_broken']),
            'blocks_placed' => intval($stats['blocks_placed']),
            'messages_sent' => intval($stats['messages_sent']),
            'playtime_minutes' => intval($stats['playtime_minutes']),
            'playtime_formatted' => formatPlaytime($stats['playtime_minutes']),
            'first_join' => $stats['first_join'],
            'last_seen' => $stats['last_seen'],
            'rankings' => [
                'kills' => intval($killsRank['rank']),
                'playtime' => intval($playtimeRank['rank'])
            ]
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch player stats']);
}

function formatPlaytime($minutes) {
    if ($minutes < 60) {
        return $minutes . 'm';
    } elseif ($minutes < 1440) {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return $hours . 'h ' . $mins . 'm';
    } else {
        $days = floor($minutes / 1440);
        $hours = floor(($minutes % 1440) / 60);
        return $days . 'd ' . $hours . 'h';
    }
}
?>