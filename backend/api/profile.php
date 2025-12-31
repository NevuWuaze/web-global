<?php
require_once '../config/database.php';
require_once '../auth/middleware.php';

$auth = new AuthMiddleware();
$user = $auth->authenticate();
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Obtener perfil del usuario
    try {
        $profile = $db->fetch(
            "SELECT u.id, u.username, u.email, u.minecraft_uuid, u.role, u.created_at,
                    ps.playtime, ps.last_seen, ps.first_join, ps.online
             FROM users u
             LEFT JOIN player_stats ps ON u.minecraft_uuid = ps.uuid
             WHERE u.id = ?",
            [$user['id']]
        );

        if ($profile) {
            // Formatear tiempo de juego
            if ($profile['playtime']) {
                $profile['playtime_formatted'] = formatPlaytime($profile['playtime']);
            }

            echo json_encode([
                'success' => true,
                'profile' => $profile
            ]);
        } else {
            throw new Exception('Profile not found');
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch profile']);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Actualizar perfil del usuario
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $input = sanitizeInput($input);

        // Validación de entrada
        $rules = [
            'email' => ['required' => false, 'email' => true, 'max' => 255],
            'minecraft_uuid' => ['required' => false, 'pattern' => '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i'],
            'current_password' => ['required' => false, 'min' => 1],
            'new_password' => ['required' => false, 'min' => 6, 'max' => 255]
        ];

        $errors = validateInput($input, $rules);
        
        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
            exit;
        }

        $updates = [];
        $params = [];

        // Actualizar email
        if (!empty($input['email']) && $input['email'] !== $user['email']) {
            // Verificar que el email no esté en uso
            $existingEmail = $db->fetch("SELECT id FROM users WHERE email = ? AND id != ?", [$input['email'], $user['id']]);
            if ($existingEmail) {
                http_response_code(409);
                echo json_encode(['error' => 'Email already in use']);
                exit;
            }
            $updates[] = "email = ?";
            $params[] = $input['email'];
        }

        // Actualizar UUID de Minecraft
        if (!empty($input['minecraft_uuid']) && $input['minecraft_uuid'] !== $user['minecraft_uuid']) {
            // Verificar que el UUID no esté en uso
            $existingUuid = $db->fetch("SELECT id FROM users WHERE minecraft_uuid = ? AND id != ?", [$input['minecraft_uuid'], $user['id']]);
            if ($existingUuid) {
                http_response_code(409);
                echo json_encode(['error' => 'Minecraft UUID already in use']);
                exit;
            }
            $updates[] = "minecraft_uuid = ?";
            $params[] = $input['minecraft_uuid'];
        }

        // Cambiar contraseña
        if (!empty($input['new_password'])) {
            if (empty($input['current_password'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Current password required']);
                exit;
            }

            // Verificar contraseña actual
            if (!password_verify($input['current_password'], $user['password'])) {
                http_response_code(401);
                echo json_encode(['error' => 'Invalid current password']);
                exit;
            }

            $updates[] = "password = ?";
            $params[] = password_hash($input['new_password'], PASSWORD_DEFAULT);
        }

        if (!empty($updates)) {
            $params[] = $user['id'];
            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
            $db->query($sql, $params);
        }

        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully'
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update profile']);
    }

} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

function formatPlaytime($minutes) {
    if ($minutes < 60) {
        return $minutes . ' minutos';
    } elseif ($minutes < 1440) {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return $hours . 'h ' . $mins . 'm';
    } else {
        $days = floor($minutes / 1440);
        $hours = floor(($minutes % 1440) / 60);
        return $days . ' días ' . $hours . 'h';
    }
}
?>