<?php
// /templates.php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$event_types = get_event_types();
$current_page = 'templates.php';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="flex-1 overflow-hidden bg-slate-50 flex flex-col">
    <div class="p-6 border-b border-slate-200 bg-white flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Event Templates</h1>
            <p class="text-sm text-slate-500">Define the standard steps for each business process.</p>
        </div>
        <button onclick="openTypeModal()" class="btn-primary px-4 py-2 rounded-lg font-medium shadow-sm flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add New Type
        </button>
    </div>

    <div class="flex-1 flex overflow-hidden">
        <!-- Left Panel: Event Types -->
        <div class="w-1/3 border-r border-slate-200 bg-white overflow-y-auto">
            <div class="divide-y divide-slate-100" id="type-list">
                <?php foreach ($event_types as $type): ?>
                    <div class="type-item w-full flex items-center hover:bg-slate-50 transition-colors group border-b border-slate-100 last:border-0" data-id="<?= $type['id'] ?>">
                        <button onclick="loadTemplate(<?= $type['id'] ?>, '<?= e($type['name']) ?>')" 
                            class="flex-1 text-left p-4">
                            <p class="font-bold text-slate-800"><?= e($type['name']) ?></p>
                            <span class="text-[10px] uppercase font-bold <?= $type['is_fixed'] ? 'text-blue-600' : 'text-amber-600' ?>">
                                <?= $type['is_fixed'] ? 'Fixed' : 'Variable' ?> <?= $type['recurrence'] ? '('.$type['recurrence'].')' : '' ?>
                            </span>
                        </button>
                        <div class="flex opacity-0 group-hover:opacity-100 transition-all">
                            <button onclick="openTypeModal(<?= htmlspecialchars(json_encode($type), ENT_QUOTES, 'UTF-8') ?>)" class="p-4 text-slate-300 hover:text-blue-600" title="Edit Template">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            </button>
                            <button onclick="deleteType(<?= $type['id'] ?>)" class="p-4 text-slate-300 hover:text-red-600" title="Delete Template">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right Panel: Substep Editor -->
        <div class="flex-1 bg-slate-50 overflow-y-auto p-8">
            <div id="editor-placeholder" class="h-full flex flex-col items-center justify-center text-slate-400">
                <svg class="w-16 h-16 mb-4 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                <p>Select an event type from the left to edit its substeps.</p>
            </div>

            <div id="step-editor" class="hidden">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h2 id="current-type-name" class="text-xl font-bold text-slate-900">Event Name</h2>
                        <div class="mt-2 p-3 bg-blue-50 border border-blue-100 rounded-lg text-[10px] text-blue-700 font-medium max-w-md italic">
                            "Changes to templates immediately apply to all existing open events using this template."
                        </div>
                    </div>
                    <button onclick="openStepModal()" class="bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-sm hover:bg-slate-900 transition-all flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                        Add Step
                    </button>
                </div>

                <div class="space-y-4" id="steps-container">
                    <!-- Loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add Event Type Modal -->
<div id="type-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form onsubmit="saveType(event)">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" id="edit_type_id" name="type_id" value="">
                <div class="bg-white px-6 py-6 border-b border-slate-200">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800" id="type-modal-title">Add New Event Type</h3>
                </div>
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Event Type Name</label>
                        <input type="text" name="name" id="type_name" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    <div class="flex items-center space-x-6">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="is_fixed" id="type_is_fixed" onchange="toggleFixedSettings()" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                            <span class="ml-2 text-sm text-slate-700">Is Fixed Process?</span>
                        </label>
                    </div>
                    
                    <div id="fixed-settings" class="hidden space-y-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Recurrence</label>
                            <select name="recurrence" id="type_recurrence" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                                <option value="weekly">Weekly</option>
                                <option value="monthly" selected>Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Auto-Create On (Day/Date)</label>
                            <input type="number" name="auto_create_day" id="type_auto_create_day" min="1" max="31" placeholder="e.g. 1 for 1st of month" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                            <p class="text-[10px] text-slate-400 mt-1">For Weekly: 1=Mon, 7=Sun. For Monthly: 1-31.</p>
                        </div>
                        <div class="pt-2 border-t border-slate-100">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Default Due Days</label>
                            <input type="number" name="default_due_days" id="type_default_due_days" min="0" placeholder="e.g. 3" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                            <p class="text-[10px] text-slate-400 mt-1">Number of days after auto-creation to set as due date.</p>
                        </div>
                    </div>

                    <div id="variable-settings" class="space-y-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Default Due Date</label>
                            <input type="date" name="default_due_date" id="type_default_due_date" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                            <p class="text-[10px] text-slate-400 mt-1">Target completion date for all events created from this template.</p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeTypeModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Save Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add/Edit Substep Modal -->
<div id="step-modal" class="modal hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <div class="modal-overlay fixed inset-0 transition-opacity opacity-0 bg-slate-900/50 backdrop-blur-sm" aria-hidden="true"></div>
        <div class="modal-content inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full scale-95 opacity-0">
            <form onsubmit="saveStep(event)">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" id="edit_step_id" name="step_id" value="">
                <div class="bg-white px-6 py-6 border-b border-slate-200">
                    <h3 class="text-lg leading-6 font-semibold text-slate-800" id="step-modal-title">Add Substep</h3>
                </div>
                <div class="px-6 py-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Step Title</label>
                        <input type="text" id="edit_step_title" name="title" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Description</label>
                        <textarea id="edit_step_desc" name="description" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-amber-500 focus:border-amber-500 sm:text-sm"></textarea>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-4 flex justify-end space-x-3 border-t border-slate-200">
                    <button type="button" onclick="closeStepModal()" class="px-4 py-2 border border-slate-300 shadow-sm text-sm font-medium rounded-md text-slate-700 bg-white hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="btn-primary px-4 py-2 text-sm font-medium rounded-md shadow-sm">Save Step</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentTypeId = null;
const CSRF_TOKEN = '<?= $_SESSION['csrf_token'] ?>';
const API_URL = '<?= BASE_URL ?>/api/templates.php';

function toggleFixedSettings() {
    const isFixed = document.getElementById('type_is_fixed').checked;
    document.getElementById('fixed-settings').classList.toggle('hidden', !isFixed);
    document.getElementById('variable-settings').classList.toggle('hidden', isFixed);
}

function openTypeModal(type = null) {
    document.getElementById('edit_type_id').value = type ? type.id : '';
    document.getElementById('type_name').value = type ? type.name : '';
    document.getElementById('type_is_fixed').checked = type ? (type.is_fixed == 1) : false;
    document.getElementById('type_recurrence').value = type && type.recurrence ? type.recurrence : 'monthly';
    document.getElementById('type_auto_create_day').value = type && type.auto_create_day ? type.auto_create_day : '';
    document.getElementById('type_default_due_days').value = type && type.default_due_days !== null ? type.default_due_days : '';
    document.getElementById('type_default_due_date').value = type && type.default_due_date ? type.default_due_date : '';
    
    document.getElementById('type-modal-title').textContent = type ? 'Edit Event Type' : 'Add New Event Type';
    toggleFixedSettings();

    document.getElementById('type-modal').classList.remove('hidden');
    setTimeout(() => {
        document.getElementById('type-modal').querySelector('.modal-overlay').classList.remove('opacity-0');
        document.getElementById('type-modal').querySelector('.modal-content').classList.remove('scale-95', 'opacity-0');
    }, 10);
}

function closeTypeModal() {
    document.getElementById('type-modal').classList.add('hidden');
}

function openStepModal(step = null) {
    document.getElementById('edit_step_id').value = step ? step.id : '';
    document.getElementById('edit_step_title').value = step ? step.title : '';
    document.getElementById('edit_step_desc').value = step ? step.description : '';
    document.getElementById('step-modal-title').textContent = step ? 'Edit Substep' : 'Add Substep';
    
    document.getElementById('step-modal').classList.remove('hidden');
    setTimeout(() => {
        document.getElementById('step-modal').querySelector('.modal-overlay').classList.remove('opacity-0');
        document.getElementById('step-modal').querySelector('.modal-content').classList.remove('scale-95', 'opacity-0');
    }, 10);
}

function closeStepModal() {
    document.getElementById('step-modal').classList.add('hidden');
}

function loadTemplate(id, name) {
    currentTypeId = id;
    document.getElementById('editor-placeholder').classList.add('hidden');
    document.getElementById('step-editor').classList.remove('hidden');
    document.getElementById('current-type-name').textContent = name;
    
    // Highlight active type
    document.querySelectorAll('.type-item').forEach(el => el.classList.remove('bg-amber-50', 'border-r-4', 'border-amber-500'));
    document.querySelector(`.type-item[data-id="${id}"]`).classList.add('bg-amber-50', 'border-r-4', 'border-amber-500');

    fetch(`${API_URL}?action=get_steps&type_id=${id}`)
        .then(res => res.text())
        .then(text => {
            try {
                const data = JSON.parse(text);
                const container = document.getElementById('steps-container');
                container.innerHTML = '';
                
                if (!data.steps || data.steps.length === 0) {
                    container.innerHTML = '<div class="p-4 text-center text-slate-500">No substeps found for this template.</div>';
                    return;
                }
                
                data.steps.forEach((step, index) => {
                    const div = document.createElement('div');
                    div.className = 'bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between group';
                    div.innerHTML = `
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-slate-100 text-slate-500 rounded-full flex items-center justify-center font-bold text-xs mr-4">${step.step_order}</div>
                            <div>
                                <h4 class="font-bold text-slate-800">${step.title}</h4>
                                <p class="text-xs text-slate-500">${step.description}</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button onclick='moveStep(${step.id}, "up")' class="p-2 text-slate-400 hover:text-amber-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg></button>
                            <button onclick='moveStep(${step.id}, "down")' class="p-2 text-slate-400 hover:text-amber-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg></button>
                            <button onclick='openStepModal(${JSON.stringify(step).replace(/'/g, "&apos;")})' class="p-2 text-slate-400 hover:text-blue-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg></button>
                            <button onclick="deleteStep(${step.id})" class="p-2 text-slate-400 hover:text-red-600"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                        </div>
                    `;
                    container.appendChild(div);
                });
            } catch (e) {
                console.error("API Error Response:", text);
                const container = document.getElementById('steps-container');
                container.innerHTML = `
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 text-red-700 overflow-auto max-h-96 font-mono text-xs whitespace-pre-wrap">
                        <h3 class="font-bold mb-2">API Server Error Debug Mode</h3>
                        <p class="mb-2">Raw response from server:</p>
                        <pre class="bg-red-100/50 p-3 rounded border border-red-200">${text || '[Empty Response]'}</pre>
                    </div>
                `;
                showToast("API returned invalid JSON. See right panel.", "error");
            }
        })
        .catch(err => {
            console.error("Fetch failed:", err);
            const container = document.getElementById('steps-container');
            container.innerHTML = `<div class="p-4 text-center text-red-500 font-bold">Network Error: ${err.message}</div>`;
            showToast("Network Error", "error");
        });
}

function saveType(e) {
    e.preventDefault();
    showLoading(true);
    const formData = new FormData(e.target);
    formData.append('action', 'save_type'); // We'll change add_type to save_type in API
    
    fetch(API_URL, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showLoading(false);
            if (data.success) {
                showToast('Event type saved successfully!', 'success');
                setTimeout(() => location.reload(), 1000);
            } else showToast(data.error, 'error');
        });
}

function saveStep(e) {
    e.preventDefault();
    showLoading(true);
    const formData = new FormData(e.target);
    formData.append('action', 'save_step');
    formData.append('type_id', currentTypeId);
    
    fetch(API_URL, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showLoading(false);
            if (data.success) {
                closeStepModal();
                showToast('Step saved successfully!', 'success');
                loadTemplate(currentTypeId, document.getElementById('current-type-name').textContent);
            } else showToast(data.error, 'error');
        });
}

function deleteStep(id) {
    if (!confirm('Are you sure you want to delete this step?')) return;
    showLoading(true);
    const formData = new FormData();
    formData.append('action', 'delete_step');
    formData.append('step_id', id);
    formData.append('csrf_token', CSRF_TOKEN);
    
    fetch(API_URL, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showLoading(false);
            if (data.success) {
                showToast('Step deleted.', 'success');
                loadTemplate(currentTypeId, document.getElementById('current-type-name').textContent);
            }
        });
}

function moveStep(id, dir) {
    showLoading(true);
    const formData = new FormData();
    formData.append('action', 'reorder_step');
    formData.append('step_id', id);
    formData.append('direction', dir);
    formData.append('csrf_token', CSRF_TOKEN);
    
    fetch(API_URL, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showLoading(false);
            if (data.success) {
                loadTemplate(currentTypeId, document.getElementById('current-type-name').textContent);
            } else showToast(data.error, 'error');
        });
}
function deleteType(id) {
    if (!confirm('Are you sure you want to delete this template and all its steps? This cannot be undone.')) return;
    showLoading(true);
    const formData = new FormData();
    formData.append('action', 'delete_type');
    formData.append('type_id', id);
    formData.append('csrf_token', CSRF_TOKEN);
    
    fetch(API_URL, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            showLoading(false);
            if (data.success) {
                showToast('Template deleted.', 'success');
                setTimeout(() => location.reload(), 1000);
            } else showToast(data.error, 'error');
        });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
