<?php

require_once __DIR__ . '/login_check.php';
require_once __DIR__ . '/config.php';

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

/*
|--------------------------------------------------------------------------
| الفلاتر
|--------------------------------------------------------------------------
*/

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$paymentFilter = $_GET['payment_status'] ?? 'all';
$dateFilter = $_GET['date'] ?? 'all';

$allowedStatuses = [
    'all',
    'pending',
    'preparing',
    'ready',
    'delivered',
    'cancelled'
];

$allowedPaymentStatuses = [
    'all',
    'unpaid',
    'partial',
    'paid'
];

$allowedDateFilters = [
    'all',
    'today',
    'tomorrow',
    'overdue'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

if (!in_array(
    $paymentFilter,
    $allowedPaymentStatuses,
    true
)) {
    $paymentFilter = 'all';
}

if (!in_array($dateFilter, $allowedDateFilters, true)) {
    $dateFilter = 'all';
}

/*
|--------------------------------------------------------------------------
| بناء الاستعلام
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(
        r.customer_name LIKE :search_name
        OR r.phone LIKE :search_phone
        OR CAST(r.id AS CHAR) LIKE :search_id
    )';

    $params['search_name'] = '%' . $search . '%';
    $params['search_phone'] = '%' . $search . '%';
    $params['search_id'] = '%' . $search . '%';
}

if ($statusFilter !== 'all') {
    $where[] = 'r.status = :status';
    $params['status'] = $statusFilter;
}

if ($paymentFilter !== 'all') {
    $where[] = 'r.payment_status = :payment_status';
    $params['payment_status'] = $paymentFilter;
}

if ($dateFilter === 'today') {
    $where[] = 'r.delivery_date = CURDATE()';
}

if ($dateFilter === 'tomorrow') {
    $where[] = '
        r.delivery_date = DATE_ADD(
            CURDATE(),
            INTERVAL 1 DAY
        )
    ';
}

if ($dateFilter === 'overdue') {
    $where[] = "
        r.delivery_date < CURDATE()
        AND r.status NOT IN (
            'delivered',
            'cancelled'
        )
    ";
}

$sql = '
    SELECT
        r.id,
        r.customer_name,
        r.phone,
        r.delivery_date,
        r.delivery_time,
        r.status,
        r.payment_status,
        r.payment_method,
        r.total_amount,
        r.paid_amount,
        r.notes,
        r.created_at,
        u.username AS created_by_name,

        (
            SELECT COALESCE(
                SUM(rd.quantity),
                0
            )
            FROM reservation_details rd
            WHERE rd.reservation_id = r.id
        ) AS items_count

    FROM reservations r

    LEFT JOIN users u
        ON u.id = r.created_by
';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= '
    ORDER BY
        CASE
            WHEN r.status IN (
                "delivered",
                "cancelled"
            ) THEN 1
            ELSE 0
        END,

        r.delivery_date ASC,
        r.delivery_time ASC,
        r.id DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$reservations = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| الإحصائيات
|--------------------------------------------------------------------------
*/

$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total_count,

        SUM(
            CASE
                WHEN delivery_date = CURDATE()
                AND status NOT IN (
                    'delivered',
                    'cancelled'
                )
                THEN 1
                ELSE 0
            END
        ) AS today_count,

        SUM(
            CASE
                WHEN delivery_date = DATE_ADD(
                    CURDATE(),
                    INTERVAL 1 DAY
                )
                AND status NOT IN (
                    'delivered',
                    'cancelled'
                )
                THEN 1
                ELSE 0
            END
        ) AS tomorrow_count,

        SUM(
            CASE
                WHEN delivery_date < CURDATE()
                AND status NOT IN (
                    'delivered',
                    'cancelled'
                )
                THEN 1
                ELSE 0
            END
        ) AS overdue_count,

        SUM(
            CASE
                WHEN status = 'ready'
                THEN 1
                ELSE 0
            END
        ) AS ready_count,

        SUM(
            CASE
                WHEN payment_status = 'unpaid'
                AND status != 'cancelled'
                THEN 1
                ELSE 0
            END
        ) AS unpaid_count

     FROM reservations"
)->fetch();

$totalCount = (int) ($stats['total_count'] ?? 0);
$todayCount = (int) ($stats['today_count'] ?? 0);
$tomorrowCount = (int) ($stats['tomorrow_count'] ?? 0);
$overdueCount = (int) ($stats['overdue_count'] ?? 0);
$readyCount = (int) ($stats['ready_count'] ?? 0);
$unpaidCount = (int) ($stats['unpaid_count'] ?? 0);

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

function reservationDateTime(
    string $date,
    ?string $time
): string {
    $value = $date;

    if (!empty($time)) {
        $value .= ' ' . date(
            'h:i A',
            strtotime($time)
        );
    }

    return $value;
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

    <title>الحجوزات</title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >

</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container reservations-page">

    <div class="page-heading">

        <div>

            <h1>الحجوزات</h1>

            <p>
                متابعة الطلبات المحجوزة ومواعيد التسليم وحالة الدفع
            </p>

        </div>

        <a
            href="reservation_create.php"
            class="button"
        >
            ＋ حجز جديد
        </a>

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

    <?php if ($overdueCount > 0): ?>

        <div class="reservation-warning">

            <strong>
                تنبيه:
            </strong>

            يوجد

            <strong>
                <?= $overdueCount ?>
            </strong>

            حجز متأخر عن موعد التسليم.

            <a href="reservations.php?date=overdue">
                عرض الحجوزات المتأخرة
            </a>

        </div>

    <?php endif; ?>

    <section class="reservation-stats">

        <a
            href="reservations.php"
            class="reservation-stat-card"
        >

            <span>إجمالي الحجوزات</span>
            <strong><?= $totalCount ?></strong>

        </a>

        <a
            href="reservations.php?date=today"
            class="reservation-stat-card today"
        >

            <span>تسليم اليوم</span>
            <strong><?= $todayCount ?></strong>

        </a>

        <a
            href="reservations.php?date=tomorrow"
            class="reservation-stat-card tomorrow"
        >

            <span>تسليم غدًا</span>
            <strong><?= $tomorrowCount ?></strong>

        </a>

        <a
            href="reservations.php?date=overdue"
            class="reservation-stat-card overdue"
        >

            <span>متأخرة</span>
            <strong><?= $overdueCount ?></strong>

        </a>

        <a
            href="reservations.php?status=ready"
            class="reservation-stat-card ready"
        >

            <span>جاهزة للتسليم</span>
            <strong><?= $readyCount ?></strong>

        </a>

        <a
            href="reservations.php?payment_status=unpaid"
            class="reservation-stat-card unpaid"
        >

            <span>غير مدفوعة</span>
            <strong><?= $unpaidCount ?></strong>

        </a>

    </section>

    <section class="panel">

        <div class="panel-header">

            <div>

                <h2>قائمة الحجوزات</h2>

                <p>
                    تم العثور على
                    <?= count($reservations) ?>
                    حجز
                </p>

            </div>

        </div>

        <form
            method="GET"
            action="reservations.php"
            class="reservations-filter-form"
        >

            <div class="user-search-box">

                <span class="search-icon">
                    ⌕
                </span>

                <input
                    type="search"
                    name="search"
                    placeholder="اسم الزبون، الهاتف أو رقم الحجز"
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <select name="status">

                <option value="all">
                    جميع حالات الطلب
                </option>

                <?php foreach ($statusNames as $value => $label): ?>

                    <option
                        value="<?= $value ?>"
                        <?= $statusFilter === $value
                            ? 'selected'
                            : ''
                        ?>
                    >
                        <?= $label ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select name="payment_status">

                <option value="all">
                    جميع حالات الدفع
                </option>

                <?php foreach (
                    $paymentStatusNames
                    as $value => $label
                ): ?>

                    <option
                        value="<?= $value ?>"
                        <?= $paymentFilter === $value
                            ? 'selected'
                            : ''
                        ?>
                    >
                        <?= $label ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select name="date">

                <option value="all">
                    جميع مواعيد التسليم
                </option>

                <option
                    value="today"
                    <?= $dateFilter === 'today'
                        ? 'selected'
                        : ''
                    ?>
                >
                    تسليم اليوم
                </option>

                <option
                    value="tomorrow"
                    <?= $dateFilter === 'tomorrow'
                        ? 'selected'
                        : ''
                    ?>
                >
                    تسليم غدًا
                </option>

                <option
                    value="overdue"
                    <?= $dateFilter === 'overdue'
                        ? 'selected'
                        : ''
                    ?>
                >
                    الحجوزات المتأخرة
                </option>

            </select>

            <button type="submit">
                بحث
            </button>

            <?php if (
                $search !== ''
                || $statusFilter !== 'all'
                || $paymentFilter !== 'all'
                || $dateFilter !== 'all'
            ): ?>

                <a
                    href="reservations.php"
                    class="button secondary"
                >
                    مسح الفلاتر
                </a>

            <?php endif; ?>

        </form>

        <div class="table-wrap">

            <table class="reservations-table">

                <thead>

                    <tr>
                        <th>الحجز</th>
                        <th>الزبون</th>
                        <th>التسليم</th>
                        <th>الطلب</th>
                        <th>الدفع</th>
                        <th>حالة الطلب</th>
                        <th>الإجراءات</th>
                    </tr>

                </thead>

                <tbody>

                <?php foreach ($reservations as $reservation): ?>

                    <?php

                    $remainingAmount = max(
                        0,
                        (float) $reservation['total_amount']
                        - (float) $reservation['paid_amount']
                    );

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

                    ?>

                    <tr class="<?=
                        $isOverdue
                            ? 'reservation-overdue-row'
                            : (
                                $isToday
                                    ? 'reservation-today-row'
                                    : ''
                            )
                    ?>">

                        <td>

                            <strong>
                                #<?= (int) $reservation['id'] ?>
                            </strong>

                            <small class="reservation-small-text">

                                <?= htmlspecialchars(
                                    $reservation['created_by_name']
                                    ?? 'غير محدد',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </small>

                        </td>

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $reservation['customer_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </strong>

                            <small class="reservation-small-text">

                                <?= htmlspecialchars(
                                    $reservation['phone']
                                    ?: 'لا يوجد هاتف',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </small>

                        </td>

                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    reservationDateTime(
                                        $reservation['delivery_date'],
                                        $reservation['delivery_time']
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </strong>

                            <?php if ($isOverdue): ?>

                                <span class="delivery-warning-badge">
                                    متأخر
                                </span>

                            <?php elseif ($isToday): ?>

                                <span class="delivery-today-badge">
                                    اليوم
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <strong>
                                <?= (int) $reservation['items_count'] ?>
                                قطعة
                            </strong>

                            <small class="reservation-small-text">

                                الإجمالي:

                                <?= number_format(
                                    (float) $reservation['total_amount'],
                                    2
                                ) ?>

                            </small>

                        </td>

                        <td>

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

                            <small class="reservation-small-text">

                                المدفوع:

                                <?= number_format(
                                    (float) $reservation['paid_amount'],
                                    2
                                ) ?>

                                <br>

                                المتبقي:

                                <?= number_format(
                                    $remainingAmount,
                                    2
                                ) ?>

                            </small>

                        </td>

                        <td>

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

                        </td>

                        <td>

                            <div class="table-actions">

                                <a
                                    href="reservation_view.php?id=<?= (int) $reservation['id'] ?>"
                                    class="view-action"
                                >
                                    عرض
                                </a>

                                <?php if (
                                    !in_array(
                                        $reservation['status'],
                                        ['delivered', 'cancelled'],
                                        true
                                    )
                                ): ?>

                                    <a
                                        href="reservation_status.php?id=<?= (int) $reservation['id'] ?>"
                                        class="edit-action"
                                    >
                                        تحديث
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$reservations): ?>

                    <tr>

                        <td
                            colspan="7"
                            class="users-empty-state"
                        >

                            <strong>
                                لا توجد حجوزات مطابقة
                            </strong>

                            <p>
                                يمكنك إنشاء حجز جديد أو تغيير الفلاتر.
                            </p>

                            <a
                                href="reservation_create.php"
                                class="button"
                            >
                                إنشاء حجز جديد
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