<?php
// /api/edit_event.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$event_id = (int)$_POST['event_id'];
$title = trim($_POST['title']);
$description = trim($_POST['description']);
$due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$is_important = isset($_POST['is_important']) ? 1 : 0;

// Update the event
$stmt = $conn->prepare("UPDATE events SET title = ?, description = ?, due_date = ?, is_important = ? WHERE id = ?");
$stmt->bind_param("sssii", $title, $description, $due_date, $is_important, $event_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Failed to update event: ' . $conn->error]);
}
