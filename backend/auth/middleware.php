<?php
require_once '../config/database.php';

class AuthMiddleware {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function authenticate() {
        $headers = getallheaders();
        $sessionId = $headers['Authorization'] ?? $_COOKIE['session_id'] ?? null;

        if (!$sessionId) {
            $this->unauthorized();
        }

        // Limpiar prefijo Bearer si existe
        $sessionId = str_replace('Bearer ', '', $sessionId);

        $user = $this->validateSession($sessionId);
        if (!$user) {
            $this->unauthorized();
        }

        return $user;
    }

    public function requireRole($requiredRole) {
        $user = $this->authenticate();
        
        $roleHierarchy = ['user' => 1, 'staff' => 2, 'admin' => 3];
        $userLevel = $roleHierarchy[$user['role']] ?? 0;
        $requiredLevel = $roleHierarchy[$requiredRole] ?? 999;

        if ($userLevel < $requiredLevel) {
            http_response_code(403);
            die(json_encode(['error' => 'Insufficient permissions']));
        }

        return $user;
    }

    private function validateSession($sessionId) {
        $sql = "SELECT u.*, s.expires_at 
                FROM sessions s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.id = ? AND s.expires_at > NOW()";
        
        $session = $this->db->fetch($sql, [$sessionId]);
        
        if ($session) {
            // Actualizar última actividad
            $this->db->query(
                "UPDATE sessions SET expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?",
                [SESSION_LIFETIME, $sessionId]
            );
        }

        return $session;
    }

    public function createSession($userId) {
        $sessionId = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        $sql = "INSERT INTO sessions (id, user_id, ip_address, user_agent, expires_at) 
                VALUES (?, ?, ?, ?, ?)";
        
        $this->db->query($sql, [$sessionId, $userId, $ipAddress, $userAgent, $expiresAt]);
        
        return $sessionId;
    }

    public function destroySession($sessionId) {
        $this->db->query("DELETE FROM sessions WHERE id = ?", [$sessionId]);
    }

    public function logStaffAction($staffId, $action, $targetUser = null, $details = null) {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $sql = "INSERT INTO staff_logs (staff_id, action, target_user, details, ip_address) 
                VALUES (?, ?, ?, ?, ?)";
        
        $this->db->query($sql, [$staffId, $action, $targetUser, $details, $ipAddress]);
    }

    private function unauthorized() {
        http_response_code(401);
        die(json_encode(['error' => 'Unauthorized']));
    }
}

// Funciones de utilidad
function validateInput($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        $value = $data[$field] ?? null;
        
        if ($rule['required'] && empty($value)) {
            $errors[$field] = 'Field is required';
            continue;
        }
        
        if (!empty($value)) {
            if (isset($rule['min']) && strlen($value) < $rule['min']) {
                $errors[$field] = "Minimum length is {$rule['min']}";
            }
            
            if (isset($rule['max']) && strlen($value) > $rule['max']) {
                $errors[$field] = "Maximum length is {$rule['max']}";
            }
            
            if (isset($rule['email']) && $rule['email'] && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = 'Invalid email format';
            }
            
            if (isset($rule['pattern']) && !preg_match($rule['pattern'], $value)) {
                $errors[$field] = 'Invalid format';
            }
        }
    }
    
    return $errors;
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>