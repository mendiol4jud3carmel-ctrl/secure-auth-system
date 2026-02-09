<?php
/**
 * Authentication API Handler
 * Handles AJAX requests for login and registration
 */

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../includes/SessionManager.php';

// Start session
$session = SessionManager::getInstance();

// Rate limiting check (simple implementation)
if (!isset($_SESSION['api_requests'])) {
    $_SESSION['api_requests'] = [];
}

// Clean old requests (older than 1 minute)
$_SESSION['api_requests'] = array_filter($_SESSION['api_requests'], function($timestamp) {
    return (time() - $timestamp) < 60;
});

// Check rate limit (max 10 requests per minute)
if (count($_SESSION['api_requests']) >= 10) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'message' => 'Too many requests. Please try again later.'
    ]);
    exit();
}

// Add current request timestamp
$_SESSION['api_requests'][] = time();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data'
    ]);
    exit();
}

// Verify CSRF token
if (!isset($input['csrf_token']) || !$session->verifyCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token'
    ]);
    exit();
}

// Get action
$action = $input['action'] ?? '';

// Database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed'
    ]);
    exit();
}

$user = new User($db);

switch ($action) {
    case 'register':
        // Validate required fields
        if (empty($input['username']) || empty($input['email']) || 
            empty($input['password']) || empty($input['full_name'])) {
            echo json_encode([
                'success' => false,
                'message' => 'All fields are required'
            ]);
            exit();
        }
        
        // Set user properties
        $user->username = $input['username'];
        $user->email = $input['email'];
        $user->password = $input['password'];
        $user->full_name = $input['full_name'];
        
        // Attempt registration
        $result = $user->register();
        echo json_encode($result);
        break;
        
    case 'login':
        // Validate required fields
        if (empty($input['username']) || empty($input['password'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Username and password are required'
            ]);
            exit();
        }
        
        // Set user credentials
        $user->username = $input['username'];
        $user->password = $input['password'];
        
        // Attempt login
        $result = $user->login();
        
        // If login successful, set session
        if ($result['success']) {
            $session->loginUser($result['user']);
        }
        
        echo json_encode($result);
        break;
        
    case 'logout':
        // Check if user is logged in
        if ($session->isLoggedIn()) {
            $session->logoutUser();
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'No active session'
            ]);
        }
        break;
        
    case 'check_session':
        // Check if user is logged in
        if ($session->isLoggedIn()) {
            $userData = $user->getUserById($session->getUserId());
            echo json_encode([
                'success' => true,
                'logged_in' => true,
                'user' => $userData
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'logged_in' => false
            ]);
        }
        break;
        
    case 'get_security_logs':
        // Check if user is logged in
        if (!$session->isLoggedIn()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Unauthorized'
            ]);
            exit();
        }
        
        $logs = $user->getSecurityLogs($session->getUserId());
        echo json_encode([
            'success' => true,
            'logs' => $logs
        ]);
        break;
        
    default:
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}
?>
