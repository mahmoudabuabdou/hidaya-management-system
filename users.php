<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| الرسائل
|--------------------------------------------------------------------------
*/

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

/*
|--------------------------------------------------------------------------
| المستخدم المراد تعديله
|--------------------------------------------------------------------------
*/

$editUser = null;

if (isset($_GET['edit'])) {
    $editUserId = (int) $_GET['edit'];

    if ($editUserId > 0) {
        $editStmt = $pdo->prepare(
            'SELECT id, username, role
             FROM users
             WHERE id = :id
             LIMIT 1'
        );

        $editStmt->execute([
            'id' => $editUserId
        ]);

        $editUser = $editStmt->fetch();
        if ($editUser && $editUser['role'] === 'developer' && $_SESSION['role'] !== 'developer') { $editUser = null; }
    }
}

/*
|--------------------------------------------------------------------------
| البحث
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? 'all';

$allowedRoles = [
    'all',
    'employee',
    'admin',
    'developer'
];

if (!in_array($roleFilter, $allowedRoles, true)) {
    $roleFilter = 'all';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'username LIKE :search_username';

    $params['search_username'] =
        '%' . $search . '%';
}

if ($roleFilter !== 'all') {
    $where[] = 'role = :role';

    $params['role'] = $roleFilter;
}

/*
|--------------------------------------------------------------------------
| جلب المستخدمين
|--------------------------------------------------------------------------
*/

$sql = '
    SELECT
        id,
        username,
        role,
        created_at
    FROM users
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| إحصائيات المستخدمين
|--------------------------------------------------------------------------
*/

$userStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_users,

        SUM(
            CASE
                WHEN role = 'employee' THEN 1
                ELSE 0
            END
        ) AS employees_count,

        SUM(
            CASE
                WHEN role = 'admin' THEN 1
                ELSE 0
            END
        ) AS admins_count,

        SUM(
            CASE
                WHEN role = 'developer' THEN 1
                ELSE 0
            END
        ) AS developers_count

     FROM users"
)->fetch();

$totalUsers = (int) (
    $userStats['total_users'] ?? 0
);

$employeesCount = (int) (
    $userStats['employees_count'] ?? 0
);

$adminsCount = (int) (
    $userStats['admins_count'] ?? 0
);

$developersCount = (int) (
    $userStats['developers_count'] ?? 0
);

/*
|--------------------------------------------------------------------------
| أسماء الصلاحيات
|--------------------------------------------------------------------------
*/

$roleNames = [
    'employee' => 'موظف',
    'admin' => 'مدير النظام',
    'developer' => 'مبرمج النظام'
];

function formatUserDate(string $date): string
{
    return date(
        'Y-m-d h:i A',
        strtotime($date)
    );
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>إدارة المستخدمين</title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container users-page">

    <div class="page-heading">

        <div>
            <h1>إدارة المستخدمين</h1>

            <p>
                إضافة المستخدمين وتعديل بياناتهم وصلاحياتهم
            </p>
        </div>

        <button
            type="button"
            class="button"
            onclick="document.getElementById('userForm').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            })"
        >
            ＋ إضافة مستخدم
        </button>

    </div>

    <?php if ($message !== ''): ?>

        <div class="alert success">

            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <!-- إحصائيات المستخدمين -->

    <section class="users-stats">

        <div class="user-stat-card">

            <div>
                <span>إجمالي المستخدمين</span>
                <strong><?= $totalUsers ?></strong>
            </div>

            <div class="user-stat-icon blue">
                ♙
            </div>

        </div>

        <div class="user-stat-card">

            <div>
                <span>الموظفون</span>
                <strong><?= $employeesCount ?></strong>
            </div>

            <div class="user-stat-icon green">
                E
            </div>

        </div>

        <div class="user-stat-card">

            <div>
                <span>المديرون</span>
                <strong><?= $adminsCount ?></strong>
            </div>

            <div class="user-stat-icon orange">
                A
            </div>

        </div>

        <div class="user-stat-card">

            <div>
                <span>المبرمجون</span>
                <strong><?= $developersCount ?></strong>
            </div>

            <div class="user-stat-icon purple">
                D
            </div>

        </div>

    </section>

    <!-- نموذج الإضافة أو التعديل -->

    <section
        class="panel user-form-panel"
        id="userForm"
    >

        <div class="panel-header">

            <div>

                <h2>
                    <?= $editUser
                        ? 'تعديل المستخدم'
                        : 'إضافة مستخدم جديد'
                    ?>
                </h2>

                <p>
                    <?= $editUser
                        ? 'عدّل بيانات المستخدم واترك كلمة المرور فارغة إذا لم ترغب بتغييرها.'
                        : 'أدخل اسم المستخدم وكلمة المرور وحدد نوع الصلاحية.'
                    ?>
                </p>

            </div>

            <?php if ($editUser): ?>

                <span class="editing-badge">
                    وضع التعديل
                </span>

            <?php endif; ?>

        </div>

        <form
            method="POST"
            action="<?= $editUser
                ? 'user_update.php'
                : 'user_save.php'
            ?>"
            class="user-form"
            autocomplete="off"
        >
            <?= csrf_field() ?>

            <?php if ($editUser): ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $editUser['id'] ?>"
                >

            <?php endif; ?>

            <div class="form-group">

                <label for="newUsername">
                    اسم المستخدم
                    <span class="required">*</span>
                </label>

                <input
                    id="newUsername"
                    type="text"
                    name="username"
                    required
                    maxlength="50"
                    autocomplete="off"
                    placeholder="أدخل اسم المستخدم"
                    value="<?= htmlspecialchars(
                        $editUser['username'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="form-group">

                <label for="newPassword">

                    <?= $editUser
                        ? 'كلمة المرور الجديدة'
                        : 'كلمة المرور'
                    ?>

                    <?php if (!$editUser): ?>
                        <span class="required">*</span>
                    <?php endif; ?>

                </label>

                <input
                    id="newPassword"
                    type="password"
                    name="password"
                    <?= $editUser ? '' : 'required' ?>
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="<?= $editUser
                        ? 'اتركها فارغة إذا لم ترد تغييرها'
                        : '6 أحرف على الأقل'
                    ?>"
                >

                <small>

                    <?= $editUser
                        ? 'لن تتغير كلمة المرور إذا تركت الحقل فارغًا.'
                        : 'يجب ألا تقل كلمة المرور عن 6 أحرف.'
                    ?>

                </small>

            </div>

            <div class="form-group">

                <label for="userRole">
                    نوع المستخدم
                    <span class="required">*</span>
                </label>

                <select
                    id="userRole"
                    name="role"
                    required
                >

                    <option
                        value="employee"
                        <?= (
                            $editUser['role']
                            ?? 'employee'
                        ) === 'employee'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        موظف
                    </option>

                    <option
                        value="admin"
                        <?= (
                            $editUser['role']
                            ?? ''
                        ) === 'admin'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        مدير النظام
                    </option>

                    <?php if ($_SESSION['role'] === 'developer'): ?>
                    <option
                        value="developer"
                        <?= (
                            $editUser['role']
                            ?? ''
                        ) === 'developer'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        مبرمج النظام
                    </option>
                    <?php endif; ?>

                </select>

            </div>

            <div class="user-role-help">

                <div class="role-help-item employee">

                    <strong>موظف</strong>

                    <span>
                        البيع وإدارة المنتجات والزبائن حسب الصلاحيات.
                    </span>

                </div>

                <div class="role-help-item admin">

                    <strong>مدير</strong>

                    <span>
                        إدارة المستخدمين والمنتجات والمبيعات.
                    </span>

                </div>

                <div class="role-help-item developer">

                    <strong>مبرمج</strong>

                    <span>
                        أعلى صلاحية للوصول إلى جميع أجزاء النظام.
                    </span>

                </div>

            </div>

            <div class="form-actions">

                <button type="submit">

                    <?= $editUser
                        ? 'حفظ التعديلات'
                        : 'إضافة المستخدم'
                    ?>

                </button>

                <?php if ($editUser): ?>

                    <a
                        href="users.php"
                        class="button secondary"
                    >
                        إلغاء التعديل
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>

    <!-- قائمة المستخدمين -->

    <section class="panel users-list-panel">

        <div class="panel-header">

            <div>
                <h2>قائمة المستخدمين</h2>

                <p>
                    تم العثور على
                    <?= count($users) ?>
                    مستخدم
                </p>
            </div>

        </div>

        <form
            method="GET"
            action="users.php"
            class="users-filter-form"
        >

            <div class="user-search-box">

                <span class="search-icon">⌕</span>

                <input
                    type="search"
                    name="search"
                    placeholder="ابحث باسم المستخدم..."
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <select name="role">

                <option
                    value="all"
                    <?= $roleFilter === 'all'
                        ? 'selected'
                        : ''
                    ?>
                >
                    جميع الصلاحيات
                </option>

                <option
                    value="employee"
                    <?= $roleFilter === 'employee'
                        ? 'selected'
                        : ''
                    ?>
                >
                    الموظفون
                </option>

                <option
                    value="admin"
                    <?= $roleFilter === 'admin'
                        ? 'selected'
                        : ''
                    ?>
                >
                    المديرون
                </option>

                <option
                    value="developer"
                    <?= $roleFilter === 'developer'
                        ? 'selected'
                        : ''
                    ?>
                >
                    المبرمجون
                </option>

            </select>

            <button type="submit">
                بحث
            </button>

            <?php if (
                $search !== ''
                || $roleFilter !== 'all'
            ): ?>

                <a
                    href="users.php"
                    class="button secondary"
                >
                    مسح الفلاتر
                </a>

            <?php endif; ?>

        </form>

        <div class="table-wrap">

            <table class="users-table">

                <thead>

                    <tr>
                        <th>المستخدم</th>
                        <th>الصلاحية</th>
                        <th>تاريخ الإنشاء</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($users as $user): ?>

                    <?php
                    $userRole = $user['role'];

                    $userRoleName =
                        $roleNames[$userRole]
                        ?? 'موظف';

                    $isCurrentUser =
                        (int) $user['id']
                        === (int) (
                            $_SESSION['user_id']
                            ?? 0
                        );
                    ?>

                    <tr>

                        <td>

                            <div class="user-name-cell">

                                <div class="user-list-avatar">

                                    <?= htmlspecialchars(
                                        mb_substr(
                                            $user['username'],
                                            0,
                                            1
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>

                                <div>

                                    <strong>

                                        <?= htmlspecialchars(
                                            $user['username'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </strong>

                                    <small>
                                        رقم المستخدم:
                                        #<?= (int) $user['id'] ?>
                                    </small>

                                </div>

                            </div>

                        </td>

                        <td>

                            <span
                                class="user-role-badge <?= htmlspecialchars(
                                    $userRole,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                                <?= htmlspecialchars(
                                    $userRoleName,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </td>

                        <td>

                            <span class="user-created-date">

                                <?= htmlspecialchars(
                                    formatUserDate(
                                        $user['created_at']
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </td>

                        <td>

                            <?php if ($isCurrentUser): ?>

                                <span class="current-user-badge">
                                    حسابك الحالي
                                </span>

                            <?php else: ?>

                                <span class="active-user-badge">
                                    نشط
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <div class="table-actions">

                                <a
                                    class="edit-action"
                                    href="users.php?edit=<?= (int) $user['id'] ?>#userForm"
                                >
                                    تعديل
                                </a>

                                <?php if (!$isCurrentUser): ?>

                                    <form method="POST" action="user_delete.php" class="inline-action" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
    <button type="submit" class="delete-action">حذف</button>
</form>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$users): ?>

                    <tr>

                        <td
                            colspan="5"
                            class="users-empty-state"
                        >

                            <div class="empty-icon">
                                ♙
                            </div>

                            <strong>
                                لم يتم العثور على مستخدمين
                            </strong>

                            <p>
                                جرّب تغيير اسم المستخدم أو فلتر الصلاحية.
                            </p>

                            <a
                                href="users.php"
                                class="button secondary"
                            >
                                عرض جميع المستخدمين
                            </a>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<?php if ($editUser): ?>

<script>
    document.getElementById('userForm')?.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
</script>

<?php endif; ?>

</body>
</html>