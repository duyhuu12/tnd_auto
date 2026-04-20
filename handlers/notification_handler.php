<?php
require_once '../config/db_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$uid = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'delete_all') {
    $conn->query("DELETE FROM user_notifications WHERE user_id = $uid");
} elseif ($action === 'read_all') {
    $conn->query("UPDATE user_notifications SET is_read = 1 WHERE user_id = $uid");
} elseif ($action === 'read') {
    $id = intval($_GET['id'] ?? 0);
    $conn->query("UPDATE user_notifications SET is_read = 1 WHERE id = $id AND user_id = $uid");
}

// Redirect back to the page the user was on
$referrer = $_SERVER['HTTP_REFERER'] ?? '../index.php';
header("Location: $referrer");
exit();
?>
