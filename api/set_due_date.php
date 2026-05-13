<?php
// /api/set_due_date.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'])) {
    $event_id = (int)$_POST['event_id'];
    $due_date = $_POST['due_date']; // Format: YYYY-MM-DD
    
    $stmt = $conn->prepare("UPDATE events SET due_date = ? WHERE id = ?");
    $stmt->bind_param("si", $due_date, $event_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
