<?php
require_once 'config/database.php';

$message = '';
$error = '';

// Reset/Create admin password
if (isset($_POST['reset_admin'])) {
    $username = 'admin';
    $password = 'admin123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $email = 'admin@college.edu';
    $full_name = 'System Administrator';
    
    // Check if admin exists
    $check = $conn->query("SELECT id FROM users WHERE username = 'admin'");
    
    if ($check && $check->num_rows > 0) {
        // Update existing admin
        $sql = "UPDATE users SET password = ?, email = ?, full_name = ? WHERE username = 'admin'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $hashed_password, $email, $full_name);
        if ($stmt->execute()) {
            $message = "✅ Admin password has been reset successfully!<br>Username: <strong>admin</strong><br>Password: <strong>admin123</strong>";
        } else {
            $error = "❌ Failed to update admin password!";
        }
    } else {
        // Create new admin
        $sql = "INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, 'admin')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $username, $hashed_password, $email, $full_name);
        if ($stmt->execute()) {
            $message = "✅ Admin user created successfully!<br>Username: <strong>admin</strong><br>Password: <strong>admin123</strong>";
        } else {
            $error = "❌ Failed to create admin user: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin - College ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-indigo-600 to-purple-700 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-8">
                <div class="bg-indigo-100 rounded-full p-3 inline-block">
                    <i class="fas fa-key text-4xl text-indigo-600"></i>
                </div>
                <h1 class="text-2xl font-bold mt-4 text-gray-800">Admin Password Reset</h1>
                <p class="text-gray-600 mt-2">Fix login issues by resetting admin credentials</p>
            </div>
            
            <?php if($message): ?>
                <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i> 
                    <?php echo $message; ?>
                </div>
                <div class="text-center">
                    <a href="login.php" class="inline-block bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-sign-in-alt mr-2"></i> Go to Login
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!$message): ?>
                <form method="POST">
                    <button type="submit" name="reset_admin" class="w-full bg-indigo-600 text-white py-3 rounded-lg hover:bg-indigo-700 transition text-lg font-semibold">
                        <i class="fas fa-sync-alt mr-2"></i> Reset Admin Account
                    </button>
                </form>
                
                <div class="mt-6 pt-6 border-t text-center">
                    <p class="text-sm text-gray-500">After reset, you can login with:</p>
                    <p class="text-sm font-mono bg-gray-100 inline-block px-3 py-1 rounded mt-2">
                        Username: <strong>admin</strong> | Password: <strong>admin123</strong>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>