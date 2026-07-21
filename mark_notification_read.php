<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'mark_all') {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1, read_at = datetime('now','localtime') WHERE user_id = :uid AND is_read = 0");
    $stmt->execute([':uid' => $user_id]);
    echo json_encode(['success' => true]);
} elseif ($action === 'mark_one') {
    $notif_id = intval($_POST['notif_id'] ?? 0);
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1, read_at = datetime('now','localtime') WHERE id = :nid AND user_id = :uid");
    $stmt->execute([':nid' => $notif_id, ':uid' => $user_id]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
exit;