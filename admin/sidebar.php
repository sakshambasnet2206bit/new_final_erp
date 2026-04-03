<?php
// Admin Sidebar Component - Fully Responsive
?>
<!-- Mobile Menu Button -->
<div class="md:hidden fixed top-4 left-4 z-50">
    <button id="mobileMenuBtn" class="bg-indigo-600 text-white p-2 rounded-lg shadow-lg">
        <i class="fas fa-bars text-xl"></i>
    </button>
</div>

<!-- Sidebar -->
<div id="sidebar" class="fixed inset-y-0 left-0 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out z-40 w-64 bg-gradient-to-b from-indigo-800 to-purple-800 text-white md:relative md:flex md:flex-shrink-0">
    <div class="flex flex-col w-full h-full">
        <!-- Sidebar Header -->
        <div class="flex items-center justify-between p-5 border-b border-indigo-700">
            <div class="flex items-center space-x-2">
                <i class="fas fa-graduation-cap text-2xl"></i>
                <span class="text-xl font-bold">College ERP</span>
            </div>
            <button id="closeSidebarBtn" class="md:hidden text-white hover:text-gray-300">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- Sidebar Navigation -->
        <div class="flex-1 overflow-y-auto">
            <nav class="px-2 py-4 space-y-1">
                <a href="dashboard.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-tachometer-alt w-5"></i>
                    <span class="ml-3">Dashboard</span>
                </a>
                <a href="manage_students.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'manage_students.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-users w-5"></i>
                    <span class="ml-3">Manage Students</span>
                </a>
                <a href="manage_teachers.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'manage_teachers.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-chalkboard-user w-5"></i>
                    <span class="ml-3">Manage Teachers</span>
                </a>
                <a href="manage_courses.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'manage_courses.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-book w-5"></i>
                    <span class="ml-3">Manage Courses</span>
                </a>
                <a href="fees_management.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'fees_management.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-rupee-sign w-5"></i>
                    <span class="ml-3">Fees Management</span>
                </a>
                <a href="profile.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-indigo-700 bg-opacity-50' : ''; ?>">
                    <i class="fas fa-user w-5"></i>
                    <span class="ml-3">Profile</span>
                </a>
                <a href="../logout.php" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg hover:bg-indigo-700 hover:bg-opacity-50 transition mt-10">
                    <i class="fas fa-sign-out-alt w-5"></i>
                    <span class="ml-3">Logout</span>
                </a>
            </nav>
        </div>
    </div>
</div>

<!-- Overlay for mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden md:hidden"></div>

<script>
    // Mobile sidebar functionality
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const closeSidebarBtn = document.getElementById('closeSidebarBtn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        if (overlay) overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    
    function closeSidebar() {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        if (overlay) overlay.classList.add('hidden');
        document.body.style.overflow = '';
    }
    
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', openSidebar);
    }
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', closeSidebar);
    }
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }
    
    // Close sidebar on window resize if screen becomes desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('md:translate-x-0');
            if (overlay) overlay.classList.add('hidden');
            document.body.style.overflow = '';
        } else {
            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');
        }
    });
</script>