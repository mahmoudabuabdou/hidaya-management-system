<?php

require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| الفلاتر
|--------------------------------------------------------------------------
*/

$dateFrom = trim($_GET['date_from'] ?? date('Y-m-01'));
$dateTo = trim($_GET['date_to'] ?? date('Y-m-d'));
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

$where = [
    'DATE(s.created_at) >= :date_from',
    'DATE(s.created_at) <= :date_to'
];

$params = [
    'date_from' => $dateFrom,
    'date_to' => $dateTo
];

if ($paymentMethod !== 'all') {
    $where[] = 's.payment_method = :payment_method';
    $params['payment_method'] = $paymentMethod;
}

$whereSql = ' WHERE ' . implode(' AND ', $where);

/*
|--------------------------------------------------------------------------
| الإحصائيات الرئيسية
|--------------------------------------------------------------------------
*/

$statsSql = '
    SELECT
        COUNT(*) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_sales,
        COALESCE(SUM(s.discount_amount), 0) AS total_discounts,
        COALESCE(AVG(s.total_amount), 0) AS average_invoice
    FROM sales s
' . $whereSql;

$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute($params);
$stats = $statsStmt->fetch();

$invoicesCount = (int) ($stats['invoices_count'] ?? 0);
$totalSales = (float) ($stats['total_sales'] ?? 0);
$totalDiscounts = (float) ($stats['total_discounts'] ?? 0);
$averageInvoice = (float) ($stats['average_invoice'] ?? 0);

/*
|--------------------------------------------------------------------------
| المبيعات حسب طريقة الدفع
|--------------------------------------------------------------------------
*/

$paymentSql = '
    SELECT
        s.payment_method,
        COUNT(*) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_amount
    FROM sales s
' . $whereSql . '
    GROUP BY s.payment_method
    ORDER BY total_amount DESC
';

$paymentStmt = $pdo->prepare($paymentSql);
$paymentStmt->execute($params);
$paymentStats = $paymentStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| أفضل المنتجات
|--------------------------------------------------------------------------
*/

$topProductsSql = '
    SELECT
        p.id,
        p.name,
        SUM(sd.quantity) AS sold_quantity,
        SUM(sd.quantity * sd.price_at_sale) AS gross_sales
    FROM sales_details sd
    INNER JOIN sales s
        ON s.id = sd.sale_id
    INNER JOIN products p
        ON p.id = sd.product_id
' . $whereSql . '
    GROUP BY p.id, p.name
    ORDER BY sold_quantity DESC
    LIMIT 10
';

$topProductsStmt = $pdo->prepare($topProductsSql);
$topProductsStmt->execute($params);
$topProducts = $topProductsStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| أفضل الزبائن
|--------------------------------------------------------------------------
*/

$topCustomersSql = '
    SELECT
        c.id,
        c.name,
        c.phone,
        COUNT(s.id) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_purchases
    FROM sales s
    INNER JOIN customers c
        ON c.id = s.customer_id
' . $whereSql . '
    GROUP BY c.id, c.name, c.phone
    ORDER BY total_purchases DESC
    LIMIT 10
';

$topCustomersStmt = $pdo->prepare($topCustomersSql);
$topCustomersStmt->execute($params);
$topCustomers = $topCustomersStmt->fetchAll();

/*
|--------------------------------------------------------------------------
| المبيعات اليومية
|--------------------------------------------------------------------------
*/

$dailySalesSql = '
    SELECT
        DATE(s.created_at) AS sale_date,
        COUNT(*) AS invoices_count,
        COALESCE(SUM(s.total_amount), 0) AS total_amount,
        COALESCE(SUM(s.discount_amount), 0) AS total_discounts
    FROM sales s
' . $whereSql . '
    GROUP BY DATE(s.created_at)
    ORDER BY sale_date DESC
';

$dailySalesStmt = $pdo->prepare($dailySalesSql);
$dailySalesStmt->execute($params);
$dailySales = $dailySalesStmt->fetchAll();

$paymentLabels = [
    'cash' => 'نقدي',
    'card' => 'بطاقة',
    'transfer' => 'تحويل'
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>التقارير</title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container reports-page">

    <div class="page-heading">

        <div>
            <h1>التقارير</h1>

            <p>
                تحليل الفواتير المسجلة والخصومات وأداء المنتجات والزبائن (لا يشمل دفعات الحجوزات)
            </p>
        </div>

        <button
            type="button"
            class="button secondary"
            onclick="window.print()"
        >
            طباعة التقرير
        </button>

    </div>

    <section class="panel reports-filter-panel no-print">

        <div class="panel-header">

            <div>
                <h2>فترة التقرير</h2>

                <p>
                    اختر الفترة الزمنية وطريقة الدفع
                </p>
            </div>

        </div>

        <form
            method="GET"
            action="reports.php"
            class="reports-filter-form"
        >

            <div class="form-group">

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
                    required
                >

            </div>

            <div class="form-group">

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
                    required
                >

            </div>

            <div class="form-group">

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

            <div class="form-actions">

                <button type="submit">
                    عرض التقرير
                </button>

                <a
                    href="reports.php"
                    class="button secondary"
                >
                    الشهر الحالي
                </a>

            </div>

        </form>

    </section>

    <div class="report-period">

        <span>
            الفترة:
        </span>

        <strong>
            <?= htmlspecialchars($dateFrom) ?>
            إلى
            <?= htmlspecialchars($dateTo) ?>
        </strong>

    </div>

    <section class="reports-stats">

        <div class="report-stat-card">

            <span>عدد الفواتير</span>

            <strong>
                <?= $invoicesCount ?>
            </strong>

        </div>

        <div class="report-stat-card">

            <span>إجمالي المبيعات</span>

            <strong>
                <?= number_format($totalSales, 2) ?>
            </strong>

        </div>

        <div class="report-stat-card">

            <span>إجمالي الخصومات</span>

            <strong>
                <?= number_format($totalDiscounts, 2) ?>
            </strong>

        </div>

        <div class="report-stat-card">

            <span>متوسط الفاتورة</span>

            <strong>
                <?= number_format($averageInvoice, 2) ?>
            </strong>

        </div>

    </section>

    <div class="reports-grid">

        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2>المبيعات حسب طريقة الدفع</h2>

                    <p>
                        توزيع إجمالي المبيعات حسب وسيلة الدفع
                    </p>
                </div>

            </div>

            <div class="payment-report-list">

                <?php foreach ($paymentStats as $payment): ?>

                    <div class="payment-report-item">

                        <div>

                            <strong>
                                <?= htmlspecialchars(
                                    $paymentLabels[
                                        $payment['payment_method']
                                    ] ?? 'غير محدد'
                                ) ?>
                            </strong>

                            <small>
                                <?= (int) $payment['invoices_count'] ?>
                                فاتورة
                            </small>

                        </div>

                        <span>
                            <?= number_format(
                                (float) $payment['total_amount'],
                                2
                            ) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

                <?php if (!$paymentStats): ?>

                    <div class="empty-card">
                        لا توجد مبيعات خلال الفترة المحددة.
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2>أفضل المنتجات</h2>

                    <p>
                        المنتجات الأعلى مبيعًا حسب عدد القطع
                    </p>
                </div>

            </div>

            <div class="table-wrap">

                <table class="reports-table">

                    <thead>

                        <tr>
                            <th>المنتج</th>
                            <th>الكمية</th>
                            <th>قيمة المبيعات</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($topProducts as $product): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $product['name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= (int) $product['sold_quantity'] ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $product['gross_sales'],
                                    2
                                ) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$topProducts): ?>

                        <tr>
                            <td colspan="3">
                                لا توجد بيانات.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

    <div class="reports-grid">

        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2>أفضل الزبائن</h2>

                    <p>
                        الزبائن الأعلى شراءً خلال الفترة
                    </p>
                </div>

            </div>

            <div class="table-wrap">

                <table class="reports-table">

                    <thead>

                        <tr>
                            <th>الزبون</th>
                            <th>الفواتير</th>
                            <th>المشتريات</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($topCustomers as $customer): ?>

                        <tr>

                            <td>

                                <strong>
                                    <?= htmlspecialchars(
                                        $customer['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <?php if (!empty($customer['phone'])): ?>

                                    <small class="report-customer-phone">
                                        <?= htmlspecialchars(
                                            $customer['phone'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= (int) $customer['invoices_count'] ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $customer['total_purchases'],
                                    2
                                ) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$topCustomers): ?>

                        <tr>
                            <td colspan="3">
                                لا توجد بيانات لزبائن مسجلين.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2>التقرير اليومي</h2>

                    <p>
                        ملخص المبيعات لكل يوم
                    </p>
                </div>

            </div>

            <div class="table-wrap">

                <table class="reports-table">

                    <thead>

                        <tr>
                            <th>التاريخ</th>
                            <th>الفواتير</th>
                            <th>الخصومات</th>
                            <th>المبيعات</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($dailySales as $day): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($day['sale_date']) ?>
                            </td>

                            <td>
                                <?= (int) $day['invoices_count'] ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $day['total_discounts'],
                                    2
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format(
                                        (float) $day['total_amount'],
                                        2
                                    ) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$dailySales): ?>

                        <tr>
                            <td colspan="4">
                                لا توجد بيانات خلال الفترة.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </div>

</main>

</body>
</html>