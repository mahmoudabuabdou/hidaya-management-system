<?php
require_once __DIR__ . '/security.php';
start_session();
require_post_csrf();
end_session();
header('Location: login.php');
exit;
