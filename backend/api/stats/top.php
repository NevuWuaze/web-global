<?php
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    $db = new Database();
    
    $type = $_GET['type'] ?? 'kills';
    $limit = min(intval($_GET['limit'] ?? 10), 100); // Max 100

    $allowedTypes = ['kills', 'deaths', 'kd_ratio', 'playtime', 'blocks_broken', 'blocks_placed', 'messages_sent'];
    
    if (!in_array($type, $allowedTypes)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid ranking type']));
    }

    // Construir consulta según el tipo
    switch ($type) {
        case 'kd_ratio':
            $orderBy = "kd_ratio DESC, kills DESC";
            $whereClause = "deaths > 0"; // Solo jugadores con al menos 1 muerte para K/D válido
            break;
        case 'playtime':
            $orderBy = "playtime_minutes DESC";
            $whereClause = "playtime_minutes > 0";
            break;
        default:
            $orderBy = "$type DESC";
            $whereClause = "$type > 0";
    }

    // Obtener ranking
    $rankings = $db->fetchAll(
        "SELECT uuid, username, kills, deaths, kd_ratio, playtime_minutes, 
                blocks_broken, blocks_placed, messages_sent, last_seen
         FROM advanced_stats 
         WHERE $whereClause
         ORDER BY $orderBy
         LIMIT ?",
        [$limit]
    );

    // Formatear datos
    $formattedRankings = [];
    $position = 1;

    foreach ($rankings as $player) {
        $formattedRankings[] = [
            'position' => $position++,
            'uuid' => $player['uuid'],
            'username' => $player['username'],
            'kills' => intval($player['kills']),
            'deaths' => intval($player['deaths']),
            'kd_ratio' => floatval($player['kd_ratio']),
            'playtime_minutes' => intval($player['playtime_minutes']),
            'playtime_formatted' => formatPlaytime($player['playtime_minutes']),
            'blocks_broken' => intval($player['blocks_broken']),
            'blocks_placed' => intval($player['blocks_placed']),
            'messages_sent' => intval($player['messages_sent']),
            'last_seen' => $player['last_seen'],
            'value' => getStatValue($player, $type)
        ];
    }

    // Obtener estadísticas generales
    $generalStats = $db->fetch(
        "SELECT 
            COUNT(*) as total_players,
            SUM(kills) as total_kills,
            SUM(deaths) as total_deaths,
            SUM(playtime_minutes) as total_playtime,
            AVG(kd_ratio) as avg_kd,
            MAX(kills) as max_kills,
            MAX(playtime_minutes) as max_playtime
         FROM advanced_stats"
    );

    $response = [
        'success' => true,
        'data' => [
            'type' => $type,
            'rankings' => $formattedRankings,
            'stats' => [
                'total_players' => intval($generalStats['total_players']),
                'total_kills' => intval($generalStats['total_kills']),
                'total_deaths' => intval($generalStats['total_deaths']),
                'total_playtime' => intval($generalStats['total_playtime']),
                'total_playtime_formatted' => formatPlaytime($generalStats['total_playtime']),
                'average_kd' => round($generalStats['avg_kd'], 2),
                'max_kills' => intval($generalStats['max_kills']),
                'max_playtime' => intval($generalStats['max_playtime']),
                'max_playtime_formatted' => formatPlaytime($generalStats['max_playtime'])
            ]
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch rankings']);
}

function getStatValue($player, $type) {
    switch ($type) {
        case 'kills':
            return intval($player['kills']);
        case 'deaths':
            return intval($player['deaths']);
        case 'kd_ratio':
            return floatval($player['kd_ratio']);
        case 'playtime':
            return formatPlaytime($player['playtime_minutes']);
        case 'blocks_broken':
            return intval($player['blocks_broken']);
        case 'blocks_placed':
            return intval($player['blocks_placed']);
        case 'messages_sent':
            return intval($player['messages_sent']);
        default:
            return 0;
    }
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
