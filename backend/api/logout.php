<?php
require_once '../config/database.php';
require_once '../auth/middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    $auth = new AuthMiddleware();
    $user = $auth->authenticate();

    // Obtener session ID
    $headers = getallheaders();
    $sessionId = $headers['Authorization'] ?? $_COOKIE['session_id'] ?? null;
    $sessionId = str_replace('Bearer ', '', $sessionId);

    if ($sessionId) {
        // Log de logout para staff
        if (in_array($user['role'], ['staff', 'admin'])) {
            $auth->logStaffAction($user['id'], 'logout', null, 'Staff member logged out');
        }

        // Destruir sesión
        $auth->destroySession($sessionId);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Logout successful'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Logout failed',
        'message' => $e->getMessage()
    ]);
}
?>