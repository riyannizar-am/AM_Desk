<?php
// /api/templates.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'CSRF validation failed']);
    exit;
}

switch ($action) {
    case 'add_type':
        $name = trim($_POST['name']);
        $is_fixed = isset($_POST['is_fixed']) ? 1 : 0;
        $recurrence = !empty($_POST['recurrence']) ? $_POST['recurrence'] : null;
        $auto_create_day = !empty($_POST['auto_create_day']) ? (int)$_POST['auto_create_day'] : null;
        $default_due_days = !empty($_POST['default_due_days']) ? (int)$_POST['default_due_days'] : null;
        $default_due_date = !empty($_POST['default_due_date']) ? $_POST['default_due_date'] : null;
        
        $stmt = $conn->prepare("INSERT INTO event_types (name, is_fixed, recurrence, auto_create_day, default_due_days, default_due_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisiss", $name, $is_fixed, $recurrence, $auto_create_day, $default_due_days, $default_due_date);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;

    case 'get_steps':
        $type_id = (int)$_GET['type_id'];
        $steps = get_substep_templates($type_id);
        echo json_encode(['steps' => $steps]);
        break;

    case 'save_step':
        $type_id = (int)$_POST['type_id'];
        $step_id = (int)($_POST['step_id'] ?? 0);
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        
        if ($step_id > 0) {
            $stmt = $conn->prepare("UPDATE substep_templates SET title = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $title, $description, $step_id);
        } else {
            // Get next order
            $res = $conn->query("SELECT MAX(step_order) as max_order FROM substep_templates WHERE event_type_id = $type_id");
            $next_order = ($res->fetch_assoc()['max_order'] ?? 0) + 1;
            
            $stmt = $conn->prepare("INSERT INTO substep_templates (event_type_id, title, description, step_order) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("issi", $type_id, $title, $description, $next_order);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;

    case 'delete_step':
        $step_id = (int)$_POST['step_id'];
        $stmt = $conn->prepare("DELETE FROM substep_templates WHERE id = ?");
        $stmt->bind_param("i", $step_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => $conn->error]);
        }
        break;

    case 'reorder_step':
        $step_id = (int)$_POST['step_id'];
        $direction = $_POST['direction']; // 'up' or 'down'
        
        // 1. Get current step info
        $stmt = $conn->prepare("SELECT event_type_id, step_order FROM substep_templates WHERE id = ?");
        $stmt->bind_param("i", $step_id);
        $stmt->execute();
        $curr = $stmt->get_result()->fetch_assoc();
        
        $type_id = $curr['event_type_id'];
        $curr_order = $curr['step_order'];
        
        // 2. Find swap partner
        if ($direction === 'up') {
            $sql = "SELECT id, step_order FROM substep_templates WHERE event_type_id = $type_id AND step_order < $curr_order ORDER BY step_order DESC LIMIT 1";
        } else {
            $sql = "SELECT id, step_order FROM substep_templates WHERE event_type_id = $type_id AND step_order > $curr_order ORDER BY step_order ASC LIMIT 1";
        }
        
        $partner = $conn->query($sql)->fetch_assoc();
        
        if ($partner) {
            $partner_id = $partner['id'];
            $partner_order = $partner['step_order'];
            
            // Swap
            $conn->query("UPDATE substep_templates SET step_order = $partner_order WHERE id = $step_id");
            $conn->query("UPDATE substep_templates SET step_order = $curr_order WHERE id = $partner_id");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Cannot move further']);
        }
        break;

    case 'delete_type':
        $type_id = (int)$_POST['type_id'];
        
        $conn->begin_transaction();
        try {
            // Delete substep templates first
            $conn->query("DELETE FROM substep_templates WHERE event_type_id = $type_id");
            // Delete the type
            $conn->query("DELETE FROM event_types WHERE id = $type_id");
            
            $conn->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
