<?php
// /admin/users.php
require_once __DIR__ . '/../includes/config.php';
require_admin();

$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && verify_csrf($_POST['csrf_token'])) {
    
    // Create User
    if ($_POST['action'] === 'create_user') {
        $name = trim($_POST['name']);
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $role = $_POST['role'] === 'admin' ? 'admin' : 'member';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $hashed_pw = password_hash(DEFAULT_PASSWORD, PASSWORD_BCRYPT);
        
        $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $username, $email, $hashed_pw, $role, $is_active);
        
        if ($stmt->execute()) {
            $success = "User created successfully. Default password: " . DEFAULT_PASSWORD;
        } else {
            if ($conn->errno == 1062) { // Duplicate entry
                $error = "Username already exists.";
            } else {
                $error = "Error creating user.";
            }
        }
    }

    // Update User
    if ($_POST['action'] === 'edit_user') {
        $id = (int)$_POST['user_id'];
        $name = trim($_POST['name']);
        $new_username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $role = $_POST['role'] === 'admin' ? 'admin' : 'member';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Prevent changing main admin riyan's role/status/username
        $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user && $user['username'] === 'riyan') {
            $new_username = 'riyan';
            $role = 'admin';
            $is_active = 1;
        }
        
        $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, email = ?, role = ?, is_active = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $name, $new_username, $email, $role, $is_active, $id);
        if ($stmt->execute()) {
            $success = "User updated successfully.";
        } else {
            if ($conn->errno == 1062) $error = "Username already exists.";
            else $error = "Error updating user.";
        }
    }

    // Reset Password
    if ($_POST['action'] === 'reset_password') {
        $id = (int)$_POST['user_id'];
        $hashed_pw = password_hash(DEFAULT_PASSWORD, PASSWORD_BCRYPT);
        
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_pw, $id);
            $stmt->execute();
            
            $stmt_log = $conn->prepare("INSERT INTO password_reset_log (user_id, reset_by) VALUES (?, ?)");
            $stmt_log->bind_param("ii", $id, $_SESSION['user_id']);
            $stmt_log->execute();
            
            $conn->commit();
            $success = "Password reset to default (" . DEFAULT_PASSWORD . ") successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error resetting password.";
        }
    }
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY id DESC");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="max-w-7xl mx-auto">
    
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">User Management</h1>
            <p class="text-slate-500 mt-1 text-sm">Manage system users, roles, and access.</p>
        </div>
        <button onclick="openCreateUserModal()" class="btn-primary px-4 py-2 rounded-md shadow-sm text-sm inline-flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Create New User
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
                        <th class="px-6 py-4 font-semibold">Name / Username</th>
                        <th class="px-6 py-4 font-semibold">Email</th>
                        <th class="px-6 py-4 font-semibold">Role</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold">Joined</th>
                        <th class="px-6 py-4 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php while($u = $users->fetch_assoc()): ?>
                    <tr class="table-row-hover transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800"><?= e($u['name']) ?></div>
                            <div class="text-sm text-slate-500">@<?= e($u['username']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600"><?= e($u['email']) ?></td>
                        <td class="px-6 py-4">
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge bg-purple-100 text-purple-700 border border-purple-200">Admin</span>
                            <?php else: ?>
                                <span class="badge bg-slate-100 text-slate-700 border border-slate-200">Member</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($u['is_active']): ?>
                                <span class="badge badge-crosschecked border border-green-200">Active</span>
                            <?php else: ?>
                                <span class="badge badge-pending border border-slate-200">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500">
                            <?= date('M j, Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4 text-right space-x-2">
                            <button class="text-amber-600 hover:text-amber-800 transition-colors text-sm font-medium" 
                                onclick="openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)">
                                Edit
                            </button>
                            <span class="text-slate-300">|</span>
                            <form method="POST" class="inline-block" onsubmit="return confirm('Reset password to default for <?= e($u['username']) ?>?');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="text-slate-500 hover:text-slate-800 transition-colors text-sm font-medium">Reset PW</button>
                            </form>
                            <?php if ($u['username'] === 'riyan'): ?>
                                <span class="text-slate-300 ml-2">|</span>
                                <svg class="w-4 h-4 inline-block text-slate-400 ml-1 cursor-not-allowed" title="System Admin cannot be deleted/deactivated" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Create User Modal -->
<div id="create-user-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form method="POST" action="<?= BASE_URL ?>/admin/users.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="create_user">
                
                <div class="bg-white px-6 py-6 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Create New User</h3>
                    <button type="button" onclick="closeCreateUserModal()" class="text-slate-400 hover:text-slate-500">
                        <span class="sr-only">Close</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="px-6 py-6 space-y-4">
                    <div class="bg-amber-50 border border-amber-200 text-amber-800 p-3 rounded-md text-sm flex items-start">
                        <svg class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Password will be automatically set to the system default.
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                            <input type="text" name="name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                            <input type="text" name="username" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                            <select name="role" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                                <option value="member">Member</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="is_active" checked class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                                <span class="ml-2 text-sm text-slate-700">Account Active</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeCreateUserModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50 focus:outline-none">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="edit-user-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form method="POST" action="<?= BASE_URL ?>/admin/users.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="bg-white px-6 py-6 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800">Edit User</h3>
                    <button type="button" onclick="closeEditUserModal()" class="text-slate-400 hover:text-slate-500">
                        <span class="sr-only">Close</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                        <input type="text" id="edit_username" name="username" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                        <input type="text" name="name" id="edit_name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" id="edit_email" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                            <select name="role" id="edit_role" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                                <option value="member">Member</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="is_active" id="edit_is_active" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                                <span class="ml-2 text-sm text-slate-700">Account Active</span>
                            </label>
                        </div>
                    </div>
                    
                    <div id="main_admin_warning" class="hidden text-xs text-red-500 italic mt-2">
                        * You cannot change the role or active status of the system administrator.
                    </div>
                </div>
                
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeEditUserModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50 focus:outline-none">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_name').value = user.name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_is_active').checked = user.is_active == 1;
    
    const roleSelect = document.getElementById('edit_role');
    const activeCheck = document.getElementById('edit_is_active');
    const warning = document.getElementById('main_admin_warning');
    
    if (user.username === 'riyan') {
        roleSelect.disabled = true;
        activeCheck.disabled = true;
        warning.classList.remove('hidden');
    } else {
        roleSelect.disabled = false;
        activeCheck.disabled = false;
        warning.classList.add('hidden');
    }
    
    // Manually trigger modal open
    const modal = document.getElementById('edit-user-modal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.querySelector('.modal-overlay').classList.remove('opacity-0');
        modal.querySelector('.modal-content').classList.remove('scale-95', 'opacity-0');
    }, 10);
}

function closeEditUserModal() {
    const modal = document.getElementById('edit-user-modal');
    modal.querySelector('.modal-overlay').classList.add('opacity-0');
    modal.querySelector('.modal-content').classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

function openCreateUserModal() {
    const modal = document.getElementById('create-user-modal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.querySelector('.modal-overlay').classList.remove('opacity-0');
        modal.querySelector('.modal-content').classList.remove('scale-95', 'opacity-0');
    }, 10);
}

function closeCreateUserModal() {
    const modal = document.getElementById('create-user-modal');
    modal.querySelector('.modal-overlay').classList.add('opacity-0');
    modal.querySelector('.modal-content').classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}
</script>

</main>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
