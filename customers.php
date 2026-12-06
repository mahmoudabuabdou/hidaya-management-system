<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

/*
|--------------------------------------------------------------------------
| بيانات تعديل الزبون
|--------------------------------------------------------------------------
*/

$editCustomer = null;

if (isset($_GET['edit'])) {
    $customerId = (int) $_GET['edit'];

    if ($customerId > 0) {
        $stmt = $pdo->prepare(
            'SELECT id, name, phone, created_at
             FROM customers
             WHERE id = :id
             LIMIT 1'
        );

        $stmt->execute([
            'id' => $customerId
        ]);

        $editCustomer = $stmt->fetch();
    }
}

/*
|--------------------------------------------------------------------------
| البحث والترتيب
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

$allowedSorts = [
    'newest',
    'oldest',
    'name',
    'most_purchases',
    'most_invoices'
];

if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '
        (
            c.name LIKE :search_name
            OR c.phone LIKE :search_phone
        )
    ';

    $params['search_name'] = '%' . $search . '%';
    $params['search_phone'] = '%' . $search . '%';
}

$orderBy = match ($sort) {
    'oldest' => 'c.id ASC',
    'name' => 'c.name ASC',
    'most_purchases' => 'total_purchases DESC, c.id DESC',
    'most_invoices' => 'invoices_count DESC, c.id DESC',
    default => 'c.id DESC'
};

/*
|--------------------------------------------------------------------------
| جلب الزبائن مع معلومات مشترياتهم
|--------------------------------------------------------------------------
*/

$sql = '
    SELECT
        c.id,
        c.name,
        c.phone,
        c.created_at,
        COUNT(s.id) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_purchases,
        MAX(s.created_at) AS last_purchase_date
    FROM customers c
    LEFT JOIN sales s
        ON s.customer_id = c.id
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= '
    GROUP BY
        c.id,
        c.name,
        c.phone,
        c.created_at
    ORDER BY ' . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$customers = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| الإحصائيات العامة
|--------------------------------------------------------------------------
*/

$customerStats = $pdo->query(
    'SELECT
        COUNT(*) AS total_customers,
        SUM(
            CASE
                WHEN DATE(created_at) = CURDATE() THEN 1
                ELSE 0
            END
        ) AS customers_today,
        SUM(
            CASE
                WHEN YEAR(created_at) = YEAR(CURDATE())
                 AND MONTH(created_at) = MONTH(CURDATE())
                THEN 1
                ELSE 0
            END
        ) AS customers_this_month
     FROM customers'
)->fetch();

$totalCustomers = (int) ($customerStats['total_customers'] ?? 0);
$customersToday = (int) ($customerStats['customers_today'] ?? 0);
$customersThisMonth = (int) ($customerStats['customers_this_month'] ?? 0);

$customerSalesStats = $pdo->query(
    'SELECT
        COUNT(DISTINCT customer_id) AS purchasing_customers,
        COALESCE(SUM(total_amount), 0) AS registered_customer_sales
     FROM sales
     WHERE customer_id IS NOT NULL'
)->fetch();

$purchasingCustomers = (int) (
    $customerSalesStats['purchasing_customers'] ?? 0
);

$registeredCustomerSales = (float) (
    $customerSalesStats['registered_customer_sales'] ?? 0
);

function formatCustomerDate(?string $date): string
{
    if (!$date) {
        return 'لا توجد مشتريات';
    }

    return date('Y-m-d', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة الزبائن</title>

    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>

<body>

    <?php require __DIR__ . '/header.php'; ?>

    <main class="container customers-page">

        <div class="page-heading">

            <div>
                <h1>إدارة الزبائن</h1>

                <p>
                    إضافة الزبائن ومتابعة فواتيرهم ومشترياتهم
                </p>
            </div>

            <button type="button" class="button" onclick="document.getElementById('customerForm').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            })">
                ＋ إضافة زبون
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

        <!-- إحصائيات الزبائن -->

        <section class="customer-stats">

            <div class="customer-stat-card">

                <div>
                    <span>إجمالي الزبائن</span>
                    <strong><?= $totalCustomers ?></strong>
                </div>

                <div class="customer-stat-icon blue">
                    ♙
                </div>

            </div>

            <div class="customer-stat-card">

                <div>
                    <span>زبائن لديهم مشتريات</span>
                    <strong><?= $purchasingCustomers ?></strong>
                </div>

                <div class="customer-stat-icon green">
                    ✓
                </div>

            </div>

            <div class="customer-stat-card">

                <div>
                    <span>زبائن الشهر</span>
                    <strong><?= $customersThisMonth ?></strong>
                </div>

                <div class="customer-stat-icon purple">
                    ＋
                </div>

            </div>

            <div class="customer-stat-card">

                <div>
                    <span>مبيعات الزبائن</span>

                    <strong>
                        <?= number_format(
                            $registeredCustomerSales,
                            2
                        ) ?>
                    </strong>
                </div>

                <div class="customer-stat-icon orange">
                    $
                </div>

            </div>

        </section>

        <!-- نموذج الزبون -->

        <section class="panel customer-form-panel" id="customerForm">

            <div class="panel-header">

                <div>
                    <h2>
                        <?= $editCustomer
                            ? 'تعديل بيانات الزبون'
                            : 'إضافة زبون جديد'
                            ?>
                    </h2>

                    <p>
                        <?= $editCustomer
                            ? 'عدّل بيانات الزبون ثم احفظ التغييرات.'
                            : 'أدخل اسم الزبون ورقم الهاتف لإضافته.'
                            ?>
                    </p>
                </div>

                <?php if ($editCustomer): ?>

                    <span class="editing-badge">
                        وضع التعديل
                    </span>

                <?php endif; ?>

            </div>

            <form method="POST" action="customer_save.php" class="customer-form">
            <?= csrf_field() ?>

                <input type="hidden" name="id" value="<?= (int) ($editCustomer['id'] ?? 0) ?>">

                <div class="form-group">

                    <label for="customerName">
                        اسم الزبون
                        <span class="required">*</span>
                    </label>

                    <input id="customerName" type="text" name="name" required maxlength="100"
                        placeholder="أدخل اسم الزبون" value="<?= htmlspecialchars(
                            $editCustomer['name'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

                </div>

                <div class="form-group">

                    <label for="customerPhone">
                        رقم الهاتف
                    </label>

                    <input id="customerPhone" type="tel" name="phone" maxlength="20" placeholder="مثال: 0790000000"
                        value="<?= htmlspecialchars(
                            $editCustomer['phone'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

                    <small>
                        رقم الهاتف اختياري، لكنه يساعد في البحث.
                    </small>

                </div>

                <div class="form-actions">

                    <button type="submit">
                        <?= $editCustomer
                            ? 'حفظ التعديلات'
                            : 'إضافة الزبون'
                            ?>
                    </button>

                    <?php if ($editCustomer): ?>

                        <a class="button secondary" href="customers.php">
                            إلغاء التعديل
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- قائمة الزبائن -->

        <section class="panel customers-list-panel">

            <div class="panel-header">

                <div>
                    <h2>قائمة الزبائن</h2>

                    <p>
                        تم العثور على
                        <?= count($customers) ?>
                        زبون
                    </p>
                </div>

                <?php if ($customersToday > 0): ?>

                    <span class="customers-today-badge">
                        <?= $customersToday ?>
                        زبون جديد اليوم
                    </span>

                <?php endif; ?>

            </div>

            <!-- البحث والترتيب -->

            <form method="GET" action="customers.php" class="customers-filter-form">

                <div class="customer-search-box">

                    <span class="search-icon">⌕</span>

                    <input type="search" name="search" placeholder="ابحث باسم الزبون أو رقم الهاتف..." value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                </div>

                <select name="sort">

                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>
                        الأحدث أولًا
                    </option>

                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>
                        الأقدم أولًا
                    </option>

                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>
                        الترتيب حسب الاسم
                    </option>

                    <option value="most_purchases" <?= $sort === 'most_purchases' ? 'selected' : '' ?>>
                        الأعلى مشتريات
                    </option>

                    <option value="most_invoices" <?= $sort === 'most_invoices' ? 'selected' : '' ?>>
                        الأكثر فواتير
                    </option>

                </select>

                <button type="submit">
                    بحث
                </button>

                <?php if (
                    $search !== ''
                    || $sort !== 'newest'
                ): ?>

                    <a href="customers.php" class="button secondary">
                        مسح الفلاتر
                    </a>

                <?php endif; ?>

            </form>

            <div class="table-wrap">

                <table class="customers-table">

                    <thead>

                        <tr>
                            <th>الزبون</th>
                            <th>رقم الهاتف</th>
                            <th>عدد الفواتير</th>
                            <th>إجمالي المشتريات</th>
                            <th>آخر عملية شراء</th>
                            <th>تاريخ التسجيل</th>
                            <th>الإجراءات</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($customers as $customer): ?>

                            <tr>

                                <td>

                                    <div class="customer-name-cell">

                                        <div class="customer-avatar">
                                            <?= htmlspecialchars(
                                                mb_substr(
                                                    $customer['name'],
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
                                                    $customer['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </strong>

                                            <small>
                                                رقم الزبون:
                                                #<?= (int) $customer['id'] ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>

                                <td>

                                    <?php if (!empty($customer['phone'])): ?>

                                        <a class="customer-phone" href="tel:<?= htmlspecialchars(
                                            $customer['phone'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">
                                            <?= htmlspecialchars(
                                                $customer['phone'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </a>

                                    <?php else: ?>

                                        <span class="muted-text">
                                            بدون رقم هاتف
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="customer-invoices-count">
                                        <?= (int) $customer['invoices_count'] ?>
                                    </span>

                                </td>

                                <td>

                                    <strong class="customer-purchases-total">
                                        <?= number_format(
                                            (float) $customer['total_purchases'],
                                            2
                                        ) ?>
                                    </strong>

                                </td>

                                <td>

                                    <span class="customer-last-purchase">
                                        <?= htmlspecialchars(
                                            formatCustomerDate(
                                                $customer['last_purchase_date']
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        'Y-m-d',
                                        strtotime($customer['created_at'])
                                    ) ?>

                                </td>

                                <td>

                                    <div class="customer-table-actions">

                                        <a class="customer-history-action" href="sales.php?search=<?= urlencode(
                                            $customer['name']
                                        ) ?>">
                                            المشتريات
                                        </a>

                                        <a class="edit-action" href="customers.php?edit=<?= (int) $customer['id'] ?>">
                                            تعديل
                                        </a>

                                        <?php if (
                                            in_array(
                                                $_SESSION['role'] ?? '',
                                                ['admin', 'developer'],
                                                true
                                            )
                                        ): ?>

                                            <form method="POST" action="customer_delete.php" class="inline-action" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
    <button type="submit" class="delete-action">حذف</button>
</form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$customers): ?>

                            <tr>

                                <td colspan="7" class="customers-empty-state">

                                    <div class="empty-icon">
                                        ♙
                                    </div>

                                    <strong>
                                        لا يوجد زبائن مطابقون
                                    </strong>

                                    <p>
                                        جرّب تغيير الاسم أو رقم الهاتف المستخدم في البحث.
                                    </p>

                                    <a href="customers.php" class="button secondary">
                                        عرض جميع الزبائن
                                    </a>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

    <?php if ($editCustomer): ?>

        <script>
            document.getElementById('customerForm')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        </script>

    <?php endif; ?>

</body>

</html>