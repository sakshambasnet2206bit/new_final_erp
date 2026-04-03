<?php
session_start();
require_once 'config/database.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page with logout message
header("Location: login.php?logout=success");
exit();
?>