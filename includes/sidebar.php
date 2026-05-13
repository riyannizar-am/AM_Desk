<?php
// /includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$in_admin = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;
?>
<!-- Sidebar -->
<aside class="w-64 h-full flex flex-col bg-slate-900 shadow-xl z-20 flex-shrink-0 border-r border-slate-800">
    <!-- Logo Area -->
    <div class="h-16 flex items-center px-6 border-b border-slate-700/50">
        <span class="text-xl font-bold text-white tracking-wide">AM<span class="text-amber-500"> Desk</span></span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3 px-2">Main</div>
        
        <a href="<?= BASE_URL ?>/dashboard.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'dashboard.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m0 0l7 7 7 7M19 10v10a1 1 0 001 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            Dashboard
        </a>

        <a href="<?= BASE_URL ?>/events.php" class="flex items-center justify-between px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'events.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            <span class="flex items-center">
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                Open Events
            </span>
            <span id="pending-badge" class="hidden bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">0</span>
        </a>

        <a href="<?= BASE_URL ?>/closed_tickets.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'closed_tickets.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            Closed Tickets
        </a>

        <a href="<?= BASE_URL ?>/templates.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'templates.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            Templates
        </a>

        <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="mt-8 mb-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Admin Panel</div>
            <a href="<?= BASE_URL ?>/admin/create_event.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'create_event.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                <svg class="w-5 h-5 mr-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Custom Event
            </a>
            <a href="<?= BASE_URL ?>/admin/users.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'users.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                <svg class="w-5 h-5 mr-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Manage Users
            </a>
            <a href="<?= BASE_URL ?>/admin/groups.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'groups.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                <svg class="w-5 h-5 mr-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                Manage Groups
            </a>
            <a href="<?= BASE_URL ?>/admin/settings.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium <?= ($current_page == 'settings.php') ? 'active text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                <svg class="w-5 h-5 mr-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                System Settings
            </a>
        <?php endif; ?>
    </nav>

    <!-- User Section -->
    <div class="p-4 border-t border-slate-800">
        <div class="flex items-center space-x-3 mb-4">
            <div class="w-8 h-8 rounded-full bg-amber-500 flex items-center justify-center text-slate-900 font-bold text-xs">
                <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-white truncate"><?= e($_SESSION['name']) ?></p>
                <p class="text-[10px] text-slate-500 uppercase font-bold"><?= e($_SESSION['role']) ?></p>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="flex items-center px-3 py-2 rounded-md text-sm font-medium text-slate-400 hover:text-white hover:bg-slate-800 transition-colors">
            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            Logout
        </a>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const badge = document.getElementById('pending-badge');
    
    function updateBadge() {
        fetch('<?= BASE_URL ?>/api/get_pending_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            })
            .catch(error => console.error('Error fetching pending count:', error));
    }

    updateBadge();
    setInterval(updateBadge, 60000);
});
</script>

<!-- Main Content Area Wrapper -->
<div class="flex-1 flex flex-col h-full overflow-hidden">
    <!-- Topbar -->
    <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-8 shadow-sm z-10 flex-shrink-0">
        <div class="flex items-center">
            <?php if ($in_admin && $_SESSION['role'] === 'admin'): ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-100">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    ADMINISTRATOR PANEL
                </span>
            <?php endif; ?>
        </div>
        
        <div class="flex items-center space-x-4">
            <div class="flex items-center space-x-3">
                <div class="text-right">
                    <div class="text-sm font-semibold text-slate-700"><?= e($_SESSION['name']) ?></div>
                    <div class="text-[10px] text-slate-400 font-bold uppercase"><?= e($_SESSION['role']) ?></div>
                </div>
                <div class="h-9 w-9 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center font-bold text-sm border border-slate-200">
                    <?= strtoupper(substr($_SESSION['name'], 0, 2)) ?>
                </div>
            </div>
            <div class="h-6 w-px bg-slate-200"></div>
            <a href="<?= BASE_URL ?>/logout.php" class="text-sm font-medium text-slate-500 hover:text-red-600 transition-colors">
                Logout
            </a>
        </div>
    </header>

    <!-- Page Content Container -->
    <main class="flex-1 overflow-y-auto bg-slate-50 p-8">
