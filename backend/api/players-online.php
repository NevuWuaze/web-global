<?php
require_once '../config/database.php';

try {
    $db = new Database();
    
    // Obtener jugadores online
    $onlinePlayers = $db->fetchAll(
        "SELECT username, uuid, playtime, first_join, last_seen 
         FROM player_stats 
         WHERE online = TRUE 
         ORDER BY username ASC"
    );

    // Obtener estadísticas generales
    $stats = $db->fetch(
        "SELECT 
            COUNT(*) as total_players,
            SUM(CASE WHEN online = TRUE THEN 1 ELSE 0 END) as online_count,
            AVG(playtime) as avg_playtime,
            MAX(playtime) as max_playtime
         FROM player_stats"
    );

    // Obtener top jugadores por tiempo de juego
    $topPlayers = $db->fetchAll(
        "SELECT username, playtime, last_seen
         FROM player_stats 
         ORDER BY playtime DESC 
         LIMIT 10"
    );

    // Formatear datos de jugadores online
    $formattedPlayers = array_map(function($player) {
        return [
            'username' => $player['username'],
            'uuid' => $player['uuid'],
            'playtime' => [
                'minutes' => intval($player['playtime']),
                'hours' => round($player['playtime'] / 60, 1),
                'formatted' => formatPlaytime($player['playtime'])
            ],
            'first_join' => $player['first_join'],
            'last_seen' => $player['last_seen']
        ];
    }, $onlinePlayers);

    // Formatear top jugadores
    $formattedTopPlayers = array_map(function($player) {
        return [
            'username' => $player['username'],
            'playtime' => [
                'minutes' => intval($player['playtime']),
                'formatted' => formatPlaytime($player['playtime'])
            ],
            'last_seen' => $player['last_seen']
        ];
    }, $topPlayers);

    $response = [
        'success' => true,
        'data' => [
            'online_players' => $formattedPlayers,
            'stats' => [
                'total_registered' => intval($stats['total_players']),
                'currently_online' => intval($stats['online_count']),
                'average_playtime' => round($stats['avg_playtime'], 1),
                'max_playtime' => intval($stats['max_playtime'])
            ],
            'top_players' => $formattedTopPlayers
        ],
        'timestamp' => date('c')
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch player data',
        'timestamp' => date('c')
    ]);
}

function formatPlaytime($minutes) {
    if ($minutes < 60) {
        return $minutes . 'm';
    } elseif ($minutes < 1440) { // menos de 24 horas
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