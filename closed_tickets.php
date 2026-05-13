<?php
// /closed_tickets.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');
$group_id = get_user_group_id($user_id);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $search = $_GET['search'] ?? '';
    $start = $_GET['start'] ?? '';
    $end = $_GET['end'] ?? '';
    
    $events = get_closed_events($is_admin ? null : $group_id, $search, $start, $end);
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="AM_Desk_Closed_Tickets_'.date('Y-m-d').'.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Title', 'Type', 'Source', 'Opened', 'Closed', 'Duration (Hours)', 'Group ID']);
    
    foreach ($events as $e) {
        fputcsv($output, [
            $e['id'], 
            $e['title'], 
            $e['type_name'], 
            $e['source'], 
            $e['created_at'], 
            $e['closed_at'], 
            $e['duration_hours'],
            $e['group_id']
        ]);
    }
    fclose($output);
    exit;
}

$search = $_GET['search'] ?? '';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

$closed_events = get_closed_events($is_admin ? null : $group_id, $search, $start, $end);

$current_page = 'closed_tickets.php';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Closed Tickets Archive</h1>
            <p class="text-sm text-slate-500">History of all completed and crosschecked events.</p>
        </div>
        <a href="?export=csv&search=<?=urlencode($search)?>&start=<?=urlencode($start)?>&end=<?=urlencode($end)?>" 
           class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-green-700 transition-all flex items-center w-fit">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            Export to CSV
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Search</label>
                <input type="text" name="search" value="<?=e($search)?>" placeholder="Title or Type..." 
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-amber-500 focus:border-amber-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">From Date</label>
                <input type="date" name="start" value="<?=e($start)?>" 
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-amber-500 focus:border-amber-500">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">To Date</label>
                <input type="date" name="end" value="<?=e($end)?>" 
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-amber-500 focus:border-amber-500">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-slate-900 transition-all">Filter</button>
                <a href="closed_tickets.php" class="p-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition-all">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Title</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Opened</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Closed</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Duration</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($closed_events)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                             <div class="flex flex-col items-center opacity-30">
                                <svg class="w-16 h-16 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <p class="text-lg font-bold">No closed tickets found.</p>
                             </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($closed_events as $e): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900"><?= e($e['title']) ?></div>
                                <div class="text-[10px] text-slate-400 mt-0.5 uppercase tracking-tighter">Source: <?= e($e['source']) ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="badge badge-crosschecked"><?= e($e['type_name']) ?></span>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">
                                <?= date('M j, Y', strtotime($e['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">
                                <?= date('M j, Y', strtotime($e['closed_at'])) ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center text-xs font-bold text-slate-700">
                                    <svg class="w-3.5 h-3.5 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <?= $e['duration_hours'] ?> hrs
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="event_detail.php?id=<?= $e['id'] ?>" class="text-amber-600 hover:text-amber-800 font-bold text-sm">View History</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
