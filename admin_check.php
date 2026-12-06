<?php

require_once __DIR__ . '/auth_check.php';

$allowedRoles = [
    'admin',
    'developer'
];

if (
    !in_array(
        $_SESSION['role'] ?? '',
        $allowedRoles,
        true
    )
) {
    http_response_code(403);

    die('غير مسموح لك بالدخول إلى هذه الصفحة.');
}