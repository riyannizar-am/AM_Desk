<?php
// /admin/events.php
require_once __DIR__ . '/../includes/config.php';
require_admin();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

// Note: This is a static mock up since the 'events' table was not required for Phase 0 schema.
?>

<div class="max-w-7xl mx-auto">
    
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">All Events</h1>
            <p class="text-slate-500 mt-1 text-sm">View all open and closed events across all groups.</p>
        </div>
        <div class="bg-amber-100 text-amber-800 text-sm font-semibold px-4 py-2 rounded-md shadow-sm border border-amber-200 flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            Admin View (Read-Only Mode)
        </div>
    </div>

    <!-- MOCK DATA -->
    <div class="space-y-4">
        
        <!-- Mock Event 1 -->
        <div class="card p-6 border-l-4 border-blue-500 hover:shadow-md transition-shadow cursor-pointer">
            <div class="flex justify-between items-start">
                <div>
                    <div class="flex items-center space-x-3 mb-2">
                        <span class="badge badge-done">Done</span>
                        <span class="text-sm font-semibold text-slate-500">Group: Alpha Team</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">Setup Main Conference Hall Audio</h3>
                    <p class="text-slate-500 text-sm mt-1">Deploy 4x Line Arrays and configure mixing console for keynote speaker.</p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-slate-500">Assigned: Oct 12, 2023</div>
                    <div class="mt-2 text-sm font-medium text-slate-700">Members: John Doe, Jane Smith</div>
                </div>
            </div>
            
            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-sm text-slate-500">
                    <span class="font-medium">Substeps:</span> 3/4 Completed
                </div>
                <!-- Mark as Done / Crosscheck buttons are strictly omitted here per rules -->
                <span class="text-sm italic text-slate-400">Action buttons hidden for Admins</span>
            </div>
        </div>

        <!-- Mock Event 2 -->
        <div class="card p-6 border-l-4 border-slate-400 hover:shadow-md transition-shadow cursor-pointer">
            <div class="flex justify-between items-start">
                <div>
                    <div class="flex items-center space-x-3 mb-2">
                        <span class="badge badge-pending">Pending</span>
                        <span class="text-sm font-semibold text-slate-500">Group: Video Crew</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">Install LED Wall - Room B</h3>
                    <p class="text-slate-500 text-sm mt-1">Assemble and test the 3x2 LED panels. Check HDMI matrix routing.</p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-slate-500">Assigned: Oct 14, 2023</div>
                    <div class="mt-2 text-sm font-medium text-slate-700">Members: Alice Johnson, Bob Williams</div>
                </div>
            </div>
            
            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-sm text-slate-500">
                    <span class="font-medium">Substeps:</span> 0/2 Completed
                </div>
                <span class="text-sm italic text-slate-400">Action buttons hidden for Admins</span>
            </div>
        </div>

    </div>

</div>

</main>
</div>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
