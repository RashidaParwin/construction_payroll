<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../helpers/AuthHelper.php';
require_once __DIR__ . '/../../helpers/FormatHelper.php';
require_once __DIR__ . '/chatbot_controller.php';

header('Content-Type: application/json');

// Ensure user is authenticated
if (!AuthHelper::isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized access. Please login first.']);
    exit();
}

// Validate CSRF token
$csrf_token = $_POST['csrf_token'] ?? '';
if (!AuthHelper::validateCsrfToken($csrf_token)) {
    echo json_encode(['error' => 'Security token invalid. Please refresh the page.']);
    exit();
}

$message = isset($_POST['message']) ? trim($_POST['message']) : '';
if (empty($message)) {
    echo json_encode(['error' => 'Please type a message.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

try {
    // Generate chatbot response
    $response = ChatbotController::processMessage($user_id, $role, $message);
    
    // Log the interaction
    $db = Database::connect();
    $stmt = $db->prepare("INSERT INTO chatbot_logs (user_id, user_message, bot_response) VALUES (:user_id, :user_message, :bot_response)");
    $stmt->execute([
        ':user_id' => $user_id,
        ':user_message' => $message,
        ':bot_response' => $response
    ]);
    
    echo json_encode([
        'success' => true,
        'response' => $response
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => 'Failed to resolve response: ' . $e->getMessage()
    ]);
}
?>
