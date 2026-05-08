<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'user';

// Detect active page for each nav link
function isActive($page, $current) {
    return $current === $page ? 'bg-blue-50 text-brand-600 font-bold' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800';
}
?>
<aside id="sidebar" class="sidebar-expanded sidebar-transition flex-shrink-0 bg-white border-r border-gray-200 flex flex-col h-full z-30 relative">
    <!-- Logo Section -->
    <div class="h-20 flex items-center px-6 border-b border-gray-100 flex-shrink-0 overflow-hidden">
        <div class="bg-brand-600 p-2.5 rounded-xl flex-shrink-0 shadow-lg shadow-brand-100">
            <i data-lucide="building-2" class="w-6 h-6 text-white"></i>
        </div>
        <div class="ml-3 sidebar-text overflow-hidden">
            <h1 class="font-black text-gray-900 leading-tight text-lg tracking-tight whitespace-nowrap"><?= ($role === 'admin') ? 'BBSO Admin' : 'BBSO Training' ?></h1>
            <p class="text-[10px] text-gray-400 uppercase tracking-widest font-bold whitespace-nowrap">Management Portal</p>
        </div>
    </div>

    <!-- Navigation -->
    <div class="flex-1 overflow-y-auto py-6 px-4 space-y-1.5">
        
        <!-- Action Button -->
        <div class="sidebar-text mb-6">
            <?php 
                $booking_link = ($role === 'admin') ? '/TrainingPHP/admin/bookings_manage.php' : '/TrainingPHP/user/book.php';
            ?>
            <a href="<?= $booking_link ?>" class="w-full flex items-center justify-center py-3.5 bg-brand-600 hover:bg-brand-700 text-white rounded-2xl transition-all shadow-md shadow-brand-100 group">
                <i data-lucide="plus" class="w-5 h-5 flex-shrink-0 group-hover:rotate-90 transition-transform"></i>
                <span class="ml-2.5 text-sm font-bold whitespace-nowrap">New Booking</span>
            </a>
        </div>

        <?php if ($role === 'admin'): ?>

        <a href="/TrainingPHP/admin/index.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('index.php', $current_page) ?>">
            <i data-lucide="layout-grid" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Dashboard</span>
        </a>
        <a href="/TrainingPHP/admin/rooms.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('rooms.php', $current_page) ?>">
            <i data-lucide="door-open" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Room Management</span>
        </a>
        <a href="/TrainingPHP/admin/bookings_manage.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('bookings_manage.php', $current_page) ?>">
            <i data-lucide="clipboard-list" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">All Bookings</span>
        </a>
        <a href="#" class="flex items-center px-4 py-3.5 rounded-2xl transition-all text-gray-500 hover:bg-gray-50 hover:text-gray-800">
            <i data-lucide="user" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Profile</span>
        </a>
        <a href="/TrainingPHP/admin/reports.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('reports.php', $current_page) ?>">
            <i data-lucide="bar-chart-2" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Reports</span>
        </a>

        <?php else: ?>

        <a href="/TrainingPHP/user/index.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('index.php', $current_page) ?>">
            <i data-lucide="layout-grid" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Dashboard</span>
        </a>
        <a href="/TrainingPHP/user/my_bookings.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('my_bookings.php', $current_page) ?>">
            <i data-lucide="calendar" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">My Bookings</span>
        </a>
        <a href="/TrainingPHP/user/complaints.php" class="flex items-center px-4 py-3.5 rounded-2xl transition-all <?= isActive('complaints.php', $current_page) ?>">
            <i data-lucide="message-square-warning" class="w-5 h-5 flex-shrink-0"></i>
            <span class="sidebar-text ml-3.5 text-sm font-semibold whitespace-nowrap">Pengaduan</span>
        </a>

        <?php endif; ?>

    </div>

    <!-- Quick Actions & Sign Out -->
    <div class="p-6 border-t border-gray-100 flex-shrink-0 space-y-1.5">
        <a href="/TrainingPHP/switch_role.php" class="flex items-center px-4 py-3.5 rounded-2xl text-amber-600 bg-amber-50 hover:bg-amber-100 transition-all group">
            <i data-lucide="refresh-cw" class="w-5 h-5 flex-shrink-0 group-hover:rotate-180 transition-transform duration-500"></i>
            <span class="sidebar-text ml-3.5 text-sm font-bold whitespace-nowrap">Switch to <?= $role === 'admin' ? 'User' : 'Admin' ?></span>
        </a>
        <a href="/TrainingPHP/logout.php" class="flex items-center px-4 py-3.5 rounded-2xl text-gray-500 hover:bg-red-50 hover:text-red-600 transition-all group">
            <i data-lucide="log-out" class="w-5 h-5 flex-shrink-0 group-hover:-translate-x-1 transition-transform"></i>
            <span class="sidebar-text ml-3.5 text-sm font-bold whitespace-nowrap">Sign Out</span>
        </a>
    </div>
</aside>
