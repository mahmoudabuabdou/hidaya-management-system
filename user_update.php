<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

require_post_csrf();

$userId = (int) ($_POST['id'] ?? 0);
$username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : ''; 
$password = $_POST['password'] ?? '';
if (!is_string($password)) { $_SESSION['message']='كلمة المرور غير صحيحة.'; header('Location: users.php'); exit; }
$role = $_POST['role'] ?? 'employee';

$allowedRoles = [
    'employee',
    'admin',
    'developer'
];

if ($userId <= 0) {
    $_SESSION['message'] = 'رقم المستخدم غير صحيح.';
    header('Location: users.php');
    exit;
}

if ($username === '') {
    $_SESSION['message'] = 'يرجى إدخال اسم المستخدم.';
    header('Location: users.php?edit=' . $userId);
    exit;
}

if (mb_strlen($username) < 3) {
    $_SESSION['message'] = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل.';
    header('Location: users.php?edit=' . $userId);
    exit;
}

if (mb_strlen($username) > 50) {
    $_SESSION['message'] = 'اسم المستخدم طويل جدًا.';
    header('Location: users.php?edit=' . $userId);
    exit;
}

if (!in_array($role, $allowedRoles, true)) {
    $_SESSION['message'] = 'الصلاحية غير صحيحة.'; header('Location: users.php'); exit;
}

try {
    $userStmt = $pdo->prepare(
        'SELECT id, role
         FROM users
         WHERE id = :id
         LIMIT 1'
    );

    $userStmt->execute([
        'id' => $userId
    ]);

    $existingUser = $userStmt->fetch();

    if (!$existingUser) {
        $_SESSION['message'] = 'المستخدم غير موجود.';
        header('Location: users.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | منع المدير من منح أو تعديل صلاحية المبرمج
    |--------------------------------------------------------------------------
    */

    $currentRole = $_SESSION['role'] ?? 'employee';

    if (
        $currentRole !== 'developer'
        && (
            $role === 'developer'
            || $existingUser['role'] === 'developer'
        )
    ) {
        $_SESSION['message'] = 'صلاحية المبرمج يمكن إدارتها بواسطة مبرمج فقط.';
        header('Location: users.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | منع المستخدم من تخفيض صلاحية حسابه بنفسه
    |--------------------------------------------------------------------------
    */

    $isCurrentUser =
        $userId === (int) ($_SESSION['user_id'] ?? 0);

    if (
        $isCurrentUser
        && $role !== $existingUser['role']
    ) {
        $_SESSION['message'] = 'لا يمكنك تغيير صلاحية حسابك الحالي.';
        header('Location: users.php?edit=' . $userId);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | التحقق من عدم تكرار اسم المستخدم
    |--------------------------------------------------------------------------
    */

    $usernameStmt = $pdo->prepare(
        'SELECT id
         FROM users
         WHERE username = :username
           AND id != :id
         LIMIT 1'
    );

    $usernameStmt->execute([
        'username' => $username,
        'id' => $userId
    ]);

    if ($usernameStmt->fetch()) {
        $_SESSION['message'] = 'اسم المستخدم موجود مسبقًا.';
        header('Location: users.php?edit=' . $userId);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | تحديث البيانات
    |--------------------------------------------------------------------------
    */

    if ($password !== '') {
        if (strlen($password) < 6 || strlen($password) > 72) {
            $_SESSION['message'] = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل و72 بايت كحد أقصى.';
            header('Location: users.php?edit=' . $userId);
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE users
             SET username = :username,
                 password = :password,
                 role = :role
             WHERE id = :id'
        );

        $stmt->execute([
            'username' => $username,
            'password' => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'role' => $role,
            'id' => $userId
        ]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE users
             SET username = :username,
                 role = :role
             WHERE id = :id'
        );

        $stmt->execute([
            'username' => $username,
            'role' => $role,
            'id' => $userId
        ]);
    }

    if ($isCurrentUser) {
        $_SESSION['username'] = $username;
    }

    $_SESSION['message'] = 'تم تعديل المستخدم بنجاح.';

} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['message'] = 'حدث خطأ أثناء تعديل المستخدم.';
}

header('Location: users.php');
exit;