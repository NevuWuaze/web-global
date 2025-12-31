<?php
require_once '../../config/database.php';
require_once '../../auth/middleware.php';

$auth = new AuthMiddleware();
$user = $auth->requireRole('staff');
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Listar jugadores con filtros
    try {
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? 'all'; // all, online, offline
        $sort = $_GET['sort'] ?? 'username'; // username, playtime, last_seen
        $order = $_GET['order'] ?? 'ASC'; // ASC, DESC

        $offset = ($page - 1) * $limit;

        // Construir WHERE clause
        $whereConditions = [];
        $params = [];

        if (!empty($search)) {
            $whereConditions[] = "ps.username LIKE ?";
            $params[] = "%$search%";
        }

        if ($status === 'online') {
            $whereConditions[] = "ps.online = TRUE";
        } elseif ($status === 'offline') {
            $whereConditions[] = "ps.online = FALSE";
        }

        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

        // Validar sort y order
        $allowedSorts = ['username', 'playtime', 'last_seen', 'first_join'];
        $allowedOrders = ['ASC', 'DESC'];
        
        if (!in_array($sort, $allowedSorts)) $sort = 'username';
        if (!in_array($order, $allowedOrders)) $order = 'ASC';

        // Obtener jugadores
        $sql = "SELECT ps.*, u.id as user_id, u.email, u.role
                FROM player_stats ps
                LEFT JOIN users u ON ps.uuid = u.minecraft_uuid
                $whereClause
                ORDER BY ps.$sort $order
                LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        $players = $db->fetchAll($sql, $params);

        // Contar total para paginación
        $countSql = "SELECT COUNT(*) as total FROM player_stats ps $whereClause";
        $countParams = array_slice($params, 0, -2); // Remover limit y offset
        $totalResult = $db->fetch($countSql, $countParams);
        $total = $totalResult['total'];

        // Formatear datos
        $formattedPlayers = array_map(function($player) {
            return [
                'uuid' => $player['uuid'],
                'username' => $player['username'],
                'online' => (bool)$player['online'],
                'playtime' => [
                    'minutes' => intval($player['playtime']),
                    'formatted' => formatPlaytime($player['playtime'])
                ],
                'first_join' => $player['first_join'],
                'last_seen' => $player['last_seen'],
                'user_account' => $player['user_id'] ? [
                    'id' => $player['user_id'],
                    'email' => $player['email'],
                    'role' => $player['role']
                ] : null
            ];
        }, $players);

        // Log de acceso
        $auth->logStaffAction($user['id'], 'view_players', null, "Viewed players list (page $page)");

        echo json_encode([
            'success' => true,
            'data' => $formattedPlayers,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => intval($total),
                'items_per_page' => $limit
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch players']);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Acciones sobre jugadores (kick, ban, etc. - preparado para futuro)
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $input = sanitizeInput($input);

        $action = $input['action'] ?? '';
        $targetUuid = $input['uuid'] ?? '';
        $reason = $input['reason'] ?? '';

        if (empty($action) || empty($targetUuid)) {
            http_response_code(400);
            echo json_encode(['error' => 'Action and UUID required']);
            exit;
        }

        // Verificar que el jugador existe
        $player = $db->fetch("SELECT * FROM player_stats WHERE uuid = ?", [$targetUuid]);
        if (!$player) {
            http_response_code(404);
            echo json_encode(['error' => 'Player not found']);
            exit;
        }

        // Verificar permisos para la acción
        if ($action === 'ban' && $user['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Insufficient permissions for ban action']);
            exit;
        }

        // Log de la acción (preparado para implementación futura)
        $auth->logStaffAction(
            $user['id'], 
            $action, 
            $player['username'], 
            "Action: $action, Reason: $reason"
        );

        echo json_encode([
            'success' => true,
            'message' => "Action '$action' logged for player {$player['username']}",
            'note' => 'Action logging implemented. Server integration pending.'
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to process action']);
    }

} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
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