<?php
// Admin Top Bar Component - Fully Responsive
?>
<div class="bg-white shadow-sm sticky top-0 z-20">
    <div class="flex justify-between items-center px-4 sm:px-6 py-3 sm:py-4">
        <div class="flex items-center space-x-3">
            <!-- Page Title -->
            <h1 class="text-lg sm:text-2xl font-semibold text-gray-800"><?php echo $page_title ?? 'Dashboard'; ?></h1>
        </div>
        
        <div class="flex items-center space-x-3 sm:space-x-4">
            <!-- Notifications -->
            <div class="relative">
                <button class="text-gray-500 hover:text-gray-700 transition">
                    <i class="fas fa-bell text-lg sm:text-xl"></i>
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-4 h-4 flex items-center justify-center">3</span>
                </button>
            </div>
            
            <!-- User Menu -->
            <div class="relative">
                <button id="userMenuBtn" class="flex items-center space-x-2 sm:space-x-3 focus:outline-none group">
                    <span class="text-sm sm:text-base text-gray-700 hidden sm:inline group-hover:text-indigo-600 transition">
                        <?php echo $_SESSION['full_name']; ?>
                    </span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-gradient-to-r from-indigo-600 to-purple-600 flex items-center justify-center shadow-md group-hover:scale-105 transition">
                        <span class="text-white font-bold text-sm sm:text-base">
                            <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                        </span>
                    </div>
                    <i class="fas fa-chevron-down text-gray-400 text-xs hidden sm:inline group-hover:text-indigo-600 transition"></i>
                </button>
                
                <!-- Dropdown Menu -->
                <div id="userDropdown" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg hidden z-50">
                    <div class="py-1">
                        <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-2"></i> My Profile
                        </a>
                        <a href="dashboard.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                        <hr class="my-1">
                        <a href="../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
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
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('hidden');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function() {
            userDropdown.classList.add('hidden');
        });
        
        // Prevent closing when clicking inside dropdown
        userDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
</script>