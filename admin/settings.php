<?php
// /admin/settings.php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
require_admin();

// Fetch logs (copied logic from old webhook_log.php)
$result = $conn->query("SELECT * FROM webhook_log ORDER BY received_at DESC LIMIT 50");
$logs = [];
while ($row = $result->fetch_assoc()) $logs[] = $row;

$current_page = 'settings.php';
$in_admin = true;
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<main class="flex-1 overflow-y-auto bg-slate-50 p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">System Settings</h1>
        <p class="text-sm text-slate-500">Configure global application behavior and audit logs.</p>
    </div>

    <!-- Tabs -->
    <div class="mb-6 border-b border-slate-200">
        <nav class="-mb-px flex space-x-8">
            <button class="border-amber-500 text-amber-600 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm">
                Webhook Logs
            </button>
            <button class="border-transparent text-slate-400 hover:text-slate-700 hover:border-slate-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm cursor-not-allowed">
                General Settings (Coming Soon)
            </button>
        </nav>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200">
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Received At</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider">Payload Preview</th>
                    <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-slate-500 italic">No webhook logs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4 text-sm text-slate-600 font-medium">
                                <?= date('M j, Y - g:i a', strtotime($log['received_at'])) ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded text-[10px] font-bold uppercase border <?= $log['status'] == 'success' ? 'bg-green-50 text-green-600 border-green-200' : 'bg-red-50 text-red-600 border-red-200' ?>">
                                    <?= $log['status'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs text-slate-400 truncate max-w-xs font-mono">
                                    <?= e(substr($log['payload'], 0, 100)) ?>...
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button onclick='viewPayload(<?= json_encode($log) ?>)' class="text-amber-600 hover:text-amber-800 font-bold text-sm">View Full</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Payload Modal -->
<div id="payload-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity bg-slate-900/50 backdrop-blur-sm" aria-hidden="true" onclick="closeModal()"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl w-full">
            <div class="bg-white px-6 py-6 border-b border-slate-200 flex justify-between items-center">
                <h3 class="text-lg leading-6 font-semibold text-slate-800">Webhook Transaction Details</h3>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-slate-50">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="px-6 py-6 grid grid-cols-2 gap-6 bg-slate-50">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Request Payload (Incoming)</label>
                    <pre id="modal-payload" class="bg-slate-900 text-green-400 p-4 rounded-lg text-xs overflow-auto h-[400px] font-mono shadow-inner"></pre>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Response (Outgoing)</label>
                    <pre id="modal-response" class="bg-slate-800 text-blue-300 p-4 rounded-lg text-xs overflow-auto h-[400px] font-mono shadow-inner"></pre>
                </div>
            </div>
            <div class="bg-white px-6 py-4 flex justify-end border-t border-slate-200">
                <button onclick="closeModal()" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-sm font-bold">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewPayload(log) {
    try {
        document.getElementById('modal-payload').textContent = JSON.stringify(JSON.parse(log.payload), null, 4);
    } catch(e) {
        document.getElementById('modal-payload').textContent = log.payload;
    }
    
    try {
        document.getElementById('modal-response').textContent = JSON.stringify(JSON.parse(log.response), null, 4);
    } catch(e) {
        document.getElementById('modal-response').textContent = log.response;
    }
    
    document.getElementById('payload-modal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('payload-modal').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
