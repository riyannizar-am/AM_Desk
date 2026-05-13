<?php
// /dashboard.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');
$group_id = get_user_group_id($user_id);

// Stats for summary bar
$stats = get_dashboard_stats($user_id, $is_admin ? null : $group_id);

// Column 1: Pending Actions (Members only)
$pending_actions = [];
if (!$is_admin && $group_id) {
    // FETCH PENDING ACTIONS (STRICT FLOW)
    // A substep is actionable ONLY IF:
    // 1. It is the FIRST step and is PENDING
    // 2. It is PENDING and the PREVIOUS step (step_order - 1) is CROSSCHECKED
    // 3. It is DONE but needs CROSSCHECK (done_by != current_user)
    $pending_sql = "
        SELECT e.id as event_id, e.title as event_title, e.due_date, e.created_at as event_created_at, e.is_important,
               s.id as substep_id, s.title as substep_title, s.status as substep_status, s.done_by,
               et.name as type_name
        FROM events e
        JOIN event_types et ON e.event_type_id = et.id
        JOIN substeps s ON e.id = s.event_id
        WHERE e.status = 'open'
        AND e.group_id = $group_id
        AND (
            -- Scenario A: Substep is PENDING
            (s.status = 'PENDING' AND (
                s.step_order = 1 
                OR EXISTS (
                    SELECT 1 FROM substeps s2 
                    WHERE s2.event_id = s.event_id 
                    AND s2.step_order = s.step_order - 1 
                    AND s2.status = 'CROSSCHECKED'
                )
            ))
            OR 
            -- Scenario B: Substep is DONE and needs CROSSCHECK from someone else
            (s.status = 'DONE' AND s.done_by != $user_id)
        )
        ORDER BY e.is_important DESC, e.created_at ASC
    ";
    $pending_res = $conn->query($pending_sql);
    $pending_actions = [];
    while ($row = $pending_res->fetch_assoc()) $pending_actions[] = $row;
}

// Column 2: All Open Events
$open_events = get_all_open_events_with_stats($is_admin ? null : $group_id);

$current_page = 'dashboard.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <!-- Admin Banner -->
    <?php if ($is_admin): ?>
        <div class="mb-6 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg flex items-center shadow-sm">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-medium">Viewing as Admin — Read Only Mode</span>
        </div>
    <?php endif; ?>

    <!-- Summary Bar -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Open Events</p>
            <p class="text-3xl font-bold text-slate-900 mt-1"><?= $stats['open_events'] ?></p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Need My Action</p>
            <p class="text-3xl font-bold text-amber-600 mt-1"><?= $stats['pending_actions'] ?></p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
            <p class="text-sm font-medium text-slate-500 uppercase tracking-wider">Overdue</p>
            <p class="text-3xl font-bold text-red-600 mt-1"><?= $stats['overdue'] ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Left Column: My Pending Actions -->
        <div>
            <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                <span class="w-2 h-6 bg-amber-500 rounded-full mr-3"></span>
                My Pending Actions
            </h2>
            
            <div class="space-y-4">
                <?php if (empty($pending_actions)): ?>
                    <div class="bg-white p-8 rounded-xl border border-dashed border-slate-300 text-center">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <p class="text-slate-500">No actions required right now. Good job!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pending_actions as $action): 
                        $is_overdue = ($action['due_date'] && strtotime($action['due_date']) < strtotime(date('Y-m-d')));
                    ?>
                        <a href="event_detail.php?id=<?= $action['event_id'] ?>" 
                           class="block p-4 bg-white rounded-xl border <?= $is_overdue ? 'border-red-500 bg-red-50 shadow-red-50' : 'border-slate-200 hover:border-amber-400' ?> shadow-sm transition-all group">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"><?= e($action['type_name']) ?></span>
                                <div class="flex space-x-2">
                                    <?php if ($action['is_important']): ?>
                                        <span class="px-2 py-0.5 bg-red-100 text-red-700 text-[9px] font-bold rounded border border-red-200">🔥 PRIORITY</span>
                                    <?php endif; ?>
                                    <?php if ($is_overdue): ?>
                                        <span class="px-2 py-0.5 bg-red-600 text-white text-[9px] font-bold rounded shadow-sm animate-pulse">⚠️ OVERDUE</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <h4 class="font-bold text-slate-800 group-hover:text-amber-600 transition-colors mb-1"><?= e($action['event_title']) ?></h4>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-bold rounded">NEXT: <?= e($action['substep_title']) ?></span>
                                <?php if ($action['substep_status'] === 'DONE'): ?>
                                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-[10px] font-bold rounded">Needs Crosscheck</span>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-between items-center text-[10px]">
                                <span class="text-slate-500">Opened <?= date('M j', strtotime($action['event_created_at'])) ?></span>
                                <?php if ($action['due_date']): ?>
                                    <span class="font-bold <?= $is_overdue ? 'text-red-600' : 'text-slate-700' ?>">Due: <?= date('M j', strtotime($action['due_date'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: All Open Events -->
        <div>
            <h2 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                <span class="w-2 h-6 bg-slate-800 rounded-full mr-3"></span>
                All Open Events
            </h2>

            <div class="space-y-4">
                <?php if (empty($open_events)): ?>
                    <div class="bg-white p-8 rounded-xl border border-dashed border-slate-300 text-center">
                        <p class="text-slate-500">No open events found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($open_events as $event): ?>
                        <a href="event_detail.php?id=<?= $event['id'] ?>" class="block bg-white p-5 rounded-xl shadow-sm border border-slate-200 hover:shadow-md transition-all">
                            <div class="flex justify-between items-start mb-3">
                                <span class="badge <?= $event['is_fixed'] ? 'badge-done' : 'badge-pending' ?>"><?= e($event['type_name']) ?></span>
                                <span class="text-xs font-medium text-slate-400"><?= date('M j', strtotime($event['created_at'])) ?></span>
                            </div>
                            <h3 class="font-bold text-slate-900 mb-3"><?= e($event['title']) ?></h3>
                            
                            <!-- Progress Bar -->
                            <?php $progress = $event['total_steps'] > 0 ? ($event['completed_steps'] / $event['total_steps']) * 100 : 0; ?>
                            <div class="mb-4">
                                <div class="flex justify-between text-[10px] font-bold text-slate-500 uppercase mb-1">
                                    <span>Progress</span>
                                    <span><?= $event['completed_steps'] ?>/<?= $event['total_steps'] ?> Steps</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5">
                                    <div class="bg-amber-500 h-1.5 rounded-full" style="width: <?= $progress ?>%"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs border-t border-slate-100 pt-3">
                                <div class="flex items-center text-slate-500">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <?php $activity_time = $event['last_activity'] ?? $event['created_at']; ?>
                                    Last activity: <?= date('g:i a', strtotime($activity_time)) ?>
                                </div>
                                <?php 
                                    $actor = $event['last_actor'];
                                    if (!$actor) {
                                        $extra = !empty($event['extra_data']) ? json_decode($event['extra_data'], true) : [];
                                        $actor = isset($extra['admin_name']) ? $extra['admin_name'] : 'System';
                                    }
                                ?>
                                <div class="text-slate-700 font-medium">
                                    By: <?= e($actor) ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

</div> <!-- End flex-col -->
</div> <!-- End h-screen -->

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
