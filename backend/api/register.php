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
        'username' => ['required' => true, 'min' => 3, 'max' => 16, 'pattern' => '/^[a-zA-Z0-9_]+$/'],
        'email' => ['required' => true, 'email' => true, 'max' => 255],
        'password' => ['required' => true, 'min' => 6, 'max' => 255],
        'minecraft_uuid' => ['required' => false, 'pattern' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i']
    ];

    $errors = validateInput($input, $rules);
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
        exit;
    }

    $db = new Database();

    // Verificar si el usuario ya existe
    $existingUser = $db->fetch(
        "SELECT id FROM users WHERE username = ? OR email = ?",
        [$input['username'], $input['email']]
    );

    if ($existingUser) {
        http_response_code(409);
        echo json_encode(['error' => 'Username or email already exists']);
        exit;
    }

    // Verificar UUID si se proporciona
    if (!empty($input['minecraft_uuid'])) {
        $existingUuid = $db->fetch(
            "SELECT id FROM users WHERE minecraft_uuid = ?",
            [$input['minecraft_uuid']]
        );

        if ($existingUuid) {
            http_response_code(409);
            echo json_encode(['error' => 'Minecraft UUID already registered']);
            exit;
        }
    }

    // Hash de la contraseña
    $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);

    // Insertar usuario
    $sql = "INSERT INTO users (username, email, password, minecraft_uuid) VALUES (?, ?, ?, ?)";
    $result = $db->query($sql, [
        $input['username'],
        $input['email'],
        $hashedPassword,
        $input['minecraft_uuid'] ?? null
    ]);

    if ($result) {
        $userId = $db->lastInsertId();
        
        // Crear sesión automáticamente
        $auth = new AuthMiddleware();
        $sessionId = $auth->createSession($userId);

        // Obtener datos del usuario creado
        $user = $db->fetch(
            "SELECT id, username, email, minecraft_uuid, role, created_at FROM users WHERE id = ?",
            [$userId]
        );

        echo json_encode([
            'success' => true,
            'message' => 'User registered successfully',
            'user' => $user,
            'session_id' => $sessionId
        ]);
    } else {
        throw new Exception('Failed to create user');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Registration failed',
        'message' => $e->getMessage()
    ]);
}
?>