<?php
// switch_role.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Toggle role for testing purposes
if ($_SESSION['role'] === 'admin') {
    $_SESSION['role'] = 'user';
    header("Location: user/index.php");
} else {
    $_SESSION['role'] = 'admin';
    header("Location: admin/index.php");
}
exit;
