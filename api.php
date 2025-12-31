<?php
// API completa para hosting - Unity Network
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Datos demo completos
$users = [
    'admin' => [
        'id' => 1,
        'username' => 'admin',
        'email' => 'admin@unitynetwork.net',
        'password' => 'password',
        'role' => 'admin',
        'minecraft_uuid' => '550e8400-e29b-41d4-a716-446655440000'
    ]
];

$sessions = ['demo_session' => $users['admin']];

$endpoint = $_GET['endpoint'] ?? '';

switch ($endpoint) {
    case 'login':
        handleLogin();
        break;
    case 'register':
        handleRegister();
        break;
    case 'profile':
        handleProfile();
        break;
    case 'generate-link-code':
        handleGenerateLinkCode();
        break;
    case 'server-status':
        handleServerStatus();
        break;
    case 'players-online':
        handlePlayersOnline();
        break;
    case 'staff-dashboard':
        handleStaffDashboard();
        break;
    case 'staff-players':
        handleStaffPlayers();
        break;
    case 'staff-logs':
        handleStaffLogs();
        break;
    case 'stats-player':
        handleStatsPlayer();
        break;
    case 'stats-top':
        handleStatsTop();
        break;
    default:
        echo json_encode(['error' => 'Endpoint not found']);
}

function handleLogin() {
    global $users;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $login = $input['login'] ?? '';
    $password = $input['password'] ?? '';
    
    if (isset($users[$login]) && $users[$login]['password'] === $password) {
        $user = $users[$login];
        unset($user['password']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'session_id' => 'demo_session_' . time()
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials']);
    }
}

function handleRegister() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    echo json_encode([
        'success' => true,
        'message' => 'User registered successfully (DEMO)',
        'user' => [
            'id' => 2,
            'username' => $input['username'] ?? 'demo_user',
            'email' => $input['email'] ?? 'demo@email.com',
            'role' => 'user'
        ],
        'session_id' => 'demo_session_' . time()
    ]);
}

function handleProfile() {
    echo json_encode([
        'success' => true,
        'profile' => [
            'id' => 1,
            'username' => 'admin',
            'email' => 'admin@unitynetwork.net',
            'minecraft_uuid' => '550e8400-e29b-41d4-a716-446655440000',
            'role' => 'admin',
            'playtime' => 15420,
            'playtime_formatted' => '257h 0m',
            'first_join' => '2024-01-01 10:00:00',
            'last_seen' => date('Y-m-d H:i:s')
        ]
    ]);
}

function handleGenerateLinkCode() {
    echo json_encode([
        'success' => true,
        'link_code' => 'ABC123',
        'expires_at' => date('Y-m-d H:i:s', time() + 600),
        'expires_in_seconds' => 600,
        'instructions' => 'Execute in Minecraft: /link ABC123'
    ]);
}

function handleServerStatus() {
    echo json_encode([
        'online' => true,
        'players' => [
            'online' => rand(15, 45),
            'max' => 100,
            'list' => ['ShadowKnight', 'CrystalMage', 'FireBuilder', 'IceWarrior', 'StormCrafter']
        ],
        'version' => '1.20.x',
        'motd' => 'Unity Network - Unidos en un solo mundo',
        'server' => [
            'ip' => 'play.unitynetwork.net',
            'port' => 25565,
            'name' => 'Unity Network'
        ]
    ]);
}

function handlePlayersOnline() {
    echo json_encode([
        'success' => true,
        'data' => [
            'online_players' => [
                ['username' => 'ShadowKnight', 'playtime' => ['formatted' => '257h 0m']],
                ['username' => 'CrystalMage', 'playtime' => ['formatted' => '248h 30m']],
                ['username' => 'FireBuilder', 'playtime' => ['formatted' => '229h 10m']]
            ],
            'stats' => [
                'total_registered' => 2847,
                'currently_online' => rand(15, 45),
                'average_playtime' => 120.5
            ]
        ]
    ]);
}

function handleStaffDashboard() {
    echo json_encode([
        'success' => true,
        'data' => [
            'stats' => [
                'total_users' => 2847,
                'staff_count' => 8,
                'online_players' => rand(15, 45),
                'total_players' => 2847,
                'active_sessions' => rand(20, 60)
            ],
            'online_players' => [
                ['username' => 'ShadowKnight', 'playtime_formatted' => '257h'],
                ['username' => 'CrystalMage', 'playtime_formatted' => '248h'],
                ['username' => 'FireBuilder', 'playtime_formatted' => '229h']
            ],
            'recent_users' => [
                ['username' => 'NewPlayer1', 'role' => 'user', 'created_at' => date('Y-m-d H:i:s')],
                ['username' => 'NewPlayer2', 'role' => 'user', 'created_at' => date('Y-m-d H:i:s')]
            ],
            'staff_activity' => [
                ['action' => 'login', 'staff_name' => 'admin', 'created_at' => date('Y-m-d H:i:s')],
                ['action' => 'dashboard_access', 'staff_name' => 'admin', 'created_at' => date('Y-m-d H:i:s')]
            ],
            'top_players' => [
                ['username' => 'ShadowKnight', 'playtime_formatted' => '257h 0m'],
                ['username' => 'CrystalMage', 'playtime_formatted' => '248h 30m']
            ]
        ],
        'user' => ['username' => 'admin', 'role' => 'admin']
    ]);
}

function handleStaffPlayers() {
    echo json_encode([
        'success' => true,
        'data' => [
            ['uuid' => '550e8400-e29b-41d4-a716-446655440000', 'username' => 'ShadowKnight', 'online' => true, 'playtime' => ['formatted' => '257h']],
            ['uuid' => '550e8400-e29b-41d4-a716-446655440001', 'username' => 'CrystalMage', 'online' => false, 'playtime' => ['formatted' => '248h']],
            ['uuid' => '550e8400-e29b-41d4-a716-446655440002', 'username' => 'FireBuilder', 'online' => true, 'playtime' => ['formatted' => '229h']]
        ],
        'pagination' => [
            'current_page' => 1,
            'total_pages' => 5,
            'total_items' => 95,
            'items_per_page' => 20
        ]
    ]);
}

function handleStaffLogs() {
    echo json_encode([
        'success' => true,
        'data' => [
            'logs' => [
                ['action' => 'login', 'staff_name' => 'admin', 'target_user' => null, 'created_at' => date('Y-m-d H:i:s')],
                ['action' => 'dashboard_access', 'staff_name' => 'admin', 'target_user' => null, 'created_at' => date('Y-m-d H:i:s')],
                ['action' => 'view_players', 'staff_name' => 'admin', 'target_user' => null, 'created_at' => date('Y-m-d H:i:s')]
            ],
            'action_stats' => [
                ['action' => 'login', 'count' => 45],
                ['action' => 'dashboard_access', 'count' => 32]
            ],
            'staff_list' => [
                ['id' => 1, 'username' => 'admin', 'role' => 'admin']
            ]
        ],
        'pagination' => [
            'current_page' => 1,
            'total_pages' => 3,
            'total_items' => 150
        ]
    ]);
}

function handleStatsPlayer() {
    echo json_encode([
        'success' => true,
        'data' => [
            'uuid' => '550e8400-e29b-41d4-a716-446655440000',
            'username' => 'ShadowKnight',
            'kills' => 1542,
            'deaths' => 89,
            'kd_ratio' => 17.33,
            'playtime_minutes' => 15420,
            'playtime_formatted' => '257h 0m',
            'blocks_broken' => 45230,
            'blocks_placed' => 32100,
            'rankings' => [
                'kills' => 1,
                'playtime' => 1
            ]
        ]
    ]);
}

function handleStatsTop() {
    echo json_encode([
        'success' => true,
        'data' => [
            'type' => 'kills',
            'rankings' => [
                ['position' => 1, 'username' => 'ShadowKnight', 'kills' => 1542, 'value' => 1542],
                ['position' => 2, 'username' => 'CrystalMage', 'kills' => 1489, 'value' => 1489],
                ['position' => 3, 'username' => 'FireBuilder', 'kills' => 1375, 'value' => 1375]
            ],
            'stats' => [
                'total_players' => 2847,
                'total_kills' => 45230,
                'max_kills' => 1542
            ]
        ]
    ]);
}
?>