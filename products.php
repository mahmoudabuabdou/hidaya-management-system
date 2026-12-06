<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$editProduct = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare(
        'SELECT id, name, barcode, price, quantity
         FROM products
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        'id' => (int) $_GET['edit']
    ]);

    $editProduct = $stmt->fetch();
}

/*
|--------------------------------------------------------------------------
| البحث والفلترة
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$stockFilter = $_GET['stock'] ?? 'all';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '
        (
            name LIKE :search_name
            OR barcode LIKE :search_barcode
        )
    ';

    $params['search_name'] = '%' . $search . '%';
    $params['search_barcode'] = '%' . $search . '%';
}

if ($stockFilter === 'low') {
    $where[] = 'quantity BETWEEN 1 AND 5';
} elseif ($stockFilter === 'out') {
    $where[] = 'quantity = 0';
} elseif ($stockFilter === 'available') {
    $where[] = 'quantity > 5';
}

$sql = '
    SELECT id, name, barcode, price, quantity, created_at
    FROM products
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();
require_once __DIR__ . '/inventory.php';
foreach ($products as &$product) { $product['reserved'] = reserved_quantity($pdo,(int)$product['id']); }
unset($product);

/*
|--------------------------------------------------------------------------
| الإحصائيات
|--------------------------------------------------------------------------
*/

$productStats = $pdo->query(
    'SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(quantity), 0) AS total_quantity,
        SUM(
            CASE
                WHEN quantity BETWEEN 1 AND 5 THEN 1
                ELSE 0
            END
        ) AS low_stock,
        SUM(
            CASE
                WHEN quantity = 0 THEN 1
                ELSE 0
            END
        ) AS out_of_stock
     FROM products'
)->fetch();

$totalProducts = (int) ($productStats['total_products'] ?? 0);
$totalQuantity = (int) ($productStats['total_quantity'] ?? 0);
$lowStockCount = (int) ($productStats['low_stock'] ?? 0);
$outOfStockCount = (int) ($productStats['out_of_stock'] ?? 0);

function productStockStatus(int $quantity): array
{
    if ($quantity === 0) {
        return [
            'class' => 'out',
            'label' => 'نفد المخزون'
        ];
    }

    if ($quantity <= 5) {
        return [
            'class' => 'low',
            'label' => 'مخزون منخفض'
        ];
    }

    return [
        'class' => 'available',
        'label' => 'متوفر'
    ];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة المنتجات</title>

    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>

<body>

    <?php require __DIR__ . '/header.php'; ?>

    <main class="container products-page">

        <div class="page-heading">

            <div>
                <h1>إدارة المنتجات</h1>

                <p>
                    إضافة المنتجات ومتابعة الأسعار والمخزون الفعلي والمحجوز والمتاح
                </p>
            </div>

            <button type="button" class="button" onclick="document.getElementById('productForm').scrollIntoView({
                behavior: 'smooth'
            })">
                ＋ إضافة منتج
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

        <section class="product-stats">

            <div class="product-stat-card">

                <div>
                    <span>إجمالي المنتجات</span>
                    <strong><?= $totalProducts ?></strong>
                </div>

                <div class="product-stat-icon blue">
                    ▦
                </div>

            </div>

            <div class="product-stat-card">

                <div>
                    <span>إجمالي القطع</span>
                    <strong><?= $totalQuantity ?></strong>
                </div>

                <div class="product-stat-icon green">
                    #
                </div>

            </div>

            <div class="product-stat-card">

                <div>
                    <span>مخزون منخفض</span>
                    <strong><?= $lowStockCount ?></strong>
                </div>

                <div class="product-stat-icon orange">
                    !
                </div>

            </div>

            <div class="product-stat-card">

                <div>
                    <span>نفد المخزون</span>
                    <strong><?= $outOfStockCount ?></strong>
                </div>

                <div class="product-stat-icon red">
                    ×
                </div>

            </div>

        </section>

        <section class="panel product-form-panel" id="productForm">

            <div class="panel-header">

                <div>
                    <h2>
                        <?= $editProduct
                            ? 'تعديل المنتج'
                            : 'إضافة منتج جديد'
                            ?>
                    </h2>

                    <p>
                        <?= $editProduct
                            ? 'عدّل بيانات المنتج ثم احفظ التغييرات.'
                            : 'أدخل بيانات المنتج الأساسية لإضافته إلى المخزون.'
                            ?>
                    </p>
                </div>

                <?php if ($editProduct): ?>

                    <span class="editing-badge">
                        وضع التعديل
                    </span>

                <?php endif; ?>

            </div>

            <form method="POST" action="product_save.php" class="product-form">
            <?= csrf_field() ?>
            <?php if ($editProduct): ?>
                <input type="hidden" name="original_quantity" value="<?= (int)$editProduct['quantity'] ?>">
            <?php endif; ?>

                <input type="hidden" name="id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">

                <div class="form-group form-group-wide">

                    <label for="productName">
                        اسم المنتج
                        <span class="required">*</span>
                    </label>

                    <input id="productName" type="text" name="name" required maxlength="100"
                        placeholder="مثال: ورد أبيض" value="<?= htmlspecialchars(
                            $editProduct['name'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

                </div>

                <div class="form-group">

                    <label for="productBarcode">
                        الباركود
                    </label>

                    <input id="productBarcode" type="text" name="barcode" maxlength="50" placeholder="اختياري" value="<?= htmlspecialchars(
                        $editProduct['barcode'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                    <small>
                        يجب ألا يتكرر الباركود بين المنتجات.
                    </small>

                </div>

                <div class="form-group">

                    <label for="productPrice">
                        سعر البيع
                        <span class="required">*</span>
                    </label>

                    <div class="input-with-text">

                        <input id="productPrice" type="number" step="0.01" min="0" name="price" required
                            placeholder="0.00" value="<?= htmlspecialchars(
                                (string) ($editProduct['price'] ?? ''),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">

                        <span>د.أ</span>

                    </div>

                </div>

                <div class="form-group">

                    <label for="productQuantity">
                        الكمية
                        <span class="required">*</span>
                    </label>

                    <input id="productQuantity" type="number" min="0" name="quantity" required value="<?= htmlspecialchars(
                        (string) ($editProduct['quantity'] ?? '0'),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                </div>

                <div class="form-actions">

                    <button type="submit">

                        <?= $editProduct
                            ? 'حفظ التعديلات'
                            : 'إضافة المنتج'
                            ?>

                    </button>

                    <?php if ($editProduct): ?>

                        <a class="button secondary" href="products.php">
                            إلغاء التعديل
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

        <section class="panel products-list-panel">

            <div class="panel-header">

                <div>
                    <h2>قائمة المنتجات</h2>

                    <p>
                        تم العثور على
                        <?= count($products) ?>
                        منتج
                    </p>
                </div>

            </div>

            <form method="GET" action="products.php" class="products-filter-form">

                <div class="product-search-box">

                    <span class="search-icon">⌕</span>

                    <input type="search" name="search" placeholder="ابحث باسم المنتج أو الباركود..." value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>">

                </div>

                <select name="stock">

                    <option value="all" <?= $stockFilter === 'all'
                        ? 'selected'
                        : ''
                        ?>>
                        جميع المنتجات
                    </option>

                    <option value="available" <?= $stockFilter === 'available'
                        ? 'selected'
                        : ''
                        ?>>
                        متوفر
                    </option>

                    <option value="low" <?= $stockFilter === 'low'
                        ? 'selected'
                        : ''
                        ?>>
                        مخزون منخفض
                    </option>

                    <option value="out" <?= $stockFilter === 'out'
                        ? 'selected'
                        : ''
                        ?>>
                        نفد المخزون
                    </option>

                </select>

                <button type="submit">
                    بحث
                </button>

                <?php if (
                    $search !== ''
                    || $stockFilter !== 'all'
                ): ?>

                    <a href="products.php" class="button secondary">
                        مسح الفلاتر
                    </a>

                <?php endif; ?>

            </form>

            <div class="table-wrap">

                <table class="products-table">

                    <thead>

                        <tr>
                            <th>المنتج</th>
                            <th>الباركود</th>
                            <th>السعر</th>
                            <th>الكمية</th>
                            <th>حالة المخزون</th>
                            <th>تاريخ الإضافة</th>
                            <th>الإجراءات</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($products as $product): ?>

                            <?php
                            $stockStatus = productStockStatus(
                                (int) $product['quantity']
                            );
                            ?>

                            <tr>

                                <td>

                                    <div class="product-name-cell">

                                        <div class="product-avatar">
                                            <?= htmlspecialchars(
                                                mb_substr(
                                                    $product['name'],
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
                                                    $product['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </strong>

                                            <small>
                                                رقم المنتج:
                                                #<?= (int) $product['id'] ?>
                                            </small>
                                        </div>

                                    </div>

                                </td>

                                <td>

                                    <?php if (!empty($product['barcode'])): ?>

                                        <span class="barcode-text">
                                            <?= htmlspecialchars(
                                                $product['barcode'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="muted-text">
                                            بدون باركود
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <strong class="product-price">
                                        <?= number_format(
                                            (float) $product['price'],
                                            2
                                        ) ?>
                                    </strong>

                                </td>

                                <td>

                                    <span class="quantity-number">
                                        <?= (int) $product['quantity'] ?>
                                    </span>
                                    <small class="reserved-note">محجوز: <?= (int)$product['reserved'] ?> · متاح: <?= max(0,(int)$product['quantity']-(int)$product['reserved']) ?></small>

                                </td>

                                <td>

                                    <span class="stock-status <?= $stockStatus['class'] ?>">
                                        <?= $stockStatus['label'] ?>
                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        'Y-m-d',
                                        strtotime($product['created_at'])
                                    ) ?>

                                </td>

                                <td>

                                    <div class="table-actions">

                                        <a class="edit-action" href="./products.php?edit=<?= (int) $product['id'] ?>">
                                            تعديل
                                        </a>

                                        <?php if (
                                            in_array(
                                                $_SESSION['role'] ?? '',
                                                ['admin', 'developer'],
                                                true
                                            )
                                        ): ?>

                                            <form method="POST" action="product_delete.php" class="inline-action" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
    <button type="submit" class="delete-action">حذف</button>
</form>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$products): ?>

                            <tr>

                                <td colspan="7" class="products-empty-state">

                                    <div class="empty-icon">
                                        ▦
                                    </div>

                                    <strong>
                                        لم يتم العثور على منتجات
                                    </strong>

                                    <p>
                                        جرّب تغيير كلمات البحث أو فلتر المخزون.
                                    </p>

                                    <a href="products.php" class="button secondary">
                                        عرض جميع المنتجات
                                    </a>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>
    <?php if ($editProduct): ?>
        <script>
            document.getElementById('productForm')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        </script>
    <?php endif; ?>

</body>

</html>