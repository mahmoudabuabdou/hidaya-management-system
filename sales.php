<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| الفلاتر
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$paymentMethod = $_GET['payment_method'] ?? 'all';

$allowedPaymentMethods = [
    'all',
    'cash',
    'card',
    'transfer'
];

if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
    $paymentMethod = 'all';
}

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '
        (
            CAST(s.id AS CHAR) LIKE :search_invoice
            OR c.name LIKE :search_customer
            OR c.phone LIKE :search_phone
            OR u.username LIKE :search_user
        )
    ';

    $searchValue = '%' . $search . '%';

    $params['search_invoice'] = $searchValue;
    $params['search_customer'] = $searchValue;
    $params['search_phone'] = $searchValue;
    $params['search_user'] = $searchValue;
}

if ($dateFrom !== '') {
    $where[] = 'DATE(s.created_at) >= :date_from';
    $params['date_from'] = $dateFrom;
}

if ($dateTo !== '') {
    $where[] = 'DATE(s.created_at) <= :date_to';
    $params['date_to'] = $dateTo;
}

if ($paymentMethod !== 'all') {
    $where[] = 's.payment_method = :payment_method';
    $params['payment_method'] = $paymentMethod;
}

/*
|--------------------------------------------------------------------------
| جلب المبيعات
|--------------------------------------------------------------------------
*/

$sql = '
    SELECT
        s.id,
        s.total_amount,
        s.discount_amount,
        s.payment_method,
        s.created_at,
        u.username,
        c.name AS customer_name,
        c.phone AS customer_phone
    FROM sales s
    LEFT JOIN users u
        ON u.id = s.user_id
    LEFT JOIN customers c
        ON c.id = s.customer_id
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY s.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$sales = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| الإحصائيات حسب الفلاتر الحالية
|--------------------------------------------------------------------------
*/

$statsSql = '
    SELECT
        COUNT(*) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_sales,
        COALESCE(SUM(s.discount_amount), 0) AS total_discounts,
        COALESCE(AVG(s.total_amount), 0) AS average_invoice
    FROM sales s
    LEFT JOIN users u
        ON u.id = s.user_id
    LEFT JOIN customers c
        ON c.id = s.customer_id
';

if ($where) {
    $statsSql .= ' WHERE ' . implode(' AND ', $where);
}

$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute($params);

$salesStats = $statsStmt->fetch();

$invoicesCount = (int) ($salesStats['invoices_count'] ?? 0);
$totalSales = (float) ($salesStats['total_sales'] ?? 0);
$totalDiscounts = (float) ($salesStats['total_discounts'] ?? 0);
$averageInvoice = (float) ($salesStats['average_invoice'] ?? 0);

$paymentMethodLabels = [
    'cash' => 'نقدي',
    'card' => 'بطاقة',
    'transfer' => 'تحويل'
];

function formatSaleDate(string $date): string
{
    return date('Y-m-d h:i A', strtotime($date));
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

    <title>المبيعات</title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container sales-page">

    <div class="page-heading">

        <div>
            <h1>المبيعات</h1>

            <p>
                متابعة الفواتير والمدفوعات والخصومات
            </p>
        </div>

        <a
            class="button"
            href="sale_create.php"
        >
            ＋ فاتورة جديدة
        </a>

    </div>

    <!-- إحصائيات المبيعات -->

    <section class="sales-stats">

        <div class="sales-stat-card">

            <div>
                <span>عدد الفواتير</span>
                <strong><?= $invoicesCount ?></strong>
            </div>

            <div class="sales-stat-icon blue">
                #
            </div>

        </div>

        <div class="sales-stat-card">

            <div>
                <span>إجمالي المبيعات</span>

                <strong>
                    <?= number_format($totalSales, 2) ?>
                </strong>
            </div>

            <div class="sales-stat-icon green">
                $
            </div>

        </div>

        <div class="sales-stat-card">

            <div>
                <span>إجمالي الخصومات</span>

                <strong>
                    <?= number_format($totalDiscounts, 2) ?>
                </strong>
            </div>

            <div class="sales-stat-icon orange">
                %
            </div>

        </div>

        <div class="sales-stat-card">

            <div>
                <span>متوسط الفاتورة</span>

                <strong>
                    <?= number_format($averageInvoice, 2) ?>
                </strong>
            </div>

            <div class="sales-stat-icon purple">
                ≈
            </div>

        </div>

    </section>

    <!-- الفلاتر -->

    <section class="panel sales-filter-panel">

        <div class="panel-header">

            <div>
                <h2>البحث والتصفية</h2>

                <p>
                    ابحث برقم الفاتورة أو اسم الزبون أو الموظف
                </p>
            </div>

        </div>

        <form
            method="GET"
            action="sales.php"
            class="sales-filter-form"
        >

            <div class="sales-search-box">

                <span class="search-icon">⌕</span>

                <input
                    type="search"
                    name="search"
                    placeholder="رقم الفاتورة، الزبون، الهاتف أو الموظف..."
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="sales-filter-group">

                <label for="dateFrom">
                    من تاريخ
                </label>

                <input
                    id="dateFrom"
                    type="date"
                    name="date_from"
                    value="<?= htmlspecialchars(
                        $dateFrom,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="sales-filter-group">

                <label for="dateTo">
                    إلى تاريخ
                </label>

                <input
                    id="dateTo"
                    type="date"
                    name="date_to"
                    value="<?= htmlspecialchars(
                        $dateTo,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="sales-filter-group">

                <label for="paymentMethod">
                    طريقة الدفع
                </label>

                <select
                    id="paymentMethod"
                    name="payment_method"
                >

                    <option
                        value="all"
                        <?= $paymentMethod === 'all'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        جميع الطرق
                    </option>

                    <option
                        value="cash"
                        <?= $paymentMethod === 'cash'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        نقدي
                    </option>

                    <option
                        value="card"
                        <?= $paymentMethod === 'card'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        بطاقة
                    </option>

                    <option
                        value="transfer"
                        <?= $paymentMethod === 'transfer'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        تحويل
                    </option>

                </select>

            </div>

            <div class="sales-filter-actions">

                <button type="submit">
                    تطبيق الفلاتر
                </button>

                <?php if (
                    $search !== ''
                    || $dateFrom !== ''
                    || $dateTo !== ''
                    || $paymentMethod !== 'all'
                ): ?>

                    <a
                        href="sales.php"
                        class="button secondary"
                    >
                        مسح الفلاتر
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>

    <!-- جدول المبيعات -->

    <section class="panel sales-list-panel">

        <div class="panel-header">

            <div>
                <h2>قائمة الفواتير</h2>

                <p>
                    تم العثور على
                    <?= count($sales) ?>
                    فاتورة
                </p>
            </div>

        </div>

        <div class="table-wrap">

            <table class="sales-table">

                <thead>

                    <tr>
                        <th>رقم الفاتورة</th>
                        <th>الزبون</th>
                        <th>الموظف</th>
                        <th>طريقة الدفع</th>
                        <th>الخصم</th>
                        <th>الإجمالي النهائي</th>
                        <th>التاريخ</th>
                        <th>الإجراءات</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($sales as $sale): ?>

                    <?php
                    $paymentLabel =
                        $paymentMethodLabels[
                            $sale['payment_method']
                        ] ?? 'نقدي';
                    ?>

                    <tr>

                        <td>

                            <span class="sale-invoice-number">
                                #<?= (int) $sale['id'] ?>
                            </span>

                        </td>

                        <td>

                            <div class="sale-customer-cell">

                                <strong>
                                    <?= htmlspecialchars(
                                        $sale['customer_name']
                                            ?? 'زبون نقدي',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <?php if (!empty($sale['customer_phone'])): ?>

                                    <small>
                                        <?= htmlspecialchars(
                                            $sale['customer_phone'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>

                                <?php endif; ?>

                            </div>

                        </td>

                        <td>

                            <?= htmlspecialchars(
                                $sale['username'] ?? '-',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td>

                            <span
                                class="payment-badge <?= htmlspecialchars(
                                    $sale['payment_method'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                                <?= htmlspecialchars(
                                    $paymentLabel,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        </td>

                        <td>

                            <span class="sale-discount-amount">
                                <?= number_format(
                                    (float) $sale['discount_amount'],
                                    2
                                ) ?>
                            </span>

                        </td>

                        <td>

                            <strong class="sale-final-amount">
                                <?= number_format(
                                    (float) $sale['total_amount'],
                                    2
                                ) ?>
                            </strong>

                        </td>

                        <td>

                            <span class="sale-date">
                                <?= htmlspecialchars(
                                    formatSaleDate(
                                        $sale['created_at']
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                        </td>

                        <td>

                            <div class="sales-table-actions">

                                <a
                                    class="view-sale-action"
                                    href="sale_view.php?id=<?= (int) $sale['id'] ?>"
                                >
                                    عرض
                                </a>

                                <a
                                    class="print-sale-action"
                                    href="sale_view.php?id=<?= (int) $sale['id'] ?>&amp;print=a4"
                                    target="_blank" rel="noopener"
                                >
                                    طباعة
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$sales): ?>

                    <tr>

                        <td
                            colspan="8"
                            class="sales-empty-state"
                        >

                            <div class="empty-icon">
                                ▤
                            </div>

                            <strong>
                                لا توجد فواتير مطابقة
                            </strong>

                            <p>
                                غيّر كلمات البحث أو الفترة الزمنية.
                            </p>

                            <a
                                href="sales.php"
                                class="button secondary"
                            >
                                عرض جميع المبيعات
                            </a>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>