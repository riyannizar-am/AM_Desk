<?php
// /api/get_pending_count.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$group_id = get_user_group_id($user_id);

if ($group_id === null && $_SESSION['role'] !== 'admin') {
    echo json_encode(['count' => 0]);
    exit;
}

// Admins don't have personal pending actions in this phase logic
if ($_SESSION['role'] === 'admin') {
    echo json_encode(['count' => 0]);
    exit;
}

$actions = get_pending_actions($user_id, $group_id);
echo json_encode(['count' => count($actions)]);
