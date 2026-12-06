<?php

require_once __DIR__ . '/auth_check.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? 'employee';

$roleNames = [
    'employee' => 'موظف',
    'admin' => 'مدير النظام',
    'developer' => 'مبرمج النظام'
];

$roleName = $roleNames[$role] ?? 'موظف';

function activePage(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}
?>

<header class="topbar">
    <div class="topbar-inner">

        <a href="dashboard.php" class="brand">
            <span class="brand-logo">🎁</span>

            <span class="brand-content">
                <strong>محل هداية</strong>
                <small>نظام إدارة المبيعات</small>
            </span>
        </a>

        <nav class="main-nav">

            <a href="dashboard.php" class="<?= activePage('dashboard.php', $currentPage) ?>">
                الرئيسية
            </a>

            <a href="products.php" class="<?= activePage('products.php', $currentPage) ?>">
                المنتجات
            </a>

            <a href="customers.php" class="<?= activePage('customers.php', $currentPage) ?>">
                الزبائن
            </a>

            <a href="sales.php" class="<?= activePage('sales.php', $currentPage) ?>">
                المبيعات
            </a>
            <a href="reservations.php" class="<?= activePage(
                'reservations.php',
                $currentPage
            ) ?>">
                الحجوزات
            </a>
            <a href="sale_create.php" class="new-sale <?= activePage(
                'sale_create.php',
                $currentPage
            ) ?>">
                فاتورة جديدة
            </a>
            <?php if (
                in_array(
                    $role,
                    ['admin', 'developer'],
                    true
                )
            ): ?>

                <a href="reports.php" class="<?= activePage('reports.php', $currentPage) ?>">التقارير</a>

            <?php endif; ?>

            <?php if (
                in_array(
                    $role,
                    ['admin', 'developer'],
                    true
                )
            ): ?>

                <a href="users.php" class="<?= activePage(
                    'users.php',
                    $currentPage
                ) ?>">
                    المستخدمون
                </a>

            <?php endif; ?>

        </nav>

        <div class="header-user">

            <div class="user-text">

                <strong>
                    <?= htmlspecialchars(
                        $username,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

                <small>
                    <?= htmlspecialchars(
                        $roleName,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </small>

            </div>

            <div class="user-avatar">

                <?= htmlspecialchars(
                    mb_substr($username, 0, 1),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

            <form method="POST" action="logout.php" class="inline-action" onsubmit="return confirm('هل تريد تسجيل الخروج؟')">
                <?= csrf_field() ?>
                <button type="submit" class="logout-button">خروج</button>
            </form>

        </div>

    </div>
</header>