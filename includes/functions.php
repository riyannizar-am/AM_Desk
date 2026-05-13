<?php
// /includes/functions.php

/**
 * Returns all event types from the database.
 */
function get_event_types() {
    global $conn;
    $result = $conn->query("SELECT * FROM event_types ORDER BY name ASC");
    $types = [];
    while ($row = $result->fetch_assoc()) {
        $types[] = $row;
    }
    return $types;
}

/**
 * Returns ordered substep templates for a specific event type.
 */
function get_substep_templates($event_type_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM substep_templates WHERE event_type_id = ? ORDER BY step_order ASC");
    $stmt->bind_param("i", $event_type_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $templates = [];
    while ($row = $result->fetch_assoc()) {
        $templates[] = $row;
    }
    return $templates;
}

/**
 * Creates an event and copies all its template substeps into the substeps table.
 * 
 * @param int $event_type_id The ID of the event type template to use.
 * @param int $group_id The ID of the group assigned to this event.
 * @param string $title The title of the event instance.
 * @param string $source 'webhook' or 'manual'.
 * @param mixed $extra_data Array or object to be stored as JSON.
 * @return int|bool The new event ID or false on failure.
 */
function create_event_with_substeps($event_type_id, $group_id, $title, $source = 'manual', $extra_data = []) {
    global $conn;
    
    // Get template info (including default due days and due date)
    $stmt = $conn->prepare("SELECT is_fixed, default_due_days, default_due_date FROM event_types WHERE id = ?");
    $stmt->bind_param("i", $event_type_id);
    $stmt->execute();
    $type_info = $stmt->get_result()->fetch_assoc();
    
    $due_date = null;
    if ($type_info['is_fixed'] && !empty($type_info['default_due_days'])) {
        $due_date = date('Y-m-d', strtotime('+' . $type_info['default_due_days'] . ' days'));
    } elseif (!$type_info['is_fixed'] && !empty($type_info['default_due_date'])) {
        $due_date = $type_info['default_due_date'];
    }

    $conn->begin_transaction();
    
    try {
        // 1. Create the event instance
        $extra_data_json = json_encode($extra_data);
        $stmt = $conn->prepare("INSERT INTO events (event_type_id, group_id, title, source, extra_data, status, due_date) VALUES (?, ?, ?, ?, ?, 'open', ?)");
        $stmt->bind_param("iissss", $event_type_id, $group_id, $title, $source, $extra_data_json, $due_date);
        $stmt->execute();
        $event_id = $conn->insert_id;
        
        // 2. Fetch templates for this event type
        $templates = get_substep_templates($event_type_id);
        
        // 3. Create substeps from templates
        $stmt_sub = $conn->prepare("INSERT INTO substeps (event_id, template_id, step_order, title, description, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        
        foreach ($templates as $t) {
            $stmt_sub->bind_param("iiiss", $event_id, $t['id'], $t['step_order'], $t['title'], $t['description']);
            $stmt_sub->execute();
        }
        
        $conn->commit();
        return $event_id;
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error in create_event_with_substeps: " . $e->getMessage());
        return false;
    }
}

/**
 * Returns all open events assigned to a specific group.
 */
function get_open_events($group_id) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT e.*, t.name as type_name 
        FROM events e 
        JOIN event_types t ON e.event_type_id = t.id 
        WHERE e.group_id = ? AND e.status = 'open' 
        ORDER BY e.created_at DESC
    ");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    return $events;
}

/**
 * Returns a specific event and all its substeps, including user details for completed steps.
 */
function get_event_with_substeps($event_id) {
    global $conn;
    
    // Fetch Event
    $stmt = $conn->prepare("
        SELECT e.*, t.name as type_name, g.name as group_name 
        FROM events e 
        JOIN event_types t ON e.event_type_id = t.id 
        JOIN `groups` g ON e.group_id = g.id 
        WHERE e.id = ?
    ");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();
    
    if (!$event) return null;
    
    // Fetch Substeps with user details
    $stmt_sub = $conn->prepare("
        SELECT s.*, 
               u1.name as done_by_name, 
               u2.name as checked_by_name 
        FROM substeps s 
        LEFT JOIN users u1 ON s.done_by = u1.id 
        LEFT JOIN users u2 ON s.checked_by = u2.id 
        WHERE s.event_id = ? 
        ORDER BY s.step_order ASC
    ");
    $stmt_sub->bind_param("i", $event_id);
    $stmt_sub->execute();
    $result_sub = $stmt_sub->get_result();
    
    $substeps = [];
    while ($row = $result_sub->fetch_assoc()) {
        $substeps[] = $row;
    }
    
    $event['substeps'] = $substeps;
    return $event;
}

/**
 * Returns all groups.
 */
function get_groups() {
    global $conn;
    $result = $conn->query("SELECT * FROM `groups` ORDER BY name ASC");
    $groups = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $groups[] = $row;
        }
    }
    return $groups;
}

/**
 * Returns the group ID for a specific user.
 */
function get_user_group_id($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT group_id FROM group_members WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res ? $res['group_id'] : null;
}

/**
 * Returns substeps needing action by the current user.
 * Action needed if:
 * - status = 'pending' (Needs 'mark as done')
 * - status = 'done' and done_by != current_user (Needs 'crosscheck')
 */
function get_pending_actions($user_id, $group_id) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT s.*, e.title as event_title, e.id as event_id
        FROM substeps s
        JOIN events e ON s.event_id = e.id
        WHERE e.group_id = ? AND e.status = 'open'
        AND (
            s.status = 'pending' 
            OR (s.status = 'done' AND s.done_by != ?)
        )
        ORDER BY e.created_at ASC, s.step_order ASC
    ");
    $stmt->bind_param("ii", $group_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $actions = [];
    while ($row = $result->fetch_assoc()) {
        $actions[] = $row;
    }
    return $actions;
}

/**
 * Returns all open events for a group with progress stats.
 */
function get_all_open_events_with_stats($group_id = null) {
    global $conn;
    
    $where = "WHERE e.status = 'open'";
    if ($group_id !== null) {
        $where .= " AND e.group_id = " . (int)$group_id;
    }
    
    $sql = "
        SELECT e.*, t.name as type_name, t.is_fixed,
               (SELECT COUNT(*) FROM substeps WHERE event_id = e.id) as total_steps,
               (SELECT COUNT(*) FROM substeps WHERE event_id = e.id AND status != 'pending') as completed_steps,
               (SELECT MAX(COALESCE(checked_at, done_at, e.created_at)) FROM substeps WHERE event_id = e.id) as last_activity,
               (
                   SELECT u.name FROM substeps s2 
                   JOIN users u ON u.id = COALESCE(s2.checked_by, s2.done_by)
                   WHERE s2.event_id = e.id 
                   ORDER BY COALESCE(s2.checked_at, s2.done_at, e.created_at) DESC LIMIT 1
               ) as last_actor
        FROM events e
        JOIN event_types t ON e.event_type_id = t.id
        $where
        ORDER BY e.is_important DESC, e.created_at ASC
    ";
    
    $result = $conn->query($sql);
    $events = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
    }
    return $events;
}

/**
 * Returns summary stats for the dashboard.
 */
function get_dashboard_stats($user_id, $group_id = null) {
    global $conn;
    $stats = ['open_events' => 0, 'pending_actions' => 0, 'overdue' => 0];
    
    // Open Events
    $q1 = "SELECT COUNT(*) as count FROM events WHERE status = 'open'";
    if ($group_id !== null) $q1 .= " AND group_id = " . (int)$group_id;
    $stats['open_events'] = $conn->query($q1)->fetch_assoc()['count'];
    
    // Pending Actions (Only for members)
    if ($group_id !== null) {
        $actions = get_pending_actions($user_id, $group_id);
        $stats['pending_actions'] = count($actions);
    }
    
    // Overdue (past due date)
    $q3 = "SELECT COUNT(*) as count FROM events WHERE status = 'open' AND due_date IS NOT NULL AND due_date < CURDATE()";
    if ($group_id !== null) $q3 .= " AND group_id = " . (int)$group_id;
    $stats['overdue'] = $conn->query($q3)->fetch_assoc()['count'];
    
    return $stats;
}
/**
 * Checks if all substeps for an event are crosschecked. 
 * If yes, closes the event.
 * @return bool True if event was closed, false otherwise.
 */
function check_and_close_event($event_id) {
    global $conn;
    
    // Check if any steps are NOT crosschecked
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM substeps WHERE event_id = ? AND status != 'crosschecked'");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $remaining = $stmt->get_result()->fetch_assoc()['count'];
    
    if ($remaining == 0) {
        $stmt_close = $conn->prepare("UPDATE events SET status = 'closed', closed_at = NOW() WHERE id = ?");
        $stmt_close->bind_param("i", $event_id);
        $stmt_close->execute();
        return true;
    }
    
    return false;
}

/**
 * Returns a consolidated timeline of all actions for an event.
 */
function get_event_timeline($event_id) {
    global $conn;
    $timeline = [];
    
    // 1. Creation event
    $stmt = $conn->prepare("SELECT created_at, source FROM events WHERE id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();
    $timeline[] = [
        'time' => $event['created_at'],
        'text' => "Event created via " . $event['source'],
        'type' => 'creation'
    ];
    
    // 2. Substep 'Done' events
    $stmt_done = $conn->prepare("
        SELECT s.done_at as time, u.name, s.title 
        FROM substeps s 
        JOIN users u ON s.done_by = u.id 
        WHERE s.event_id = ? AND s.done_at IS NOT NULL
    ");
    $stmt_done->bind_param("i", $event_id);
    $stmt_done->execute();
    $res_done = $stmt_done->get_result();
    while ($row = $res_done->fetch_assoc()) {
        $timeline[] = [
            'time' => $row['time'],
            'text' => $row['name'] . " marked '" . $row['title'] . "' as Done",
            'type' => 'done'
        ];
    }
    
    // 3. Substep 'Crosscheck' events
    $stmt_check = $conn->prepare("
        SELECT s.checked_at as time, u.name, s.title 
        FROM substeps s 
        JOIN users u ON s.checked_by = u.id 
        WHERE s.event_id = ? AND s.checked_at IS NOT NULL
    ");
    $stmt_check->bind_param("i", $event_id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    while ($row = $res_check->fetch_assoc()) {
        $timeline[] = [
            'time' => $row['time'],
            'text' => $row['name'] . " crosschecked '" . $row['title'] . "'",
            'type' => 'crosscheck'
        ];
    }
    
    // Sort timeline by time DESC
    usort($timeline, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    return $timeline;
}

/**
 * Returns a relative time string (e.g. 2 hours ago)
 */
function time_ago($timestamp) {
    if (!$timestamp) return "";
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return "just now";
    if ($diff < 3600) return round($diff / 60) . " mins ago";
    if ($diff < 86400) return round($diff / 3600) . " hours ago";
    return date("M j, g:i a", $time);
}
/**
 * Returns all closed events with search and filter capabilities.
 */
function get_closed_events($group_id = null, $search = '', $start_date = '', $end_date = '') {
    global $conn;
    
    $where = "WHERE e.status = 'closed'";
    if ($group_id !== null) {
        $where .= " AND e.group_id = " . (int)$group_id;
    }
    
    if (!empty($search)) {
        $search = $conn->real_escape_string($search);
        $where .= " AND (e.title LIKE '%$search%' OR t.name LIKE '%$search%')";
    }
    
    if (!empty($start_date)) {
        $start_date = $conn->real_escape_string($start_date);
        $where .= " AND e.created_at >= '$start_date 00:00:00'";
    }
    
    if (!empty($end_date)) {
        $end_date = $conn->real_escape_string($end_date);
        $where .= " AND e.created_at <= '$end_date 23:59:59'";
    }
    
    $sql = "
        SELECT e.*, t.name as type_name,
               TIMESTAMPDIFF(HOUR, e.created_at, e.closed_at) as duration_hours
        FROM events e
        JOIN event_types t ON e.event_type_id = t.id
        $where
        ORDER BY e.closed_at DESC
    ";
    
    $result = $conn->query($sql);
    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
    return $events;
}

/**
 * Automates creation of fixed events based on recurrence settings.
 * Designed to run DAILY.
 */
function run_fixed_event_automation() {
    global $conn;
    $today_day_of_month = (int)date('j');
    $today_day_of_week = (int)date('N'); // 1 (Mon) to 7 (Sun)
    $current_month = date('Y-m');
    $current_week = date('Y-W'); // Year and Week number
    $current_year = date('Y');
    
    $created_count = 0;
    
    // 1. Get all fixed event types
    $types = $conn->query("SELECT * FROM event_types WHERE is_fixed = 1");
    
    // 2. Get all groups
    $groups_res = $conn->query("SELECT id FROM `groups` WHERE id > 0");
    $groups = [];
    while ($g = $groups_res->fetch_assoc()) $groups[] = $g['id'];
    
    while ($type = $types->fetch_assoc()) {
        $should_create = false;
        $cycle_id = '';
        $title_suffix = '';

        if ($type['recurrence'] === 'monthly' && $type['auto_create_day'] == $today_day_of_month) {
            $should_create = true;
            $cycle_id = $current_month;
            $title_suffix = date('F Y');
        } elseif ($type['recurrence'] === 'weekly' && $type['auto_create_day'] == $today_day_of_week) {
            $should_create = true;
            $cycle_id = $current_week;
            $title_suffix = "Week " . date('W, Y');
        } elseif ($type['recurrence'] === 'yearly' && $type['auto_create_day'] == $today_day_of_month && date('n') == 1) { 
            // Simplified Yearly: Runs on Jan X
            $should_create = true;
            $cycle_id = $current_year;
            $title_suffix = $current_year;
        }

        if ($should_create) {
            foreach ($groups as $group_id) {
                // Check if already created for this cycle
                $stmt = $conn->prepare("SELECT id FROM fixed_event_log WHERE group_id = ? AND event_type_id = ? AND month_year = ?");
                $stmt->bind_param("iis", $group_id, $type['id'], $cycle_id);
                $stmt->execute();
                
                if ($stmt->get_result()->num_rows == 0) {
                    $title = $type['name'] . " - " . $title_suffix;
                    $event_id = create_event_with_substeps($type['id'], $group_id, $title, 'auto', ['cycle' => $cycle_id]);
                    
                    if ($event_id) {
                        $stmt_log = $conn->prepare("INSERT INTO fixed_event_log (event_id, group_id, event_type_id, month_year) VALUES (?, ?, ?, ?)");
                        $stmt_log->bind_param("iiis", $event_id, $group_id, $type['id'], $cycle_id);
                        $stmt_log->execute();
                        $created_count++;
                    }
                }
            }
        }
    }
    return $created_count;
}

