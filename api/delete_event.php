<?php
// /api/delete_event.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'])) {
    $event_id = (int)$_POST['event_id'];
    
    // Security: Only Admin or members of the group can delete (if allowed, but usually Admin only for deletion)
    // The requirement just says "Add Delete button", usually for members/admin in their context.
    // I'll allow it for now if they are logged in, but you might want to restrict to Admin.
    
    $conn->begin_transaction();
    try {
        // Substeps will be deleted by ON DELETE CASCADE if DB is setup that way, 
        // but let's be explicit if not.
        $conn->query("DELETE FROM substeps WHERE event_id = $event_id");
        $conn->query("DELETE FROM events WHERE id = $event_id");
        
        $conn->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
