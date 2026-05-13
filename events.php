<?php
// /events.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');
$group_id = get_user_group_id($user_id);

// Handle Event Creation
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_event' && !$is_admin) {
    if (!verify_csrf($_POST['csrf_token'])) {
        die("CSRF validation failed");
    }

    $type_id = (int)$_POST['event_type_id'];
    $title = trim($_POST['title']);
    $notes = trim($_POST['notes']);
    
    if ($type_id > 0 && !empty($title)) {
        $event_id = create_event_with_substeps($type_id, $group_id, $title, 'manual', ['notes' => $notes]);
        if ($event_id) {
            header("Location: event_detail.php?id=" . $event_id);
            exit;
        } else {
            $message = "Error creating event.";
        }
    } else {
        $message = "Please fill in all required fields.";
    }
}

// Filters
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$all_events = get_all_open_events_with_stats($is_admin ? null : $group_id);

// Apply PHP filtering for simplicity in this phase
$filtered_events = [];
foreach ($all_events as $e) {
    if ($filter === 'fixed' && !$e['is_fixed']) continue;
    if ($filter === 'variable' && $e['is_fixed']) continue;
    // 'need_action' filter would require cross-checking with pending actions
    if ($filter === 'need_action') {
        $actions = get_pending_actions($user_id, $group_id);
        $event_ids_needing_action = array_column($actions, 'event_id');
        if (!in_array($e['id'], $event_ids_needing_action)) continue;
    }
    $filtered_events[] = $e;
}

$event_types = get_event_types();

$current_page = 'events.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Open Events</h1>
            <p class="text-sm text-slate-500">Track and manage your group's active tasks.</p>
        </div>
        <?php if (!$is_admin): ?>
            <button onclick="openCreateModal()" class="btn-primary px-4 py-2 rounded-lg font-medium shadow-sm flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Create New Event
            </button>
        <?php endif; ?>
    </div>

    <!-- Filter Tabs -->
    <div class="flex space-x-1 mb-6 bg-slate-200/50 p-1 rounded-lg w-fit">
        <a href="?filter=all" class="px-4 py-1.5 rounded-md text-sm font-medium transition-all <?= $filter == 'all' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">All</a>
        <a href="?filter=fixed" class="px-4 py-1.5 rounded-md text-sm font-medium transition-all <?= $filter == 'fixed' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">Fixed Events</a>
        <a href="?filter=variable" class="px-4 py-1.5 rounded-md text-sm font-medium transition-all <?= $filter == 'variable' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">Variable Events</a>
        <?php if (!$is_admin): ?>
            <a href="?filter=need_action" class="px-4 py-1.5 rounded-md text-sm font-medium transition-all <?= $filter == 'need_action' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">Need My Action</a>
        <?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="mb-6 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Event Name</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Source</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Created</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Due Date</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Progress</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($filtered_events)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-500 italic">No events found matching your filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filtered_events as $event): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900">
                                    <?= e($event['title']) ?>
                                    <?php if ($event['is_important']): ?>
                                        <span class="ml-2 px-1.5 py-0.5 bg-red-100 text-red-700 text-[9px] font-bold rounded border border-red-200">🔥 PRIORITY</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($is_admin): ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Group: <?= e($event['group_id']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="badge <?= $event['is_fixed'] ? 'badge-done' : 'badge-pending' ?>"><?= e($event['type_name']) ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-xs font-medium px-2 py-1 rounded bg-slate-100 text-slate-600 border border-slate-200 uppercase"><?= e($event['source']) ?></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">
                                <?= date('M j, Y', strtotime($event['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4 text-sm">
                                <?php if ($event['due_date']): ?>
                                    <?php $is_overdue = strtotime($event['due_date']) < strtotime(date('Y-m-d')); ?>
                                    <span class="<?= $is_overdue ? 'text-red-600 font-bold' : 'text-slate-600 font-medium' ?>">
                                        <?= date('M j, Y', strtotime($event['due_date'])) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php $progress = $event['total_steps'] > 0 ? ($event['completed_steps'] / $event['total_steps']) * 100 : 0; ?>
                                <div class="flex items-center space-x-3">
                                    <div class="flex-1 w-24 bg-slate-100 rounded-full h-1.5">
                                        <div class="bg-amber-500 h-1.5 rounded-full" style="width: <?= $progress ?>%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-slate-700"><?= $event['completed_steps'] ?>/<?= $event['total_steps'] ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="event_detail.php?id=<?= $event['id'] ?>" class="text-amber-600 hover:text-amber-800 font-bold text-sm">View Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Create Event Modal -->
<div id="create-event-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form method="POST" action="events.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="create_event">
                
                <div class="bg-white px-6 py-6 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Create New Event</h3>
                    <button type="button" onclick="closeCreateModal()" class="text-slate-400 hover:text-slate-500">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Event Type</label>
                        <select name="event_type_id" id="event_type_id" required onchange="fetchPreview(this.value)"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                            <option value="">-- Select Type --</option>
                            <?php foreach ($event_types as $type): ?>
                                <option value="<?= $type['id'] ?>"><?= e($type['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Event Title</label>
                        <input type="text" name="title" required placeholder="e.g. October Payroll, Conference XYZ"
                            class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Notes (Optional)</label>
                        <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm"></textarea>
                    </div>

                    <!-- Substep Preview Area -->
                    <div id="preview-area" class="mt-4 hidden">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Auto-Created Substeps</p>
                        <div id="substep-list" class="bg-slate-50 rounded-lg border border-slate-200 p-3 space-y-2">
                            <!-- JS populated -->
                        </div>
                        <div id="warning-no-template" class="hidden mt-2 p-3 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg text-xs flex items-start">
                             <svg class="w-4 h-4 mr-2 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                             No substeps template found. Event will be created with no substeps.
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeCreateModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Create Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

</div> <!-- End flex-col -->
</div> <!-- End h-screen -->

<script>
function openCreateModal() {
    const modal = document.getElementById('create-event-modal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.querySelector('.modal-overlay').classList.remove('opacity-0');
        modal.querySelector('.modal-content').classList.remove('scale-95', 'opacity-0');
    }, 10);
}

function closeCreateModal() {
    const modal = document.getElementById('create-event-modal');
    modal.querySelector('.modal-overlay').classList.add('opacity-0');
    modal.querySelector('.modal-content').classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

function fetchPreview(typeId) {
    const previewArea = document.getElementById('preview-area');
    const substepList = document.getElementById('substep-list');
    const warning = document.getElementById('warning-no-template');

    if (!typeId) {
        previewArea.classList.add('hidden');
        return;
    }

    previewArea.classList.remove('hidden');
    substepList.innerHTML = '<p class="text-xs text-slate-400 italic">Loading preview...</p>';
    warning.classList.add('hidden');

    fetch('<?= BASE_URL ?>/api/get_substep_preview.php?type_id=' + typeId)
        .then(response => response.json())
        .then(data => {
            substepList.innerHTML = '';
            if (data.substeps && data.substeps.length > 0) {
                data.substeps.forEach(s => {
                    const div = document.createElement('div');
                    div.className = 'flex items-center text-xs text-slate-700';
                    div.innerHTML = `<span class="w-5 h-5 flex items-center justify-center bg-slate-200 rounded-full mr-2 text-[10px] font-bold">${s.step_order}</span> ${s.title}`;
                    substepList.appendChild(div);
                });
            } else {
                substepList.innerHTML = '';
                warning.classList.remove('hidden');
            }
        });
}
</script>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
