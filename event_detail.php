<?php
// /event_detail.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$is_admin = ($role === 'admin');

$event = get_event_with_substeps($event_id);
if (!$event) {
    die("Event not found");
}

$user_group_id = get_user_group_id($user_id);
$is_member = ($user_group_id == $event['group_id']);

// Decode extra data (JSON)
$extra_data = json_decode($event['extra_data'], true) ?? [];

// Calculate crosschecked progress
$total_steps = count($event['substeps']);
$crosschecked_steps = 0;
foreach ($event['substeps'] as $s) {
    if ($s['status'] === 'crosschecked') $crosschecked_steps++;
}
$progress_percent = $total_steps > 0 ? ($crosschecked_steps / $total_steps) * 100 : 0;

$timeline = get_event_timeline($event_id);

$current_page = 'events.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <!-- Header Section -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <nav class="flex mb-2" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3 text-xs text-slate-500">
                    <li><a href="dashboard.php" class="hover:text-amber-600">Dashboard</a></li>
                    <li><svg class="w-3 h-3 mx-1" fill="currentColor" viewBox="0 0 20 20"><path d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"></path></svg></li>
                    <li><a href="events.php" class="hover:text-amber-600">Events</a></li>
                    <li><svg class="w-3 h-3 mx-1" fill="currentColor" viewBox="0 0 20 20"><path d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"></path></svg></li>
                    <li class="text-slate-400">#<?= $event['id'] ?></li>
                </ol>
            </nav>
            <div class="flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <h1 class="text-3xl font-bold text-slate-800"><?= e($event['title']) ?></h1>
                        <span class="px-2 py-1 bg-amber-100 text-amber-700 text-[10px] font-bold rounded uppercase"><?= e($event['type_name']) ?></span>
                        <?php $extra = !empty($event['extra_data']) ? json_decode($event['extra_data'], true) : []; ?>
                        <?php if (isset($extra['admin_name'])): ?>
                            <span class="px-2 py-1 bg-amber-100 text-amber-700 text-[10px] font-bold rounded uppercase border border-amber-200">Created by: <?= e($extra['admin_name']) ?></span>
                        <?php else: ?>
                            <span class="px-2 py-1 bg-slate-100 text-slate-500 text-[10px] font-bold rounded uppercase">Source: <?= e($event['source']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-4 text-sm text-slate-500">
                        <span class="flex items-center"><svg class="w-4 h-4 mr-1 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg> Created <?= date('M j, Y', strtotime($event['created_at'])) ?></span>
                        
                        <div id="due-date-container" class="flex items-center">
                            <svg class="w-4 h-4 mr-1 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <?php if ($event['due_date']): ?>
                                <?php $is_overdue = strtotime($event['due_date']) < strtotime(date('Y-m-d')); ?>
                                <span class="font-bold <?= $is_overdue ? 'text-red-600' : 'text-slate-700' ?>">Due: <?= date('M j, Y', strtotime($event['due_date'])) ?></span>
                                <?php if ($is_overdue): ?>
                                    <span class="ml-2 px-1.5 py-0.5 bg-red-600 text-white text-[9px] font-bold rounded shadow-sm">OVERDUE</span>
                                <?php endif; ?>
                                <button onclick="openDueDateModal()" class="ml-2 text-[10px] text-amber-600 hover:underline">Change</button>
                            <?php else: ?>
                                <button onclick="openDueDateModal()" class="text-[10px] bg-slate-200 hover:bg-slate-300 px-2 py-0.5 rounded font-bold text-slate-600 transition-colors">SET DUE DATE</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button onclick="openEditEventModal()" class="bg-slate-800 text-white hover:bg-slate-900 px-4 py-2 rounded-lg text-sm font-bold transition-all flex items-center shadow-sm">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        Edit Event
                    </button>
                    <button onclick="deleteEvent()" class="bg-red-50 text-red-600 hover:bg-red-600 hover:text-white px-4 py-2 rounded-lg text-sm font-bold transition-all flex items-center border border-red-200 shadow-sm">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Delete Event
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php if ($is_admin): ?>
        <div class="mb-6 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg flex items-center shadow-sm">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-medium">Viewing as Admin — Read Only Mode</span>
        </div>
    <?php endif; ?>

    <?php if (!empty($event['description'])): ?>
        <div class="mb-6 bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <h3 class="font-bold text-sm text-slate-800 mb-2 flex items-center">
                <svg class="w-4 h-4 mr-2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                Description
            </h3>
            <p class="text-slate-600 text-sm whitespace-pre-line"><?= e($event['description']) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main Column: Substeps -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Progress Card -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-bold text-slate-700 uppercase tracking-wide">Completion Progress</span>
                    <span class="text-sm font-bold text-amber-600"><?= $crosschecked_steps ?> / <?= $total_steps ?> Steps Crosschecked</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                    <div id="main-progress-bar" class="bg-amber-500 h-full transition-all duration-500" style="width: <?= $progress_percent ?>%"></div>
                </div>
            </div>

            <!-- Substep Checklist -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                    <h3 class="font-bold text-slate-800">Action Checklist</h3>
                </div>
                <div class="divide-y divide-slate-100" id="substep-container">
                    <?php foreach ($event['substeps'] as $s): ?>
                        <div class="p-6 transition-colors substep-row <?= $s['status'] === 'crosschecked' ? 'bg-green-50/50' : '' ?>" id="row-<?= $s['id'] ?>">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex items-start">
                                    <div class="step-icon w-10 h-10 rounded-full flex items-center justify-center mr-4 flex-shrink-0 transition-all
                                        <?= $s['status'] === 'crosschecked' ? 'bg-green-500 text-white' : ($s['status'] === 'done' ? 'bg-blue-500 text-white' : 'bg-slate-200 text-slate-500') ?>">
                                        <?php if ($s['status'] === 'crosschecked'): ?>
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        <?php else: ?>
                                            <span class="font-bold"><?= $s['step_order'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-900 leading-tight <?= $s['status'] === 'crosschecked' ? 'line-through text-slate-400' : '' ?>"><?= e($s['title']) ?></h4>
                                        <p class="text-xs text-slate-500 mt-1"><?= e($s['description']) ?></p>
                                        
                                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[10px] uppercase font-bold tracking-tight">
                                            <?php if ($s['done_by']): ?>
                                                <span class="text-blue-600">Done by: <?= e($s['done_by_name']) ?> <span class="text-slate-400 normal-case font-normal ml-1"><?= time_ago($s['done_at']) ?></span></span>
                                            <?php endif; ?>
                                            <?php if ($s['checked_by']): ?>
                                                <span class="text-green-600">Verified by: <?= e($s['checked_by_name']) ?> <span class="text-slate-400 normal-case font-normal ml-1"><?= time_ago($s['checked_at']) ?></span></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 action-buttons">
                                    <?php if ($event['status'] === 'open' && !$is_admin && $is_member): ?>
                                        <?php if ($s['status'] === 'pending'): ?>
                                            <button onclick="handleAction(<?= $s['id'] ?>, 'done')" class="bg-amber-100 text-amber-700 hover:bg-amber-200 px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center">
                                                Mark as Done
                                            </button>
                                        <?php elseif ($s['status'] === 'done'): ?>
                                            <?php if ($s['done_by'] != $user_id): ?>
                                                <button onclick="handleAction(<?= $s['id'] ?>, 'crosscheck')" class="bg-blue-600 text-white hover:bg-blue-700 px-4 py-2 rounded-lg text-xs font-bold transition-all flex items-center shadow-sm">
                                                    Crosscheck ✔
                                                </button>
                                            <?php else: ?>
                                                <span class="text-[10px] font-bold text-slate-400 bg-slate-100 px-3 py-2 rounded-lg">Waiting for partner</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <span class="status-badge badge <?= $s['status'] === 'crosschecked' ? 'badge-crosschecked' : ($s['status'] === 'done' ? 'badge-done' : 'badge-pending') ?>">
                                        <?= strtoupper($s['status']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Congratulations Banner -->
            <div id="congrats-banner" class="<?= $event['status'] === 'closed' ? '' : 'hidden' ?> bg-amber-500 text-white p-6 rounded-xl shadow-lg border-2 border-amber-400 text-center flex flex-col items-center">
                <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h2 class="text-2xl font-bold italic tracking-tight">ALL STEPS COMPLETE!</h2>
                <p class="mt-1 font-medium opacity-90">This ticket has been officially CLOSED.</p>
            </div>
        </div>

        <!-- Sidebar: Info & Activity -->
        <div class="space-y-6">
            <!-- Webhook Extra Data -->
            <?php if (!empty($extra_data)): ?>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 bg-slate-800 text-white flex items-center">
                        <svg class="w-5 h-5 mr-3 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <h3 class="font-bold text-sm uppercase tracking-wider">
                            <?= isset($extra_data['admin_name']) ? 'Event Source' : 'Challan Details' ?>
                        </h3>
                    </div>
                    <div class="p-5 space-y-3">
                        <?php foreach ($extra_data as $key => $value): ?>
                            <?php if (!is_array($value)): ?>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase"><?= str_replace('_', ' ', $key) ?></label>
                                    <p class="text-sm font-bold text-slate-900"><?= e($value) ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Activity Log -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-center">
                    <svg class="w-4 h-4 mr-2 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="font-bold text-sm text-slate-700">Activity Log</h3>
                </div>
                <div class="p-5 space-y-4 max-h-[400px] overflow-y-auto" id="activity-log">
                    <?php foreach ($timeline as $t): ?>
                        <div class="relative pl-6 pb-4 last:pb-0">
                            <!-- Dot -->
                            <div class="absolute left-0 top-1.5 w-2 h-2 rounded-full bg-slate-300"></div>
                            <!-- Line -->
                            <div class="absolute left-[3px] top-4 w-[2px] h-full bg-slate-100 last:hidden"></div>
                            
                            <p class="text-xs text-slate-700 leading-relaxed"><?= e($t['text']) ?></p>
                            <p class="text-[10px] text-slate-400 mt-1"><?= time_ago($t['time']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const CSRF_TOKEN = '<?= $_SESSION['csrf_token'] ?>';
const BASE_URL = '<?= BASE_URL ?>';
const EVENT_ID = <?= $event_id ?>;

function handleAction(substepId, action) {
    if (!confirm(`Are you sure you want to mark this step as ${action}?`)) return;

    showLoading(true);
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('substep_id', substepId);
    formData.append('action', action);

    fetch(BASE_URL + '/api/update_substep.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        showLoading(false);
        if (data.success) {
            showToast(`Step successfully marked as ${action}!`, 'success');
            updateRowUI(substepId, data);
            if (data.was_closed) {
                showCompletionState();
                showToast(`Congratulations! Event has been closed.`, 'success');
            }
        } else {
            showToast(data.error || 'Something went wrong', 'error');
        }
    })
    .catch(error => {
        showLoading(false);
        console.error('Error:', error);
        showToast('Server error occurred', 'error');
    });
}

function updateRowUI(id, data) {
    const row = document.getElementById('row-' + id);
    const icon = row.querySelector('.step-icon');
    const badge = row.querySelector('.status-badge');
    const title = row.querySelector('h4');
    const buttons = row.querySelector('.action-buttons');
    
    // Update Icons & Badges
    if (data.new_status === 'done') {
        icon.className = 'step-icon w-10 h-10 rounded-full flex items-center justify-center mr-4 flex-shrink-0 bg-blue-500 text-white transition-all';
        badge.className = 'status-badge badge badge-done';
        badge.textContent = 'DONE';
        // Add "Done by" text
        const textContainer = row.querySelector('.mt-2');
        textContainer.innerHTML += `<span class="text-blue-600">Done by: ${data.user_name} <span class="text-slate-400 normal-case font-normal ml-1">just now</span></span>`;
        // Replace buttons with "Waiting for partner"
        buttons.innerHTML = `<span class="text-[10px] font-bold text-slate-400 bg-slate-100 px-3 py-2 rounded-lg">Waiting for partner</span> ${badge.outerHTML}`;
    } else if (data.new_status === 'crosschecked') {
        icon.className = 'step-icon w-10 h-10 rounded-full flex items-center justify-center mr-4 flex-shrink-0 bg-green-500 text-white transition-all';
        icon.innerHTML = `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>`;
        badge.className = 'status-badge badge badge-crosschecked';
        badge.textContent = 'CROSSCHECKED';
        title.classList.add('line-through', 'text-slate-400');
        row.classList.add('bg-green-50/50');
        // Add "Verified by" text
        const textContainer = row.querySelector('.mt-2');
        textContainer.innerHTML += `<span class="text-green-600">Verified by: ${data.user_name} <span class="text-slate-400 normal-case font-normal ml-1">just now</span></span>`;
        // Remove buttons
        buttons.innerHTML = badge.outerHTML;
    }
    
    // Update Progress Bar (re-calculating locally for speed)
    const total = document.querySelectorAll('.substep-row').length;
    const checked = document.querySelectorAll('.badge-crosschecked').length;
    const percent = (checked / total) * 100;
    document.getElementById('main-progress-bar').style.width = percent + '%';
    
    // Add to activity log (local simple append)
    const log = document.getElementById('activity-log');
    const newLog = document.createElement('div');
    newLog.className = 'relative pl-6 pb-4 last:pb-0';
    newLog.innerHTML = `
        <div class="absolute left-0 top-1.5 w-2 h-2 rounded-full bg-amber-500"></div>
        <div class="absolute left-[3px] top-4 w-[2px] h-full bg-slate-100"></div>
        <p class="text-xs text-slate-900 leading-relaxed font-bold">${data.user_name} ${data.new_status === 'done' ? 'marked a step as Done' : 'crosschecked a step'} — just now</p>
    `;
    log.insertBefore(newLog, log.firstChild);
}

function showCompletionState() {
    document.getElementById('congrats-banner').classList.remove('hidden');
    // Hide all action buttons on page
    document.querySelectorAll('.action-buttons button').forEach(b => b.remove());
}
function deleteEvent() {
    if (!confirm('Are you sure you want to delete this event? This cannot be undone.')) return;
    
    showLoading(true);
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('event_id', EVENT_ID);
    
    fetch(BASE_URL + '/api/delete_event.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showLoading(false);
        if (data.success) {
            window.location.href = 'events.php';
        } else {
            showToast(data.error || 'Delete failed', 'error');
        }
    });
}

function openDueDateModal() {
    document.getElementById('due-date-modal').classList.remove('hidden');
}

function closeDueDateModal() {
    document.getElementById('due-date-modal').classList.add('hidden');
}

function saveDueDate(e) {
    e.preventDefault();
    const date = document.getElementById('new_due_date').value;
    if (!date) return;
    
    showLoading(true);
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('event_id', EVENT_ID);
    formData.append('due_date', date);
    
    fetch(BASE_URL + '/api/set_due_date.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showLoading(false);
        if (data.success) {
            location.reload();
        } else {
            showToast(data.error || 'Failed to update date', 'error');
        }
    });
}
function openEditEventModal() {
    document.getElementById('edit-event-modal').classList.remove('hidden');
}

function closeEditEventModal() {
    document.getElementById('edit-event-modal').classList.add('hidden');
}

function saveEditEvent(e) {
    e.preventDefault();
    showLoading(true);
    
    const formData = new FormData(e.target);
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('event_id', EVENT_ID);
    
    fetch(BASE_URL + '/api/edit_event.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showLoading(false);
        if (data.success) {
            location.reload();
        } else {
            showToast(data.error || 'Failed to update event', 'error');
        }
    });
}
</script>

<!-- Due Date Modal -->
<div id="due-date-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="fixed inset-0 transition-opacity bg-slate-900/50 backdrop-blur-sm" onclick="closeDueDateModal()"></div>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <form onsubmit="saveDueDate(event)">
                <div class="bg-white px-6 py-6 border-b border-slate-200">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Set Event Due Date</h3>
                </div>
                <div class="px-6 py-6">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Select Date</label>
                    <input type="date" id="new_due_date" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                </div>
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeDueDateModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Save Due Date</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Event Modal -->
<div id="edit-event-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="fixed inset-0 transition-opacity bg-slate-900/50 backdrop-blur-sm" onclick="closeEditEventModal()"></div>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <form onsubmit="saveEditEvent(event)">
                <div class="bg-white px-6 py-6 border-b border-slate-200">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Edit Event</h3>
                </div>
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Event Title</label>
                        <input type="text" name="title" required value="<?= e($event['title']) ?>" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                        <textarea name="description" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm"><?= e($event['description'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Due Date</label>
                        <input type="date" name="due_date" value="<?= e($event['due_date'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    <div class="flex items-center mt-2">
                        <input type="checkbox" name="is_important" id="edit_is_important" <?= !empty($event['is_important']) ? 'checked' : '' ?> class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                        <label for="edit_is_important" class="ml-2 text-sm text-slate-700 font-medium">Mark as Priority Event</label>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeEditEventModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>


<?php include __DIR__ . '/includes/footer.php'; ?>
