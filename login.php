<?php
session_start();
require_once 'config/database.php';
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['role'] == 'teacher') {
        header("Location: teacher/dashboard.php");
    } elseif ($_SESSION['role'] == 'student') {
        header("Location: student/dashboard.php");
    }
    exit();
}
$error = '';
$selected_role = isset($_POST['role']) ? $_POST['role'] : '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    $sql = "SELECT * FROM users WHERE username = ? AND role = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("i", $user['id']);
            $update_stmt->execute();  
            if ($role == 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($role == 'teacher') {
                header("Location: teacher/dashboard.php");
            } elseif ($role == 'student') {
                header("Location: student/dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password for $role!";
        }
    } else {
        $error = "No $role account found with username: $username";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Login - College ERP System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .role-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .role-card:hover {
            transform: translateY(-5px);
        }
        .role-card.selected {
            border-color: #4f46e5;
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.05) 0%, rgba(139, 92, 246, 0.05) 100%);
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.2);
        }
        .role-card.selected .role-icon {
            transform: scale(1.1);
        }
        .role-icon {
            transition: transform 0.3s ease;
        }
        @media (max-width: 640px) {
            .role-card {
                padding: 0.5rem;
            }
            .role-card .role-icon i {
                font-size: 1.5rem;
            }
            .role-card p {
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-600 to-purple-700 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-8 px-4 sm:py-12 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-6 sm:space-y-8 bg-white rounded-2xl shadow-2xl p-6 sm:p-8 md:p-10 transform transition-all duration-500">
            <div class="text-center">
                <div class="flex justify-center">
                    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-full p-3 sm:p-4">
                        <i class="fas fa-graduation-cap text-3xl sm:text-4xl text-white"></i>
                    </div>
                </div>
                <h2 class="mt-4 sm:mt-6 text-2xl sm:text-3xl font-extrabold text-gray-900">College ERP System</h2>
                <p class="mt-2 text-sm text-gray-600">Sign in to your account</p>
            </div>
            
            <?php if($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-3 sm:p-4 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span class="text-sm"><?php echo $error; ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <form class="mt-6 sm:mt-8 space-y-5 sm:space-y-6" method="POST" action="" id="loginForm">
                <!-- Role Selection -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Select Your Role</label>
                    <div class="grid grid-cols-3 gap-2 sm:gap-3">
                        <!-- Admin Role -->
                        <div class="role-card border-2 rounded-xl p-2 sm:p-3 text-center <?php echo $selected_role == 'admin' ? 'selected border-indigo-500' : 'border-gray-200'; ?>" onclick="selectRole('admin')">
                            <div class="role-icon">
                                <i class="fas fa-user-shield text-2xl sm:text-3xl text-indigo-600 mb-1 sm:mb-2"></i>
                            </div>
                            <p class="text-xs sm:text-sm font-semibold text-gray-700">Admin</p>
                        </div>
                        
                        <!-- Teacher Role -->
                        <div class="role-card border-2 rounded-xl p-2 sm:p-3 text-center <?php echo $selected_role == 'teacher' ? 'selected border-indigo-500' : 'border-gray-200'; ?>" onclick="selectRole('teacher')">
                            <div class="role-icon">
                                <i class="fas fa-chalkboard-user text-2xl sm:text-3xl text-purple-600 mb-1 sm:mb-2"></i>
                            </div>
                            <p class="text-xs sm:text-sm font-semibold text-gray-700">Teacher</p>
                        </div>
                        
                        <!-- Student Role -->
                        <div class="role-card border-2 rounded-xl p-2 sm:p-3 text-center <?php echo $selected_role == 'student' ? 'selected border-indigo-500' : 'border-gray-200'; ?>" onclick="selectRole('student')">
                            <div class="role-icon">
                                <i class="fas fa-user-graduate text-2xl sm:text-3xl text-green-600 mb-1 sm:mb-2"></i>
                            </div>
                            <p class="text-xs sm:text-sm font-semibold text-gray-700">Student</p>
                        </div>
                    </div>
                    <input type="hidden" name="role" id="selectedRole" value="<?php echo $selected_role; ?>" required>
                </div>
                
                <!-- Login Credentials -->
                <div class="space-y-4">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-user text-gray-400"></i>
                            </div>
                            <input type="text" name="username" id="username" required 
                                class="appearance-none rounded-lg relative block w-full pl-10 px-3 py-2 sm:py-3 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                placeholder="Enter username">
                        </div>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-gray-400"></i>
                            </div>
                            <input type="password" name="password" id="password" required 
                                class="appearance-none rounded-lg relative block w-full pl-10 px-3 py-2 sm:py-3 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                placeholder="Enter password">
                        </div>
                    </div>
                </div>

                <div>
                    <button type="submit" 
                        class="group relative w-full flex justify-center py-2 sm:py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transform transition-all duration-200 hover:scale-105">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign in as <span id="selectedRoleText" class="ml-1 font-bold"><?php echo ucfirst($selected_role ?: 'User'); ?></span>
                    </button>
                </div>
            </form>
            
            <div class="mt-4 sm:mt-6 pt-4 sm:pt-6 border-t">
                <p class="text-xs text-center text-gray-500 mb-3">Demo Credentials (Admin Only)</p>
                <div class="bg-indigo-50 rounded-lg p-3">
                    <div class="flex items-center justify-center space-x-4">
                        <div class="text-center">
                            <i class="fas fa-user-shield text-indigo-600"></i>
                            <p class="font-mono text-xs sm:text-sm font-semibold text-indigo-700 mt-1">admin</p>
                            <p class="text-xs text-gray-500">admin123</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function selectRole(role) {
            // Update hidden input
            document.getElementById('selectedRole').value = role;
            
            // Update UI - remove selected class from all cards
            const roleCards = document.querySelectorAll('.role-card');
            roleCards.forEach(card => {
                card.classList.remove('selected', 'border-indigo-500');
                card.classList.add('border-gray-200');
            });
            
            // Add selected class to clicked card
            const clickedCard = event.currentTarget;
            clickedCard.classList.add('selected', 'border-indigo-500');
            clickedCard.classList.remove('border-gray-200');
            
            // Update button text
            const roleText = role.charAt(0).toUpperCase() + role.slice(1);
            document.getElementById('selectedRoleText').innerText = roleText;
            
            // Auto-fill ONLY for admin role
            const usernameField = document.getElementById('username');
            const passwordField = document.getElementById('password');
            
            if(role === 'admin') {
                usernameField.value = 'admin';
                passwordField.value = 'admin123';
            } else {
                usernameField.value = '';
                passwordField.value = '';
                usernameField.placeholder = 'Enter your username (provided by admin)';
                passwordField.placeholder = 'Enter your password';
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const selectedRole = document.getElementById('selectedRole').value;
            if(!selectedRole) {
                const roleInput = document.getElementById('selectedRole');
                roleInput.removeAttribute('required');
                
                // Add required back when role is selected
                const roleCards = document.querySelectorAll('.role-card');
                roleCards.forEach(card => {
                    card.addEventListener('click', function() {
                        roleInput.setAttribute('required', 'required');
                    });
                });
            }
        });
    </script>
</body>
</html>