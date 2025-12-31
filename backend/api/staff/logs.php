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
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 50);
    $staffId = $_GET['staff_id'] ?? '';
    $action = $_GET['action'] ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';

    $offset = ($page - 1) * $limit;

    // Construir WHERE clause
    $whereConditions = [];
    $params = [];

    if (!empty($staffId)) {
        $whereConditions[] = "sl.staff_id = ?";
        $params[] = $staffId;
    }

    if (!empty($action)) {
        $whereConditions[] = "sl.action LIKE ?";
        $params[] = "%$action%";
    }

    if (!empty($dateFrom)) {
        $whereConditions[] = "sl.created_at >= ?";
        $params[] = $dateFrom . ' 00:00:00';
    }

    if (!empty($dateTo)) {
        $whereConditions[] = "sl.created_at <= ?";
        $params[] = $dateTo . ' 23:59:59';
    }

    // Solo admins pueden ver logs de otros staff
    if ($user['role'] !== 'admin') {
        $whereConditions[] = "sl.staff_id = ?";
        $params[] = $user['id'];
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Obtener logs
    $sql = "SELECT sl.*, u.username as staff_name, u.role as staff_role
            FROM staff_logs sl
            JOIN users u ON sl.staff_id = u.id
            $whereClause
            ORDER BY sl.created_at DESC
            LIMIT ? OFFSET ?";

    $params[] = $limit;
    $params[] = $offset;

    $logs = $db->fetchAll($sql, $params);

    // Contar total para paginación
    $countSql = "SELECT COUNT(*) as total 
                 FROM staff_logs sl 
                 JOIN users u ON sl.staff_id = u.id 
                 $whereClause";
    $countParams = array_slice($params, 0, -2);
    $totalResult = $db->fetch($countSql, $countParams);
    $total = $totalResult['total'];

    // Obtener estadísticas de acciones (solo para admins)
    $actionStats = [];
    if ($user['role'] === 'admin') {
        $actionStats = $db->fetchAll(
            "SELECT action, COUNT(*) as count
             FROM staff_logs sl
             JOIN users u ON sl.staff_id = u.id
             WHERE sl.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY action
             ORDER BY count DESC
             LIMIT 10"
        );
    }

    // Obtener lista de staff para filtros (solo para admins)
    $staffList = [];
    if ($user['role'] === 'admin') {
        $staffList = $db->fetchAll(
            "SELECT id, username, role
             FROM users 
             WHERE role IN ('staff', 'admin')
             ORDER BY username"
        );
    }

    // Log de acceso
    $auth->logStaffAction($user['id'], 'view_logs', null, "Viewed staff logs (page $page)");

    echo json_encode([
        'success' => true,
        'data' => [
            'logs' => $logs,
            'action_stats' => $actionStats,
            'staff_list' => $staffList
        ],
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($total / $limit),
            'total_items' => intval($total),
            'items_per_page' => $limit
        ],
        'user_permissions' => [
            'can_view_all_logs' => $user['role'] === 'admin',
            'can_view_action_stats' => $user['role'] === 'admin'
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to fetch logs',
        'message' => $e->getMessage()
    ]);
}
?>