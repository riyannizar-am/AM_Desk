<?php
// /admin/create_event.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'])) {
        die("CSRF validation failed");
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $is_important = isset($_POST['is_important']) ? 1 : 0;
    $group_id = (int)$_POST['group_id'];

    if (!empty($title) && $group_id > 0) {
        // Ensure "Custom Event" type exists
        $res = $conn->query("SELECT id FROM event_types WHERE name = 'Custom Event'");
        if ($res && $res->num_rows > 0) {
            $type_id = $res->fetch_assoc()['id'];
        } else {
            $conn->query("INSERT INTO event_types (name, is_fixed) VALUES ('Custom Event', 0)");
            $type_id = $conn->insert_id;
        }

        // Store admin name in extra_data
        $extra_data = json_encode(['admin_name' => $_SESSION['name']]);

        // Insert into events table
        $stmt = $conn->prepare("INSERT INTO events (event_type_id, group_id, title, status, source, extra_data, description, due_date, is_important) VALUES (?, ?, ?, 'open', 'admin', ?, ?, ?, ?)");
        $stmt->bind_param("iissssi", $type_id, $group_id, $title, $extra_data, $description, $due_date, $is_important);
        
        if ($stmt->execute()) {
            $event_id = $stmt->insert_id;
            
            // Auto-add a default substep so the event is actionable by the group
            $step_title = "Complete Task";
            $stmt_sub = $conn->prepare("INSERT INTO substeps (event_id, step_order, title, description, status) VALUES (?, 1, ?, ?, 'pending')");
            $stmt_sub->bind_param("iss", $event_id, $step_title, $description);
            $stmt_sub->execute();

            $success = true;
            $message = "Custom event created successfully!";
            header("Location: ../event_detail.php?id=" . $event_id);
            exit;
        } else {
            $message = "Error creating event: " . $conn->error;
        }
    } else {
        $message = "Please provide a title and select a group.";
    }
}

$groups = get_groups();
$current_page = 'create_event.php';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-800">Create Custom Event</h1>
            <p class="text-sm text-slate-500">Create a special priority task directly from the admin panel.</p>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg <?= $success ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' ?>">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <form method="POST" action="create_event.php" class="p-6 space-y-6">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Event Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" required placeholder="e.g. Urgent Tax Filing" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-amber-500 focus:border-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Target Group <span class="text-red-500">*</span></label>
                    <select name="group_id" required class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-amber-500 focus:border-amber-500">
                        <option value="">-- Select Group --</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Description (Optional)</label>
                    <textarea name="description" rows="4" placeholder="Add any details or instructions here..." class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-amber-500 focus:border-amber-500"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Due Date (Optional)</label>
                    <input type="date" name="due_date" class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-amber-500 focus:border-amber-500">
                </div>

                <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg flex items-start">
                    <div class="flex items-center h-5">
                        <input id="is_important" name="is_important" type="checkbox" value="1" class="w-5 h-5 text-amber-600 bg-white border-amber-300 rounded focus:ring-amber-500">
                    </div>
                    <div class="ml-3 text-sm">
                        <label for="is_important" class="font-bold text-amber-800 cursor-pointer">Mark as Important (Priority)</label>
                        <p class="text-amber-600 mt-0.5">This event will bypass normal flow and appear at the very TOP of the dashboard for the selected group.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <a href="../dashboard.php" class="px-6 py-2 border border-slate-300 text-slate-700 font-bold rounded-lg mr-3 hover:bg-slate-50 transition-colors">Cancel</a>
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white px-6 py-2 font-bold rounded-lg shadow-sm transition-all">Create Event</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
