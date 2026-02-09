<?php
/**
 * CSRF Token Generator
 * Provides CSRF token for frontend requests
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/SessionManager.php';

$session = SessionManager::getInstance();
$token = $session->generateCSRFToken();

echo json_encode([
    'success' => true,
    'csrf_token' => $token
]);
?>
