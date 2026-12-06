<?php

require_once __DIR__ . '/login_check.php';
require_once __DIR__ . '/config.php';

$reservationId = (int) ($_GET['id'] ?? 0);

if ($reservationId <= 0) {
    header('Location: reservations.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| جلب بيانات الحجز
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare(
    'SELECT
        r.*,
        u.username AS created_by_name
     FROM reservations r
     LEFT JOIN users u
        ON u.id = r.created_by
     WHERE r.id = :id
     LIMIT 1'
);

$stmt->execute([
    'id' => $reservationId
]);

$reservation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reservation) {
    $_SESSION['message'] = 'الحجز غير موجود.';
    $_SESSION['message_type'] = 'error';

    header('Location: reservations.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| جلب تفاصيل المنتجات
|--------------------------------------------------------------------------
*/

$detailsStmt = $pdo->prepare(
    'SELECT
        rd.id,
        rd.product_id,
        rd.quantity,
        rd.price,
        p.name AS product_name,
        p.barcode
     FROM reservation_details rd
     INNER JOIN products p
        ON p.id = rd.product_id
     WHERE rd.reservation_id = :reservation_id
     ORDER BY rd.id ASC'
);

$detailsStmt->execute([
    'reservation_id' => $reservationId
]);

$details = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| أسماء الحالات
|--------------------------------------------------------------------------
*/

$statusNames = [
    'pending' => 'بانتظار التجهيز',
    'preparing' => 'جاري التجهيز',
    'ready' => 'جاهز للتسليم',
    'delivered' => 'تم التسليم',
    'cancelled' => 'ملغي'
];

$paymentStatusNames = [
    'unpaid' => 'غير مدفوع',
    'partial' => 'دفع جزئي',
    'paid' => 'مدفوع بالكامل'
];

$paymentMethodNames = [
    'cash' => 'نقدي',
    'card' => 'بطاقة',
    'transfer' => 'تحويل'
];

/*
|--------------------------------------------------------------------------
| الحسابات
|--------------------------------------------------------------------------
*/

$totalAmount = (float) $reservation['total_amount'];
$paidAmount = (float) $reservation['paid_amount'];

$remainingAmount = max(
    0,
    $totalAmount - $paidAmount
);

$totalItems = 0;

foreach ($details as $item) {
    $totalItems += (int) $item['quantity'];
}

/*
|--------------------------------------------------------------------------
| التحقق من التأخير
|--------------------------------------------------------------------------
*/

$isOverdue =
    $reservation['delivery_date'] < date('Y-m-d')
    && !in_array(
        $reservation['status'],
        ['delivered', 'cancelled'],
        true
    );

$isToday =
    $reservation['delivery_date'] === date('Y-m-d')
    && !in_array(
        $reservation['status'],
        ['delivered', 'cancelled'],
        true
    );

/*
|--------------------------------------------------------------------------
| الرسائل
|--------------------------------------------------------------------------
*/

$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';

unset(
    $_SESSION['message'],
    $_SESSION['message_type']
);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        تفاصيل الحجز #<?= $reservationId ?>
    </title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= file_exists(__DIR__ . '/style.css')
            ? filemtime(__DIR__ . '/style.css')
            : time()
        ?>"
    >

</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container reservation-view-page">

    <div class="page-heading">

        <div>

            <h1>
                الحجز رقم #<?= $reservationId ?>
            </h1>

            <p>
                تفاصيل الطلب وموعد التسليم وحالة الدفع
            </p>

        </div>

        <div class="page-heading-actions">

            <button
                type="button"
                class="button secondary"
                onclick="window.print()"
            >
                طباعة
            </button>

            <?php if (
                !in_array(
                    $reservation['status'],
                    ['delivered', 'cancelled'],
                    true
                )
            ): ?>

                <a
                    href="reservation_status.php?id=<?= $reservationId ?>"
                    class="button"
                >
                    تحديث الحجز
                </a>

            <?php endif; ?>

            <a
                href="reservations.php"
                class="button secondary"
            >
                العودة للحجوزات
            </a>

        </div>

    </div>

    <?php if ($message !== ''): ?>

        <div class="alert <?= htmlspecialchars(
            $messageType,
            ENT_QUOTES,
            'UTF-8'
        ) ?>">

            <?= htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <?php if ($isOverdue): ?>

        <div class="reservation-warning">

            <strong>تنبيه:</strong>

            هذا الحجز متأخر عن موعد التسليم.

        </div>

    <?php elseif ($isToday): ?>

        <div class="reservation-today-notice">

            <strong>تنبيه:</strong>

            موعد تسليم هذا الحجز اليوم.

        </div>

    <?php endif; ?>

    <section class="panel reservation-document">

        <div class="reservation-document-header">

            <div>

                <h2>
                    بيانات الحجز
                </h2>

                <span>
                    رقم الحجز:
                    #<?= $reservationId ?>
                </span>

            </div>

            <div class="reservation-document-badges">

                <span
                    class="reservation-status-badge <?= htmlspecialchars(
                        $reservation['status'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                    <?= htmlspecialchars(
                        $statusNames[
                            $reservation['status']
                        ] ?? 'غير محدد',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>

                <span
                    class="payment-status-badge <?= htmlspecialchars(
                        $reservation['payment_status'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

                    <?= htmlspecialchars(
                        $paymentStatusNames[
                            $reservation['payment_status']
                        ] ?? 'غير محدد',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>

            </div>

        </div>

        <div class="reservation-info-grid">

            <div class="reservation-info-card">

                <span>
                    اسم الزبون
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $reservation['customer_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    رقم الهاتف
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $reservation['phone']
                            ?: 'غير مسجل',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    تاريخ التسليم
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $reservation['delivery_date'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    وقت التسليم
                </span>

                <strong>

                    <?php if (!empty($reservation['delivery_time'])): ?>

                        <?= date(
                            'h:i A',
                            strtotime(
                                $reservation['delivery_time']
                            )
                        ) ?>

                    <?php else: ?>

                        غير محدد

                    <?php endif; ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    عدد القطع
                </span>

                <strong>
                    <?= $totalItems ?>
                    قطعة
                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    أنشأ الحجز
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $reservation['created_by_name']
                            ?? 'غير محدد',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    تاريخ إنشاء الحجز
                </span>

                <strong>

                    <?= !empty($reservation['created_at'])
                        ? date(
                            'Y-m-d h:i A',
                            strtotime(
                                $reservation['created_at']
                            )
                        )
                        : 'غير محدد'
                    ?>

                </strong>

            </div>

            <div class="reservation-info-card">

                <span>
                    طريقة الدفع
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $paymentMethodNames[
                            $reservation['payment_method']
                        ] ?? 'لا توجد دفعة',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

        </div>

        <div class="table-wrap">

            <table class="reservation-details-table">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>المنتج</th>
                        <th>الباركود</th>
                        <th>السعر</th>
                        <th>الكمية</th>
                        <th>الإجمالي</th>

                    </tr>

                </thead>

                <tbody>

                <?php foreach ($details as $index => $item): ?>

                    <?php

                    $itemTotal =
                        (float) $item['price']
                        * (int) $item['quantity'];

                    ?>

                    <tr>

                        <td>
                            <?= $index + 1 ?>
                        </td>

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $item['product_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </strong>

                        </td>

                        <td>

                            <?= htmlspecialchars(
                                $item['barcode']
                                    ?: '-',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </td>

                        <td>

                            <?= number_format(
                                (float) $item['price'],
                                2
                            ) ?>

                        </td>

                        <td>

                            <?= (int) $item['quantity'] ?>

                        </td>

                        <td>

                            <?= number_format(
                                $itemTotal,
                                2
                            ) ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$details): ?>

                    <tr>

                        <td
                            colspan="6"
                            class="users-empty-state"
                        >

                            لا توجد منتجات داخل هذا الحجز.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if (!empty($reservation['notes'])): ?>

            <div class="reservation-notes">

                <strong>
                    ملاحظات الحجز
                </strong>

                <p>

                    <?= nl2br(
                        htmlspecialchars(
                            $reservation['notes'],
                            ENT_QUOTES,
                            'UTF-8'
                        )
                    ) ?>

                </p>

            </div>

        <?php endif; ?>

        <div class="reservation-payment-summary">

            <div>

                <span>
                    إجمالي الحجز
                </span>

                <strong>

                    <?= number_format(
                        $totalAmount,
                        2
                    ) ?>

                </strong>

            </div>

            <div>

                <span>
                    المبلغ المدفوع
                </span>

                <strong>

                    <?= number_format(
                        $paidAmount,
                        2
                    ) ?>

                </strong>

            </div>

            <div>

                <span>
                    المبلغ المتبقي
                </span>

                <strong>

                    <?= number_format(
                        $remainingAmount,
                        2
                    ) ?>

                </strong>

            </div>

            <div>

                <span>
                    حالة الدفع
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $paymentStatusNames[
                            $reservation['payment_status']
                        ] ?? 'غير محدد',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>

            </div>

        </div>

    </section>

</main>

</body>
</html>