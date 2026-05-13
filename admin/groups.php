<?php
// /admin/groups.php
require_once __DIR__ . '/../includes/config.php';
require_admin();

$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && verify_csrf($_POST['csrf_token'])) {
    
    // Create Group
    if ($_POST['action'] === 'create_group') {
        $name = trim($_POST['name']);
        $member1 = (int)$_POST['member1'];
        $member2 = (int)$_POST['member2'];
        
        if ($member1 === $member2) {
            $error = "A group must have two distinct members.";
        } else {
            // Check if either user is already in a group
            $stmt = $conn->prepare("SELECT user_id FROM group_members WHERE user_id IN (?, ?)");
            $stmt->bind_param("ii", $member1, $member2);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = "One or both selected members are already in an active group.";
            } else {
                $conn->begin_transaction();
                try {
                    // Create group
                    $stmt = $conn->prepare("INSERT INTO `groups` (name, created_by) VALUES (?, ?)");
                    $stmt->bind_param("si", $name, $_SESSION['user_id']);
                    $stmt->execute();
                    $group_id = $conn->insert_id;
                    
                    // Add members
                    $stmt_m = $conn->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
                    $stmt_m->bind_param("ii", $group_id, $member1);
                    $stmt_m->execute();
                    
                    $stmt_m->bind_param("ii", $group_id, $member2);
                    $stmt_m->execute();
                    
                    $conn->commit();
                    $success = "Group created successfully with both members.";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Error creating group.";
                }
            }
        }
    }

    // Delete Group
    if ($_POST['action'] === 'delete_group') {
        $id = (int)$_POST['group_id'];
        $stmt = $conn->prepare("DELETE FROM `groups` WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Group deleted successfully.";
        } else {
            $error = "Error deleting group.";
        }
    }
}

// Fetch all groups with members
$groups_query = $conn->query("
    SELECT g.id, g.name, g.created_at, 
           GROUP_CONCAT(u.name SEPARATOR ', ') as members
    FROM `groups` g
    LEFT JOIN group_members gm ON g.id = gm.group_id
    LEFT JOIN users u ON gm.user_id = u.id
    GROUP BY g.id
    ORDER BY g.id DESC
");

// Fetch active members not in any group for dropdowns
$available_members = $conn->query("
    SELECT id, name, username 
    FROM users 
    WHERE role = 'member' 
      AND is_active = 1 
      AND id NOT IN (SELECT user_id FROM group_members)
    ORDER BY name ASC
");
$members_array = [];
while ($m = $available_members->fetch_assoc()) {
    $members_array[] = $m;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-7xl mx-auto">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Group Management</h1>
            <p class="text-slate-500 mt-1 text-sm">Create and manage operational groups. Maximum 2 members per group.</p>
        </div>
        <button data-modal-target="create-group-modal" class="btn-primary px-4 py-2 rounded-md shadow-sm text-sm inline-flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            Create New Group
        </button>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md mb-6 alert-dismissible transition-opacity duration-300 flex items-start">
            <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <?= e($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-md mb-6 alert-dismissible transition-opacity duration-300 flex items-start">
            <svg class="w-5 h-5 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 border-b border-slate-200 text-xs uppercase tracking-wider">
                        <th class="px-6 py-4 font-semibold">Group Name</th>
                        <th class="px-6 py-4 font-semibold">Members</th>
                        <th class="px-6 py-4 font-semibold">Created Date</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if ($groups_query->num_rows === 0): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-slate-500">
                            No groups found. Create one to get started.
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php while($g = $groups_query->fetch_assoc()): ?>
                    <tr class="table-row-hover transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-800">
                            <?= e($g['name']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600">
                            <?= e($g['members'] ?: 'No members') ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500">
                            <?= date('M j, Y', strtotime($g['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            <form method="POST" class="inline-block" onsubmit="return confirm('Delete this group? Members will be unassigned.');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete_group">
                                <input type="hidden" name="group_id" value="<?= $g['id'] ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700 transition-colors text-sm font-medium">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Create Group Modal -->
<div id="create-group-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form method="POST" action="<?= BASE_URL ?>/admin/groups.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="create_group">
                
                <div class="bg-white px-6 py-6 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Create New Group</h3>
                    <button type="button" data-modal-close class="text-slate-400 hover:text-slate-500">
                        <span class="sr-only">Close</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="px-6 py-6 space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Group Name</label>
                        <input type="text" name="name" required placeholder="e.g. Alpha Team" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 text-blue-800 p-3 rounded-md text-sm flex items-start">
                        <svg class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Only active members who are not currently in a group are shown.
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Member 1</label>
                            <select name="member1" id="member1" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                                <option value="">Select Member</option>
                                <?php foreach($members_array as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Member 2</label>
                            <select name="member2" id="member2" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                                <option value="">Select Member</option>
                                <?php foreach($members_array as $m): ?>
                                    <option value="<?= $m['id'] ?>"><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" data-modal-close class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50 focus:outline-none">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Create Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mem1 = document.getElementById('member1');
    const mem2 = document.getElementById('member2');
    
    // Simple frontend validation to prevent selecting same user
    function checkDuplicate() {
        if (mem1.value && mem2.value && mem1.value === mem2.value) {
            alert('A group must have two distinct members.');
            mem2.value = '';
        }
    }
    
    mem1.addEventListener('change', checkDuplicate);
    mem2.addEventListener('change', checkDuplicate);
});
</script>

</main>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
