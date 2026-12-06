<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

require_post_csrf();

$username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : ''; 
$password = $_POST['password'] ?? '';
if (!is_string($password)) { $_SESSION['message']='كلمة المرور غير صحيحة.'; header('Location: users.php'); exit; }
$role = $_POST['role'] ?? 'employee';

$allowedRoles = [
    'employee',
    'admin',
    'developer'
];

if ($username === '') {
    $_SESSION['message'] = 'يرجى إدخال اسم المستخدم.';
    header('Location: users.php');
    exit;
}

if (mb_strlen($username) < 3) {
    $_SESSION['message'] = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل.';
    header('Location: users.php');
    exit;
}

if (mb_strlen($username) > 50) {
    $_SESSION['message'] = 'اسم المستخدم طويل جدًا.';
    header('Location: users.php');
    exit;
}

if (strlen($password) < 6 || strlen($password) > 72) {
    $_SESSION['message'] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل و72 بايت كحد أقصى.';
    header('Location: users.php');
    exit;
}

if (!in_array($role, $allowedRoles, true)) {
    $_SESSION['message'] = 'الصلاحية غير صحيحة.'; header('Location: users.php'); exit;
}

if ($role === 'developer' && $_SESSION['role'] !== 'developer') {
    $_SESSION['message'] = 'صلاحية المبرمج يمكن إدارتها بواسطة مبرمج فقط.';
    header('Location: users.php'); exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (
            username,
            password,
            role
         )
         VALUES (
            :username,
            :password,
            :role
         )'
    );

    $stmt->execute([
        'username' => $username,
        'password' => password_hash(
            $password,
            PASSWORD_DEFAULT
        ),
        'role' => $role
    ]);

    $_SESSION['message'] = 'تمت إضافة المستخدم بنجاح.';

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['message'] = 'اسم المستخدم موجود مسبقًا.';
    } else {
        error_log($e->getMessage());
        $_SESSION['message'] = 'حدث خطأ أثناء إضافة المستخدم.';
    }
}

header('Location: users.php');
exit;