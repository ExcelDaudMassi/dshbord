<?php
// includes/layout_top.php
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/sidebar.php';
?>
<div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-gray-50">
    <!-- Top Header -->
    <header class="h-16 flex items-center justify-between px-8 bg-white border-b border-gray-200 flex-shrink-0 z-20">
        <div class="flex items-center">
            <button id="toggleSidebar" class="p-2 rounded-lg hover:bg-gray-100 text-gray-500 transition-colors mr-4">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
            <h2 class="text-xl font-bold text-gray-800" id="pageTitle">Dashboard</h2>
        </div>
        
        <div class="flex items-center space-x-5">
            <div class="relative">
                <button class="p-2 rounded-full hover:bg-gray-100 text-gray-500 transition-colors relative">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                    <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                </button>
            </div>
            <div class="flex items-center space-x-3 border-l pl-5 border-gray-100">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?></p>
                    <p class="text-[10px] text-gray-500 uppercase font-bold tracking-wider"><?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?></p>
                </div>
                <img src="https://i.pravatar.cc/150?u=<?php echo $_SESSION['user_id']; ?>" alt="Avatar" class="w-9 h-9 rounded-full border-2 border-white shadow-sm ring-1 ring-gray-200">
            </div>
        </div>
    </header>

    <!-- Content Area -->
    <main class="flex-1 overflow-y-auto p-8 custom-scrollbar">
