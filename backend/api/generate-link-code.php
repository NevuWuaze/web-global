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
    $db = new Database();

    // Rate limiting
    if (!checkRateLimit($_SERVER['REMOTE_ADDR'], 'generate_link', 3, 300)) { // 3 intentos por 5 minutos
        http_response_code(429);
        die(json_encode(['error' => 'Rate limit exceeded. Try again later.']));
    }

    // Verificar si ya tiene una cuenta vinculada
    if (!empty($user['minecraft_uuid'])) {
        http_response_code(409);
        die(json_encode(['error' => 'Account already linked to Minecraft']));
    }

    // Verificar si ya tiene un código activo
    $existingCode = $db->fetch(
        "SELECT link_code, expires_at FROM account_links 
         WHERE user_id = ? AND used = FALSE AND expires_at > NOW()",
        [$user['id']]
    );

    if ($existingCode) {
        echo json_encode([
            'success' => true,
            'link_code' => $existingCode['link_code'],
            'expires_at' => $existingCode['expires_at'],
            'message' => 'Using existing active code'
        ]);
        exit;
    }

    // Generar nuevo código
    $linkCode = generateLinkCode();
    $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutos

    // Insertar código
    $sql = "INSERT INTO account_links (user_id, link_code, expires_at) VALUES (?, ?, ?)";
    $result = $db->query($sql, [$user['id'], $linkCode, $expiresAt]);

    if ($result) {
        echo json_encode([
            'success' => true,
            'link_code' => $linkCode,
            'expires_at' => $expiresAt,
            'expires_in_seconds' => 600,
            'instructions' => 'Execute in Minecraft: /link ' . $linkCode
        ]);
    } else {
        throw new Exception('Failed to generate link code');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate link code']);
}

function generateLinkCode() {
    // Generar código de 6 caracteres alfanuméricos
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $code;
}

function checkRateLimit($ip, $endpoint, $maxAttempts, $windowSeconds) {
    global $db;
    
    $now = date('Y-m-d H:i:s');
    $windowStart = date('Y-m-d H:i:s', time() - $windowSeconds);
    
    // Obtener intentos actuales
    $current = $db->fetch(
        "SELECT attempts, last_attempt, blocked_until FROM rate_limits 
         WHERE ip_address = ? AND endpoint = ?",
        [$ip, $endpoint]
    );
    
    if (!$current) {
        // Primera vez, crear registro
        $db->query(
            "INSERT INTO rate_limits (ip_address, endpoint, attempts, last_attempt) VALUES (?, ?, 1, ?)",
            [$ip, $endpoint, $now]
        );
        return true;
    }
    
    // Verificar si está bloqueado
    if ($current['blocked_until'] && $current['blocked_until'] > $now) {
        return false;
    }
    
    // Verificar ventana de tiempo
    if ($current['last_attempt'] < $windowStart) {
        // Resetear contador
        $db->query(
            "UPDATE rate_limits SET attempts = 1, last_attempt = ?, blocked_until = NULL 
             WHERE ip_address = ? AND endpoint = ?",
            [$now, $ip, $endpoint]
        );
        return true;
    }
    
    // Incrementar contador
    $newAttempts = $current['attempts'] + 1;
    
    if ($newAttempts > $maxAttempts) {
        // Bloquear por el doble del tiempo de ventana
        $blockedUntil = date('Y-m-d H:i:s', time() + ($windowSeconds * 2));
        $db->query(
            "UPDATE rate_limits SET attempts = ?, last_attempt = ?, blocked_until = ? 
             WHERE ip_address = ? AND endpoint = ?",
            [$newAttempts, $now, $blockedUntil, $ip, $endpoint]
        );
        return false;
    }
    
    // Actualizar contador
    $db->query(
        "UPDATE rate_limits SET attempts = ?, last_attempt = ? 
         WHERE ip_address = ? AND endpoint = ?",
        [$newAttempts, $now, $ip, $endpoint]
    );
    
    return true;
}
?>