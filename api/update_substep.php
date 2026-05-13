<?php
// /api/update_substep.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!verify_csrf($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'CSRF validation failed']);
    exit;
}

$user_id = $_SESSION['user_id'];
$substep_id = isset($_POST['substep_id']) ? (int)$_POST['substep_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : ''; // 'done' or 'crosscheck'

// 1. Fetch substep and event info
$stmt = $conn->prepare("
    SELECT s.*, e.group_id, e.status as event_status 
    FROM substeps s 
    JOIN events e ON s.event_id = e.id 
    WHERE s.id = ?
");
$stmt->bind_param("i", $substep_id);
$stmt->execute();
$substep = $stmt->get_result()->fetch_assoc();

if (!$substep) {
    echo json_encode(['error' => 'Substep not found']);
    exit;
}

if ($substep['event_status'] === 'closed') {
    echo json_encode(['error' => 'Event is already closed']);
    exit;
}

// 2. Security Check: Admin cannot act
if ($_SESSION['role'] === 'admin') {
    echo json_encode(['error' => 'Admins cannot perform actions']);
    exit;
}

// 3. Security Check: Only group members can act
$user_group_id = get_user_group_id($user_id);
if ($user_group_id != $substep['group_id']) {
    echo json_encode(['error' => 'You do not have permission to act on this event']);
    exit;
}

// 4. Perform Action
if ($action === 'done') {
    if ($substep['status'] !== 'pending') {
        echo json_encode(['error' => 'Substep is already done']);
        exit;
    }
    
    $stmt_upd = $conn->prepare("UPDATE substeps SET status = 'done', done_by = ?, done_at = NOW() WHERE id = ?");
    $stmt_upd->bind_param("ii", $user_id, $substep_id);
    $stmt_upd->execute();
    
} elseif ($action === 'crosscheck') {
    if ($substep['status'] !== 'done') {
        echo json_encode(['error' => 'Substep must be marked as Done before crosschecking']);
        exit;
    }
    
    // Security Check: Cannot crosscheck own work
    if ($substep['done_by'] == $user_id) {
        echo json_encode(['error' => 'You cannot crosscheck your own work']);
        exit;
    }
    
    $stmt_upd = $conn->prepare("UPDATE substeps SET status = 'crosschecked', checked_by = ?, checked_at = NOW() WHERE id = ?");
    $stmt_upd->bind_param("ii", $user_id, $substep_id);
    $stmt_upd->execute();
    
} else {
    echo json_encode(['error' => 'Invalid action']);
    exit;
}

// 5. Check if event should close
$was_closed = check_and_close_event($substep['event_id']);

echo json_encode([
    'success' => true, 
    'new_status' => ($action === 'done' ? 'done' : 'crosschecked'),
    'was_closed' => $was_closed,
    'user_name' => $_SESSION['name']
]);
