<?php
require_once __DIR__ . '/login_check.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inventory.php';

$reservationId = (int) (
    $_POST['id']
    ?? $_GET['id']
    ?? 0
);

if ($reservationId <= 0) {
    header('Location: reservations.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT *
     FROM reservations
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute([
    'id' => $reservationId
]);

$reservation = $stmt->fetch();

if (!$reservation) {
    $_SESSION['message'] =
        'الحجز غير موجود.';

    $_SESSION['message_type'] =
        'error';

    header('Location: reservations.php');
    exit;
}

$allowedStatuses = [
    'pending',
    'preparing',
    'ready',
    'delivered',
    'cancelled'
];

$allowedPaymentMethods = [
    'cash',
    'card',
    'transfer'
];

/*
|--------------------------------------------------------------------------
| حفظ التحديث
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    try {
        begin_stock_transaction($pdo);
        $locked = $pdo->prepare('SELECT * FROM reservations WHERE id=:id FOR UPDATE');
        $locked->execute(['id'=>$reservationId]);
        $reservation=$locked->fetch();
        if (!$reservation) throw new RuntimeException('الحجز غير موجود.');

        $status =
            $_POST['status'] ?? 'pending';

        $deliveryDate = trim(
            $_POST['delivery_date'] ?? ''
        );

        $deliveryTime = trim(
            $_POST['delivery_time'] ?? ''
        );

        $paidCents = money_cents($_POST['paid_amount'] ?? '0');
        $paidAmount = $paidCents/100;

        $paymentMethod = trim(
            $_POST['payment_method'] ?? ''
        );

        $notes = trim(
            $_POST['notes'] ?? ''
        );

        if (!in_array(
            $status,
            $allowedStatuses,
            true
        )) {
            throw new RuntimeException(
                'حالة الحجز غير صحيحة.'
            );
        }

        if (!valid_date($deliveryDate) || !valid_time($deliveryTime)) {
            throw new RuntimeException(
                'تاريخ التسليم مطلوب.'
            );
        }

        $totalCents = money_cents((string)$reservation['total_amount']);
        $totalAmount = $totalCents/100;
        $oldStatus = $reservation['status'];
        if (!in_array($oldStatus, ACTIVE_RESERVATIONS,true) && $status !== $oldStatus) throw new RuntimeException('لا يمكن إعادة فتح حجز ملغي أو تم تسليمه.');
        if (in_array($oldStatus, ACTIVE_RESERVATIONS,true) && $status !== $oldStatus) {
            $d = $pdo->prepare('SELECT product_id,SUM(quantity) AS qty FROM reservation_details WHERE reservation_id=:id GROUP BY product_id ORDER BY product_id');
            $d->execute(['id'=>$reservationId]);
            $lines=$d->fetchAll();
            if (!$lines) throw new RuntimeException('الحجز لا يحتوي على منتجات.');
            foreach ($lines as $line) {
                $id=(int)$line['product_id']; $qty=(int)$line['qty'];
                $product=lock_product($pdo,$id);
                if ($qty<=0) throw new RuntimeException('تفاصيل الحجز غير صحيحة.');
                if ($status==='delivered') {
                    if ((int)$product['quantity'] < reserved_quantity($pdo,$id)) throw new RuntimeException('المخزون لا يغطي الحجوزات الحالية. راجع الكمية أولاً.');
                    decrease_stock($pdo,$id,$qty);
                }
            }
        }

        if (
            $paidAmount < 0
            || $paidCents > $totalCents
        ) {
            throw new RuntimeException(
                'المبلغ المدفوع غير صحيح.'
            );
        }

        if ($totalCents === 0) {
            $paymentStatus='paid'; $paymentMethod=null;
        } elseif ($paidAmount <= 0) {
            $paidAmount = 0;
            $paymentStatus = 'unpaid';
            $paymentMethod = null;
        } elseif ($paidCents < $totalCents) {
            $paymentStatus = 'partial';

            if (!in_array(
                $paymentMethod,
                $allowedPaymentMethods,
                true
            )) {
                throw new RuntimeException(
                    'يجب اختيار طريقة الدفع.'
                );
            }
        } else {
            $paidAmount = $totalAmount;
            $paymentStatus = 'paid';

            if (!in_array(
                $paymentMethod,
                $allowedPaymentMethods,
                true
            )) {
                throw new RuntimeException(
                    'يجب اختيار طريقة الدفع.'
                );
            }
        }

        $updateStmt = $pdo->prepare(
            'UPDATE reservations
             SET
                status = :status,
                delivery_date = :delivery_date,
                delivery_time = :delivery_time,
                payment_status = :payment_status,
                payment_method = :payment_method,
                paid_amount = :paid_amount,
                notes = :notes
             WHERE id = :id'
        );

        $updateStmt->execute([
            'status' => $status,
            'delivery_date' => $deliveryDate,
            'delivery_time' => $deliveryTime !== ''
                ? $deliveryTime
                : null,
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentMethod,
            'paid_amount' => decimal_amount($paidCents),
            'notes' => $notes !== ''
                ? $notes
                : null,
            'id' => $reservationId
        ]);

        $pdo->commit();
        $_SESSION['message'] =
            'تم تحديث الحجز بنجاح.';

        $_SESSION['message_type'] =
            'success';

        header(
            'Location: reservation_view.php?id='
            . $reservationId
        );

        exit;

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errorMessage = friendly_error($exception);
        if (!$reservation) { header('Location: reservations.php'); exit; }
    }
}

$remainingAmount = max(
    0,
    (float) $reservation['total_amount']
    - (float) $reservation['paid_amount']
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
        تحديث الحجز #<?= $reservationId ?>
    </title>

    <link
        rel="stylesheet"
        href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"
    >

</head>

<body>

<?php require __DIR__ . '/header.php'; ?>

<main class="container reservation-status-page">

    <div class="page-heading">

        <div>

            <h1>
                تحديث الحجز #<?= $reservationId ?>
            </h1>

            <p>
                تحديث حالة الطلب وموعد التسليم والمبلغ المدفوع. التسليم يخصم المخزون مرة واحدة، والإلغاء يحرر الحجز.
            </p>

        </div>

        <a
            href="reservation_view.php?id=<?= $reservationId ?>"
            class="button secondary"
        >
            إلغاء
        </a>

    </div>

    <?php if (!empty($errorMessage)): ?>

        <div class="alert error">

            <?= htmlspecialchars(
                $errorMessage,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>

    <section class="panel reservation-update-panel">

        <div class="panel-header">

            <div>

                <h2>
                    بيانات الحجز
                </h2>

                <p>

                    الزبون:

                    <?= htmlspecialchars(
                        $reservation['customer_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

            </div>

        </div>

        <form
            method="POST"
            action="reservation_status.php"
            class="reservation-update-form"
        >
            <?= csrf_field() ?>

            <input
                type="hidden"
                name="id"
                value="<?= $reservationId ?>"
            >

            <div class="form-group">

                <label for="status">
                    حالة الطلب
                </label>

                <select
                    id="status"
                    name="status"
                    required
                >

                    <option
                        value="pending"
                        <?= $reservation['status'] === 'pending'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        بانتظار التجهيز
                    </option>

                    <option
                        value="preparing"
                        <?= $reservation['status'] === 'preparing'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        جاري التجهيز
                    </option>

                    <option
                        value="ready"
                        <?= $reservation['status'] === 'ready'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        جاهز للتسليم
                    </option>

                    <option
                        value="delivered"
                        <?= $reservation['status'] === 'delivered'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        تم التسليم
                    </option>

                    <option
                        value="cancelled"
                        <?= $reservation['status'] === 'cancelled'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        ملغي
                    </option>

                </select>

            </div>

            <div class="form-group">

                <label for="deliveryDate">
                    تاريخ التسليم
                </label>

                <input
                    id="deliveryDate"
                    type="date"
                    name="delivery_date"
                    value="<?= htmlspecialchars(
                        $reservation['delivery_date'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="deliveryTime">
                    وقت التسليم
                </label>

                <input
                    id="deliveryTime"
                    type="time"
                    name="delivery_time"
                    value="<?= htmlspecialchars(
                        $reservation['delivery_time']
                        ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>

            <div class="form-group">

                <label for="paidAmount">
                    المبلغ المدفوع
                </label>

                <input
                    id="paidAmount"
                    type="number"
                    name="paid_amount"
                    min="0"
                    max="<?= (float) $reservation['total_amount'] ?>"
                    step="0.01"
                    value="<?= number_format(
                        (float) $reservation['paid_amount'],
                        2,
                        '.',
                        ''
                    ) ?>"
                >

                <small>

                    إجمالي الحجز:

                    <?= number_format(
                        (float) $reservation['total_amount'],
                        2
                    ) ?>

                    — المتبقي حاليًا:

                    <?= number_format(
                        $remainingAmount,
                        2
                    ) ?>

                </small>

            </div>

            <div class="form-group">

                <label for="paymentMethod">
                    طريقة الدفع
                </label>

                <select
                    id="paymentMethod"
                    name="payment_method"
                >

                    <option value="">
                        لا توجد دفعة
                    </option>

                    <option
                        value="cash"
                        <?= $reservation['payment_method'] === 'cash'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        نقدي
                    </option>

                    <option
                        value="card"
                        <?= $reservation['payment_method'] === 'card'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        بطاقة
                    </option>

                    <option
                        value="transfer"
                        <?= $reservation['payment_method'] === 'transfer'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        تحويل
                    </option>

                </select>

            </div>

            <div class="form-group reservation-update-notes">

                <label for="notes">
                    الملاحظات
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="4"
                ><?= htmlspecialchars(
                    $reservation['notes'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?></textarea>

            </div>

            <div class="form-actions">

                <button type="submit">
                    حفظ التحديث
                </button>

                <a
                    href="reservation_view.php?id=<?= $reservationId ?>"
                    class="button secondary"
                >
                    إلغاء
                </a>

            </div>

        </form>

    </section>

</main>

</body>
</html>