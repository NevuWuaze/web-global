<?php
require_once '../config/database_simple.php';
require_once '../auth/middleware.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $input = sanitizeInput($input);

    // Validación de entrada
    $rules = [
        'login' => ['required' => true, 'min' => 3, 'max' => 255], // username o email
        'password' => ['required' => true, 'min' => 1, 'max' => 255]
    ];

    $errors = validateInput($input, $rules);
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
        exit;
    }

    $db = new Database();

    // Buscar usuario por username o email
    $user = $db->fetch(
        "SELECT id, username, email, password, minecraft_uuid, role, created_at 
         FROM users 
         WHERE username = ? OR email = ?",
        [$input['login'], $input['login']]
    );

    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        exit;
    }

    // Verificar contraseña
    if (!password_verify($input['password'], $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
        exit;
    }

    // Crear nueva sesión
    $auth = new AuthMiddleware();
    $sessionId = $auth->createSession($user['id']);

    // Log de acceso para staff
    if (in_array($user['role'], ['staff', 'admin'])) {
        $auth->logStaffAction($user['id'], 'login', null, 'Staff member logged in');
    }

    // Remover contraseña de la respuesta
    unset($user['password']);

    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => $user,
        'session_id' => $sessionId
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Login failed',
        'message' => $e->getMessage()
    ]);
}
?>