<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| الإحصائيات العامة
|--------------------------------------------------------------------------
*/

$productCount = (int) $pdo
    ->query('SELECT COUNT(*) FROM products')
    ->fetchColumn();

$customerCount = (int) $pdo
    ->query('SELECT COUNT(*) FROM customers')
    ->fetchColumn();

$lowStockCount = (int) $pdo
    ->query('SELECT COUNT(*) FROM products WHERE quantity <= 5')
    ->fetchColumn();

/*
|--------------------------------------------------------------------------
| إحصائيات اليوم
|--------------------------------------------------------------------------
*/

$todaySalesStmt = $pdo->query(
    'SELECT
        COUNT(*) AS invoices_count,
        COALESCE(SUM(total_amount), 0) AS total_amount
     FROM sales
     WHERE DATE(created_at) = CURDATE()'
);

$todaySales = $todaySalesStmt->fetch();

$todayInvoicesCount = (int) ($todaySales['invoices_count'] ?? 0);
$todaySalesTotal = (float) ($todaySales['total_amount'] ?? 0);

/*
|--------------------------------------------------------------------------
| مبيعات الشهر الحالي
|--------------------------------------------------------------------------
*/

$monthSalesStmt = $pdo->query(
    'SELECT COALESCE(SUM(total_amount), 0)
     FROM sales
     WHERE YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())'
);

$monthSalesTotal = (float) $monthSalesStmt->fetchColumn();

/*
|--------------------------------------------------------------------------
| آخر المبيعات
|--------------------------------------------------------------------------
*/

$latestSales = $pdo->query(
    'SELECT
        s.id,
        s.total_amount,
        s.created_at,
        u.username,
        c.name AS customer_name
     FROM sales s
     LEFT JOIN users u
        ON u.id = s.user_id
     LEFT JOIN customers c
        ON c.id = s.customer_id
     ORDER BY s.id DESC
     LIMIT 7'
)->fetchAll();

/*
|--------------------------------------------------------------------------
| المنتجات منخفضة المخزون
|--------------------------------------------------------------------------
*/

$lowStockProducts = $pdo->query(
    'SELECT
        id,
        name,
        barcode,
        quantity
     FROM products
     WHERE quantity <= 5
     ORDER BY quantity ASC, name ASC
     LIMIT 6'
)->fetchAll();

/*
|--------------------------------------------------------------------------
| أكثر المنتجات مبيعاً
|--------------------------------------------------------------------------
*/

$topProducts = $pdo->query(
    'SELECT
        p.id,
        p.name,
        SUM(sd.quantity) AS sold_quantity,
        SUM(sd.quantity * sd.price_at_sale) AS sales_total
     FROM sales_details sd
     INNER JOIN products p
        ON p.id = sd.product_id
     GROUP BY p.id, p.name
     ORDER BY sold_quantity DESC
     LIMIT 5'
)->fetchAll();

function formatDateTime(string $date): string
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

    <title>لوحة التحكم</title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >
</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container dashboard-page">

    <!-- عنوان الصفحة -->

    <div class="dashboard-heading">

        <div>
            <h1>لوحة التحكم</h1>

            <p>
                نظرة سريعة على المبيعات والمخزون وأداء المتجر
            </p>
        </div>

        <a href="sale_create.php" class="button dashboard-sale-button">
            <span>＋</span>
            فاتورة جديدة
        </a>

    </div>

    <!-- بطاقات الإحصائيات -->

    <section class="dashboard-stats">

        <div class="dashboard-stat-card blue">

            <div class="stat-card-content">
                <span class="stat-label">مبيعات اليوم</span>

                <strong>
                    <?= number_format($todaySalesTotal, 2) ?>
                </strong>

                <small>
                    <?= $todayInvoicesCount ?> فاتورة اليوم
                </small>
            </div>

            <div class="stat-icon">
                $
            </div>

        </div>

        <div class="dashboard-stat-card green">

            <div class="stat-card-content">
                <span class="stat-label">مبيعات الشهر</span>

                <strong>
                    <?= number_format($monthSalesTotal, 2) ?>
                </strong>

                <small>الشهر الحالي</small>
            </div>

            <div class="stat-icon">
                ↗
            </div>

        </div>

        <div class="dashboard-stat-card purple">

            <div class="stat-card-content">
                <span class="stat-label">المنتجات</span>

                <strong>
                    <?= $productCount ?>
                </strong>

                <small>منتج مسجل</small>
            </div>

            <div class="stat-icon">
                ▦
            </div>

        </div>

        <div class="dashboard-stat-card orange">

            <div class="stat-card-content">
                <span class="stat-label">الزبائن</span>

                <strong>
                    <?= $customerCount ?>
                </strong>

                <small>زبون مسجل</small>
            </div>

            <div class="stat-icon">
                ♙
            </div>

        </div>

    </section>

    <!-- تنبيه المخزون -->

    <?php if ($lowStockCount > 0): ?>

        <section class="stock-alert">

            <div class="stock-alert-icon">
                !
            </div>

            <div class="stock-alert-content">
                <strong>تنبيه المخزون</strong>

                <p>
                    يوجد
                    <b><?= $lowStockCount ?></b>
                    منتجًا وصلت كميته إلى 5 قطع أو أقل.
                </p>
            </div>

            <a href="products.php" class="stock-alert-link">
                عرض المنتجات
            </a>

        </section>

    <?php endif; ?>

    <!-- المحتوى الرئيسي -->

    <div class="dashboard-grid">

        <!-- آخر المبيعات -->

        <section class="panel dashboard-main-panel">

            <div class="panel-header">

                <div>
                    <h2>آخر المبيعات</h2>
                    <p>أحدث الفواتير المسجلة في النظام</p>
                </div>

                <a href="sales.php" class="view-all-link">
                    عرض الكل
                </a>

            </div>

            <div class="table-wrap">

                <table class="dashboard-table">

                    <thead>
                        <tr>
                            <th>الفاتورة</th>
                            <th>الزبون</th>
                            <th>المستخدم</th>
                            <th>الإجمالي</th>
                            <th>التاريخ</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($latestSales as $sale): ?>

                        <tr>

                            <td>
                                <span class="invoice-number">
                                    #<?= (int) $sale['id'] ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $sale['customer_name'] ?? 'زبون نقدي',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $sale['username'] ?? '-',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <strong class="sale-amount">
                                    <?= number_format(
                                        (float) $sale['total_amount'],
                                        2
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    formatDateTime($sale['created_at']),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <a
                                    class="table-action"
                                    href="sale_view.php?id=<?= (int) $sale['id'] ?>"
                                >
                                    عرض
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$latestSales): ?>

                        <tr>
                            <td colspan="6" class="empty-state">
                                لا توجد مبيعات مسجلة بعد.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- العمود الجانبي -->

        <aside class="dashboard-sidebar">

            <!-- أكثر المنتجات مبيعاً -->

            <section class="panel sidebar-panel">

                <div class="panel-header">

                    <div>
                        <h2>الأكثر مبيعًا</h2>
                        <p>أفضل المنتجات حسب الكمية</p>
                    </div>

                </div>

                <div class="top-products-list">

                    <?php foreach ($topProducts as $index => $product): ?>

                        <div class="top-product-item">

                            <span class="product-rank">
                                <?= $index + 1 ?>
                            </span>

                            <div class="top-product-info">

                                <strong>
                                    <?= htmlspecialchars(
                                        $product['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <small>
                                    <?= (int) $product['sold_quantity'] ?>
                                    قطعة مباعة
                                </small>

                            </div>

                            <span class="top-product-total">
                                <?= number_format(
                                    (float) $product['sales_total'],
                                    2
                                ) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                    <?php if (!$topProducts): ?>

                        <div class="empty-card">
                            لا توجد بيانات مبيعات كافية.
                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- المخزون المنخفض -->

            <section class="panel sidebar-panel">

                <div class="panel-header">

                    <div>
                        <h2>المخزون المنخفض</h2>
                        <p>منتجات تحتاج إلى إعادة تعبئة</p>
                    </div>

                </div>

                <div class="low-stock-list">

                    <?php foreach ($lowStockProducts as $product): ?>

                        <a
                            href="products.php?edit=<?= (int) $product['id'] ?>"
                            class="low-stock-item"
                        >

                            <div>

                                <strong>
                                    <?= htmlspecialchars(
                                        $product['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <small>
                                    <?= htmlspecialchars(
                                        $product['barcode'] ?? 'بدون باركود',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </small>

                            </div>

                            <span class="stock-badge">
                                <?= (int) $product['quantity'] ?>
                            </span>

                        </a>

                    <?php endforeach; ?>

                    <?php if (!$lowStockProducts): ?>

                        <div class="empty-card success-empty">
                            المخزون بحالة جيدة.
                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </aside>

    </div>

</main>

</body>
</html>