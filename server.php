<?php
// Servidor local simple - Unity Network
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Datos en memoria (sin base de datos)
$users = [
    'admin' => [
        'id' => 1,
        'username' => 'admin',
        'email' => 'admin@unitynetwork.net',
        'password' => 'password',
        'role' => 'admin'
    ]
];

$sessions = [];

// Router simple
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);

switch ($path) {
    case '/login':
        handleLogin();
        break;
    case '/register':
        handleRegister();
        break;
    case '/server-status':
        handleServerStatus();
        break;
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
}

function handleLogin() {
    global $users, $sessions;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die(json_encode(['error' => 'Method not allowed']));
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $login = $input['login'] ?? '';
    $password = $input['password'] ?? '';
    
    if (isset($users[$login]) && $users[$login]['password'] === $password) {
        $sessionId = 'session_' . time() . '_' . rand(1000, 9999);
        $sessions[$sessionId] = $users[$login];
        
        $user = $users[$login];
        unset($user['password']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'session_id' => $sessionId
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
}

function handleRegister() {
    global $users;
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die(json_encode(['error' => 'Method not allowed']));
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $username = $input['username'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    
    if (isset($users[$username])) {
        http_response_code(409);
        echo json_encode(['error' => 'Username already exists']);
        return;
    }
    
    $users[$username] = [
        'id' => count($users) + 1,
        'username' => $username,
        'email' => $email,
        'password' => $password,
        'role' => 'user'
    ];
    
    $sessionId = 'session_' . time() . '_' . rand(1000, 9999);
    $user = $users[$username];
    unset($user['password']);
    
    echo json_encode([
        'success' => true,
        'message' => 'User registered successfully',
        'user' => $user,
        'session_id' => $sessionId
    ]);
}

function handleServerStatus() {
    echo json_encode([
        'online' => true,
        'players' => [
            'online' => rand(10, 50),
            'max' => 100,
            'list' => ['ShadowKnight', 'CrystalMage', 'FireBuilder']
        ],
        'version' => '1.20.x',
        'motd' => 'Unity Network - Unidos en un solo mundo',
        'server' => [
            'ip' => 'localhost',
            'port' => 25565,
            'name' => 'Unity Network'
        ]
    ]);
}
?>