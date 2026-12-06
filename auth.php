<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

require_post_csrf();
$loginUsername = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
$loginPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
// Session-scoped throttling; production deployments also need IP/account rate limiting.
$attempts = array_values(array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > time()-300));
if (count($attempts) >= 5) {
    $_SESSION['login_error'] = 'محاولات كثيرة. حاول بعد خمس دقائق.';
    header('Location: login.php'); exit;
}
$_SESSION['login_attempts'] = array_merge($attempts, [time()]);

if ($loginUsername === '' || $loginPassword === '') {
    $_SESSION['login_error'] = 'يرجى إدخال اسم المستخدم وكلمة المرور.';
    header('Location: login.php');
    exit;
}

// Keep submitted credentials separate from database connection variables.
require_once __DIR__ . '/config.php';
$stmt = $pdo->prepare(
    'SELECT id, username, password, role
     FROM users
     WHERE username = :username
     LIMIT 1'
);

$stmt->execute(['username' => $loginUsername]);
$user = $stmt->fetch();

if ($user && password_verify($loginPassword, $user['password'])) {
    session_regenerate_id(true);
    unset($_SESSION['login_attempts'], $_SESSION['csrf_token']);
    $_SESSION['last_activity'] = time();

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    header('Location: dashboard.php');
    exit;
}

$_SESSION['login_error'] = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
header('Location: login.php');
exit;
