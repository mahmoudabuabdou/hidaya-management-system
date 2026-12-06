<?php
require_once __DIR__ . '/security.php';
start_session();
if (empty($_SESSION['user_id']) || (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200)) {
    end_session(); header('Location: login.php'); exit;
}
require_once __DIR__ . '/config.php';
// Reload the role so revoked or deleted accounts cannot continue to act.
$stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = :id');
$stmt->execute(['id'=>(int)$_SESSION['user_id']]);
$currentAccount = $stmt->fetch();
if (!$currentAccount || !in_array($currentAccount['role'], ['employee','admin','developer'], true)) {
    end_session(); header('Location: login.php'); exit;
}
$_SESSION['username'] = $currentAccount['username'];
$_SESSION['role'] = $currentAccount['role'];
$_SESSION['last_activity'] = time();
