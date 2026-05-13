<?php
// /api/get_substep_preview.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$type_id = isset($_GET['type_id']) ? (int)$_GET['type_id'] : 0;

if ($type_id <= 0) {
    echo json_encode(['substeps' => []]);
    exit;
}

$substeps = get_substep_templates($type_id);
echo json_encode(['substeps' => $substeps]);
