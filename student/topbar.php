<?php
// Student Top Bar Component - Fully Responsive
?>
<div class="bg-white shadow-sm sticky top-0 z-20">
    <div class="flex justify-between items-center px-4 sm:px-6 py-3 sm:py-4">
        <div class="flex items-center space-x-3">
            <!-- Mobile menu button - now hidden in sidebar, but kept for consistency -->
            <button id="mobileMenuBtn"
                class="md:hidden text-gray-600 focus:outline-none hover:text-green-600 transition">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <h1
                class="text-base sm:text-xl md:text-2xl font-semibold text-gray-800 truncate max-w-[150px] sm:max-w-none">
                <?php echo $page_title ?? 'Dashboard'; ?>
            </h1>
        </div>

        <div class="flex items-center space-x-2 sm:space-x-4">
            <!-- Notifications -->
            <div class="relative">
                <button class="text-gray-500 hover:text-green-600 transition p-1 sm:p-2" title="Notifications">
                    <i class="fas fa-bell text-base sm:text-lg md:text-xl"></i>
                    <span
                        class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] sm:text-xs rounded-full w-3.5 h-3.5 sm:w-4 sm:h-4 flex items-center justify-center">1</span>
                </button>
            </div>

            <!-- User Menu -->
            <div class="relative">
                <button id="userMenuBtn"
                    class="flex items-center space-x-1 sm:space-x-3 focus:outline-none group p-1 sm:p-2 rounded-lg hover:bg-gray-50 transition">
                    <span
                        class="text-xs sm:text-sm md:text-base text-gray-700 hidden sm:inline group-hover:text-green-600 transition truncate max-w-[100px]">
                        <?php echo strlen($_SESSION['full_name']) > 15 ? substr($_SESSION['full_name'], 0, 12) . '...' : $_SESSION['full_name']; ?>
                    </span>
                    <div
                        class="w-7 h-7 sm:w-8 sm:h-8 md:w-10 md:h-10 rounded-full bg-gradient-to-r from-green-600 to-teal-600 flex items-center justify-center shadow-md group-hover:scale-105 transition">
                        <span class="text-white font-bold text-xs sm:text-sm md:text-base">
                            <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                        </span>
                    </div>
                    <i
                        class="fas fa-chevron-down text-gray-400 text-[10px] sm:text-xs hidden sm:inline group-hover:text-green-600 transition"></i>
                </button>

                <!-- Dropdown Menu -->
                <div id="userDropdown"
                    class="absolute right-0 mt-2 w-40 sm:w-48 bg-white rounded-lg shadow-lg hidden z-50 border border-gray-100">
                    <div class="py-1">
                        <a href="profile.php"
                            class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm text-gray-700 hover:bg-gray-100 transition">
                            <i class="fas fa-user w-4 mr-2 text-gray-500"></i> My Profile
                        </a>
                        <a href="dashboard.php"
                            class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm text-gray-700 hover:bg-gray-100 transition">
                            <i class="fas fa-tachometer-alt w-4 mr-2 text-gray-500"></i> Dashboard
                        </a>
                        <hr class="my-1">
                        <a href="../logout.php"
                            class="flex items-center px-3 sm:px-4 py-2 text-xs sm:text-sm text-red-600 hover:bg-gray-100 transition">
                            <i class="fas fa-sign-out-alt w-4 mr-2"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    // User dropdown toggle
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            userDropdown.classList.toggle('hidden');
        });
        // Close dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (!userDropdown.contains(e.target) && !userMenuBtn.contains(e.target)) {
                userDropdown.classList.add('hidden');
            }
        });
        // Prevent dropdown from closing when clicking inside
        userDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }
    // Mobile menu button toggle (if not already handled by sidebar)
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function () {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            if (overlay) overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    }
</script>