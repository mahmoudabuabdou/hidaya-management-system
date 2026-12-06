<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

require_post_csrf();
$userId = (int) ($_POST['id'] ?? 0);

if ($userId <= 0) {
    $_SESSION['message'] = 'رقم المستخدم غير صحيح.';
    header('Location: users.php');
    exit;
}

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$currentRole = $_SESSION['role'] ?? 'employee';

if ($userId === $currentUserId) {
    $_SESSION['message'] = 'لا يمكنك حذف حسابك الحالي.';
    header('Location: users.php');
    exit;
}

try {
    $userStmt = $pdo->prepare(
        'SELECT id, username, role
         FROM users
         WHERE id = :id
         LIMIT 1'
    );

    $userStmt->execute([
        'id' => $userId
    ]);

    $user = $userStmt->fetch();

    if (!$user) {
        $_SESSION['message'] = 'المستخدم غير موجود.';
        header('Location: users.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | المبرمج لا يحذفه إلا مبرمج
    |--------------------------------------------------------------------------
    */

    if (
        $user['role'] === 'developer'
        && $currentRole !== 'developer'
    ) {
        $_SESSION['message'] = 'لا يمكن حذف حساب مبرمج إلا بواسطة مبرمج.';
        header('Location: users.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | منع حذف آخر مبرمج
    |--------------------------------------------------------------------------
    */

    if ($user['role'] === 'developer') {
        $developersCount = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM users
             WHERE role = 'developer'"
        )->fetchColumn();

        if ($developersCount <= 1) {
            $_SESSION['message'] = 'لا يمكن حذف آخر مبرمج في النظام.';
            header('Location: users.php');
            exit;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | منع حذف آخر مدير إذا لم يوجد مبرمج آخر
    |--------------------------------------------------------------------------
    */

    if ($user['role'] === 'admin') {
        $adminsCount = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM users
             WHERE role = 'admin'"
        )->fetchColumn();

        $developersCount = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM users
             WHERE role = 'developer'"
        )->fetchColumn();

        if ($adminsCount <= 1 && $developersCount === 0) {
            $_SESSION['message'] = 'لا يمكن حذف آخر مدير في النظام.';
            header('Location: users.php');
            exit;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | فحص ارتباط المستخدم بالمبيعات
    |--------------------------------------------------------------------------
    */

    $salesCountStmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM sales
         WHERE user_id = :user_id'
    );

    $salesCountStmt->execute([
        'user_id' => $userId
    ]);

    $salesCount = (int) $salesCountStmt->fetchColumn();

    if ($salesCount > 0) {
        $_SESSION['message'] =
            'لا يمكن حذف المستخدم لأنه مرتبط بفواتير سابقة. '
            . 'يمكن تغيير صلاحياته بدلًا من حذفه.';

        header('Location: users.php');
        exit;
    }

    $check = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE created_by = :id');
    $check->execute(['id'=>$userId]);
    if ((int)$check->fetchColumn() > 0) {
        $_SESSION['message'] = 'لا يمكن حذف مستخدم مرتبط بحجوزات سابقة.';
        header('Location: users.php'); exit;
    }

    $deleteStmt = $pdo->prepare(
        'DELETE FROM users
         WHERE id = :id'
    );

    $deleteStmt->execute([
        'id' => $userId
    ]);

    $_SESSION['message'] = 'تم حذف المستخدم بنجاح.';

} catch (PDOException $e) {
    error_log($e->getMessage());
    $_SESSION['message'] = 'تعذر حذف المستخدم.';
}

header('Location: users.php');
exit;