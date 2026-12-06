<?php
require_once __DIR__ . '/security.php';
start_session();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
