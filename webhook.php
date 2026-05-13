<?php
// /webhook.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Set response header
header('Content-Type: application/json');

// 1. Validate Secret Header
$headers = getallheaders();
$provided_secret = isset($headers['X-Webhook-Secret']) ? $headers['X-Webhook-Secret'] : '';

if ($provided_secret !== WEBHOOK_SECRET) {
    $response = ['success' => false, 'error' => 'Unauthorized'];
    log_webhook('Unauthorized attempt', json_encode($response), 'failed');
    http_response_code(401);
    echo json_encode($response);
    exit;
}

// 2. Get Payload
$raw_payload = file_get_contents('php://input');
$data = json_decode($raw_payload, true);

if (!$data) {
    $response = ['success' => false, 'error' => 'Invalid JSON payload'];
    log_webhook($raw_payload, json_encode($response), 'failed');
    http_response_code(400);
    echo json_encode($response);
    exit;
}

// 3. Process Logic
try {
    $event_type_name = $data['event_type'] ?? 'Conference Challan';
    $title = $data['challan_title'] ?? 'New Challan Event';
    $group_id = (int)($data['group_id'] ?? 0);
    
    // Find or Create Event Type
    $stmt = $conn->prepare("SELECT id FROM event_types WHERE name = ?");
    $stmt->bind_param("s", $event_type_name);
    $stmt->execute();
    $type_res = $stmt->get_result()->fetch_assoc();
    
    if ($type_res) {
        $type_id = $type_res['id'];
    } else {
        // Create new variable type
        $stmt_new = $conn->prepare("INSERT INTO event_types (name, is_fixed) VALUES (?, 0)");
        $stmt_new->bind_param("s", $event_type_name);
        $stmt_new->execute();
        $type_id = $conn->insert_id;
    }
    
    // 4. Create Event with Substeps
    $event_id = create_event_with_substeps($type_id, $group_id, $title, 'webhook', $data);
    
    if ($event_id) {
        $response = ['success' => true, 'event_id' => $event_id];
        log_webhook($raw_payload, json_encode($response), 'success');
        echo json_encode($response);
    } else {
        throw new Exception("Failed to create event with substeps");
    }

} catch (Exception $e) {
    $response = ['success' => false, 'error' => $e->getMessage()];
    log_webhook($raw_payload, json_encode($response), 'failed');
    http_response_code(500);
    echo json_encode($response);
}

// Helper to log webhook activity
function log_webhook($payload, $response, $status) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO webhook_log (payload, response, status) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $payload, $response, $status);
    $stmt->execute();
}
