<?php
require_once '../../config/database.php';
require_once '../../auth/middleware.php';

$auth = new AuthMiddleware();
$user = $auth->requireRole('staff');
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    // Estadísticas generales
    $stats = $db->fetch(
        "SELECT 
            (SELECT COUNT(*) FROM users) as total_users,
            (SELECT COUNT(*) FROM users WHERE role IN ('staff', 'admin')) as staff_count,
            (SELECT COUNT(*) FROM player_stats WHERE online = TRUE) as online_players,
            (SELECT COUNT(*) FROM player_stats) as total_players,
            (SELECT COUNT(*) FROM sessions WHERE expires_at > NOW()) as active_sessions"
    );

    // Usuarios registrados por día (últimos 7 días)
    $registrationStats = $db->fetchAll(
        "SELECT DATE(created_at) as date, COUNT(*) as count
         FROM users 
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date DESC"
    );

    // Jugadores online actualmente
    $onlinePlayers = $db->fetchAll(
        "SELECT username, last_seen, playtime
         FROM player_stats 
         WHERE online = TRUE 
         ORDER BY last_seen DESC
         LIMIT 20"
    );

    // Últimos usuarios registrados
    $recentUsers = $db->fetchAll(
        "SELECT username, email, role, created_at
         FROM users 
         ORDER BY created_at DESC 
         LIMIT 10"
    );

    // Actividad del staff (últimas 24 horas)
    $staffActivity = $db->fetchAll(
        "SELECT sl.action, sl.target_user, sl.details, sl.created_at, u.username as staff_name
         FROM staff_logs sl
         JOIN users u ON sl.staff_id = u.id
         WHERE sl.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         ORDER BY sl.created_at DESC
         LIMIT 20"
    );

    // Top jugadores por tiempo de juego
    $topPlayers = $db->fetchAll(
        "SELECT username, playtime, last_seen
         FROM player_stats 
         ORDER BY playtime DESC 
         LIMIT 10"
    );

    // Log de acceso del staff actual
    $auth->logStaffAction($user['id'], 'dashboard_access', null, 'Accessed staff dashboard');

    $response = [
        'success' => true,
        'data' => [
            'stats' => [
                'total_users' => intval($stats['total_users']),
                'staff_count' => intval($stats['staff_count']),
                'online_players' => intval($stats['online_players']),
                'total_players' => intval($stats['total_players']),
                'active_sessions' => intval($stats['active_sessions'])
            ],
            'registration_stats' => $registrationStats,
            'online_players' => array_map(function($player) {
                return [
                    'username' => $player['username'],
                    'last_seen' => $player['last_seen'],
                    'playtime_formatted' => formatPlaytime($player['playtime'])
                ];
            }, $onlinePlayers),
            'recent_users' => $recentUsers,
            'staff_activity' => $staffActivity,
            'top_players' => array_map(function($player) {
                return [
                    'username' => $player['username'],
                    'playtime' => intval($player['playtime']),
                    'playtime_formatted' => formatPlaytime($player['playtime']),
                    'last_seen' => $player['last_seen']
                ];
            }, $topPlayers)
        ],
        'user' => [
            'username' => $user['username'],
            'role' => $user['role']
        ],
        'timestamp' => date('c')
    ];

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load dashboard',
        'message' => $e->getMessage()
    ]);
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