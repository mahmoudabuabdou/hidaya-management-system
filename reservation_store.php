<?php

require_once __DIR__ . '/login_check.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inventory.php';
require_post_csrf();

try {
$customerId = !empty($_POST['customer_id'])
    ? (int) $_POST['customer_id']
    : null;

$customerName = trim(
    $_POST['customer_name'] ?? ''
);

$phone = trim(
    $_POST['phone'] ?? ''
);

$deliveryDate = trim(
    $_POST['delivery_date'] ?? ''
);

$deliveryTime = trim(
    $_POST['delivery_time'] ?? ''
);

$notes = trim(
    $_POST['notes'] ?? ''
);

$paymentStatus =
    $_POST['payment_status'] ?? 'unpaid';

$paymentMethod =
    trim($_POST['payment_method'] ?? '');

$paidAmount = 0;

$cartData =
    $_POST['cart_data'] ?? '';

$allowedPaymentStatuses = [
    'unpaid',
    'partial',
    'paid'
];

$allowedPaymentMethods = [
    'cash',
    'card',
    'transfer'
];

    $paidCents = money_cents($_POST['paid_amount'] ?? '0');
    $paidAmount = $paidCents / 100;
    if (mb_strlen($customerName)>100 || mb_strlen($phone)>20 || !valid_date($deliveryDate) || !valid_time($deliveryTime)) throw new InvalidArgumentException('راجع اسم الزبون والهاتف وتاريخ ووقت التسليم.');
    if ($customerName === '') {
        throw new RuntimeException(
            'اسم الزبون مطلوب.'
        );
    }

    if ($deliveryDate === '') {
        throw new RuntimeException(
            'تاريخ التسليم مطلوب.'
        );
    }

    if ($deliveryDate < $pdo->query('SELECT CURDATE()')->fetchColumn()) {
        throw new RuntimeException(
            'تاريخ التسليم لا يمكن أن يكون في الماضي.'
        );
    }

    if (!in_array(
        $paymentStatus,
        $allowedPaymentStatuses,
        true
    )) {
        throw new RuntimeException(
            'حالة الدفع غير صحيحة.'
        );
    }

    $cart = json_decode(
        $cartData,
        true
    );

    if (
        !is_array($cart)
        || count($cart) === 0
    ) {
        throw new RuntimeException(
            'يجب إضافة منتج واحد على الأقل.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | تجميع المنتجات والكميات
    |--------------------------------------------------------------------------
    */

    $requestedProducts = [];

    foreach ($cart as $item) {
        $productId = nonnegative_int($item['product_id'] ?? 0);

        $quantity = nonnegative_int($item['quantity'] ?? 0);

        if (
            $productId <= 0
            || $quantity <= 0
        ) {
            throw new RuntimeException(
                'بيانات أحد المنتجات غير صحيحة.'
            );
        }

        if (!isset($requestedProducts[$productId])) {
            $requestedProducts[$productId] = 0;
        }

        $requestedProducts[$productId] += $quantity;
        if ($requestedProducts[$productId] > 2147483647) throw new InvalidArgumentException('الكمية خارج النطاق.');
    }

    ksort($requestedProducts, SORT_NUMERIC);
    begin_stock_transaction($pdo);

    $productStmt = $pdo->prepare(
        'SELECT
            id,
            name,
            price,
            quantity
         FROM products
         WHERE id = :id
         LIMIT 1
         FOR UPDATE'
    );

    $reservationItems = [];
    $totalAmount = 0;
    $totalCents = 0;

    foreach (
        $requestedProducts
        as $productId => $quantity
    ) {
        $productStmt->execute([
            'id' => $productId
        ]);

        $product = $productStmt->fetch();

        if (!$product) {
            throw new RuntimeException(
                'أحد المنتجات غير موجود.'
            );
        }

        if (
            $quantity
            > available_quantity($pdo, $product)
        ) {
            throw new RuntimeException(
                'الكمية المطلوبة من المنتج "'
                . $product['name']
                . '" أكبر من الكمية المتوفرة.'
            );
        }

        $priceCents = money_cents((string)$product['price']);
        if ($priceCents && $quantity > intdiv(9999999999-$totalCents,$priceCents)) throw new InvalidArgumentException('إجمالي الحجز خارج النطاق.');
        $price = decimal_amount($priceCents);
        $totalCents += $priceCents*$quantity;
        $totalAmount = $totalCents/100;

        $reservationItems[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => $price
        ];
    }

    if ($paidAmount < 0) {
        throw new RuntimeException(
            'المبلغ المدفوع غير صحيح.'
        );
    }

    if ($paidCents > $totalCents) {
        throw new RuntimeException(
            'المبلغ المدفوع لا يمكن أن يتجاوز إجمالي الحجز.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | تحديد حالة الدفع تلقائيًا
    |--------------------------------------------------------------------------
    */

    if ($totalCents === 0) {
        $paymentStatus = 'paid'; $paymentMethod = null;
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
        $paymentStatus = 'paid';
        $paidAmount = $totalAmount;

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

    /*
    |--------------------------------------------------------------------------
    | التحقق من الزبون
    |--------------------------------------------------------------------------
    */

    if ($customerId !== null) {
        $customerStmt = $pdo->prepare(
            'SELECT id
             FROM customers
             WHERE id = :id
             LIMIT 1'
        );

        $customerStmt->execute([
            'id' => $customerId
        ]);

        if (!$customerStmt->fetch()) {
            $customerId = null;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | حفظ الحجز
    |--------------------------------------------------------------------------
    */

    $reservationStmt = $pdo->prepare(
        'INSERT INTO reservations (
            customer_id,
            customer_name,
            phone,
            delivery_date,
            delivery_time,
            status,
            payment_status,
            payment_method,
            total_amount,
            paid_amount,
            notes,
            created_by
        ) VALUES (
            :customer_id,
            :customer_name,
            :phone,
            :delivery_date,
            :delivery_time,
            :status,
            :payment_status,
            :payment_method,
            :total_amount,
            :paid_amount,
            :notes,
            :created_by
        )'
    );

    $reservationStmt->execute([
        'customer_id' => $customerId,
        'customer_name' => $customerName,
        'phone' => $phone !== ''
            ? $phone
            : null,
        'delivery_date' => $deliveryDate,
        'delivery_time' => $deliveryTime !== ''
            ? $deliveryTime
            : null,
        'status' => 'pending',
        'payment_status' => $paymentStatus,
        'payment_method' => $paymentMethod,
        'total_amount' => decimal_amount($totalCents),
        'paid_amount' => decimal_amount($paidCents),
        'notes' => $notes !== ''
            ? $notes
            : null,
        'created_by' => (
            $_SESSION['user_id']
            ?? null
        )
    ]);

    $reservationId =
        (int) $pdo->lastInsertId();

    /*
    |--------------------------------------------------------------------------
    | حفظ تفاصيل الحجز
    |--------------------------------------------------------------------------
    */

    $detailsStmt = $pdo->prepare(
        'INSERT INTO reservation_details (
            reservation_id,
            product_id,
            quantity,
            price
        ) VALUES (
            :reservation_id,
            :product_id,
            :quantity,
            :price
        )'
    );

    foreach ($reservationItems as $item) {
        $detailsStmt->execute([
            'reservation_id' => $reservationId,
            'product_id' => $item['product_id'],
            'quantity' => $item['quantity'],
            'price' => $item['price']
        ]);
    }

    $pdo->commit();

    $_SESSION['message'] =
        'تم إنشاء الحجز رقم #'
        . $reservationId
        . ' بنجاح.';

    $_SESSION['message_type'] =
        'success';

    header(
        'Location: reservation_view.php?id='
        . $reservationId
    );

    exit;

} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['message'] =
        friendly_error($exception);

    $_SESSION['message_type'] =
        'error';

    header('Location: reservation_create.php');
    exit;
}