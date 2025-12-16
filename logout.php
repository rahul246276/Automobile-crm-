<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    logActivity('logout', 'user', $_SESSION['user_id'], 'User logged out');
}

session_destroy();
header('Location: login.php');
exit;

