<?php
// /admin/reset_log.php
require_once __DIR__ . '/../includes/config.php';
require_admin();

// Fetch log with user details
$log_query = $conn->query("
    SELECT l.reset_at, 
           u_target.name as target_name, u_target.username as target_username,
           u_admin.name as admin_name, u_admin.username as admin_username
    FROM password_reset_log l
    JOIN users u_target ON l.user_id = u_target.id
    JOIN users u_admin ON l.reset_by = u_admin.id
    ORDER BY l.reset_at DESC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-7xl mx-auto">
    
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Password Reset Log</h1>
        <p class="text-slate-500 mt-1 text-sm">Audit trail of all administrative password resets.</p>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 border-b border-slate-200 text-xs uppercase tracking-wider">
                        <th class="px-6 py-4 font-semibold">Date & Time</th>
                        <th class="px-6 py-4 font-semibold">User Reset</th>
                        <th class="px-6 py-4 font-semibold">Reset Performed By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($log_query->num_rows === 0): ?>
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-slate-500">
                            No password resets recorded yet.
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php while($log = $log_query->fetch_assoc()): ?>
                    <tr class="table-row-hover transition-colors">
                        <td class="px-6 py-4 text-sm font-medium text-slate-800">
                            <?= date('M j, Y h:i A', strtotime($log['reset_at'])) ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800"><?= e($log['target_name']) ?></div>
                            <div class="text-sm text-slate-500">@<?= e($log['target_username']) ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800"><?= e($log['admin_name']) ?></div>
                            <div class="text-sm text-slate-500">@<?= e($log['admin_username']) ?></div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</main>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
