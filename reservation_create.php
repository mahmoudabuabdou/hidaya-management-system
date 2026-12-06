<?php

require_once __DIR__ . '/login_check.php';
require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| الزبائن
|--------------------------------------------------------------------------
*/

$customers = $pdo->query(
    'SELECT
        id,
        name,
        phone
     FROM customers
     ORDER BY name ASC'
)->fetchAll();

/*
|--------------------------------------------------------------------------
| المنتجات
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/inventory.php';
$products = available_products($pdo);

$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'error';

unset(
    $_SESSION['message'],
    $_SESSION['message_type']
);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إنشاء حجز</title>

    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">

</head>

<body>

    <?php require __DIR__ . '/header.php'; ?>

    <main class="container reservation-create-page">

        <div class="page-heading">

            <div>

                <h1>إنشاء حجز جديد</h1>

                <p>
                    اختر الزبون والمنتجات وحدد موعد التسليم والدفع
                </p>

            </div>

            <a href="reservations.php" class="button secondary">
                العودة للحجوزات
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

        <form method="POST" action="reservation_store.php" id="reservationForm">
            <?= csrf_field() ?>

            <div class="reservation-create-grid">

                <section class="panel reservation-products-panel">

                    <div class="panel-header">

                        <div>

                            <h2>المنتجات</h2>

                            <p>
                                اضغط على المنتج لإضافته إلى الحجز
                            </p>

                        </div>

                    </div>

                    <div class="reservation-product-search">

                        <input type="search" id="productSearch" placeholder="ابحث باسم المنتج أو الباركود"
                            autocomplete="off">

                    </div>

                    <div class="reservation-products-grid" id="productsGrid">

                        <?php foreach ($products as $product): ?>

                            <button type="button" class="reservation-product-card"
                                data-product-id="<?= (int) $product['id'] ?>" data-product-name="<?= htmlspecialchars(
                                       $product['name'],
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>" data-product-price="<?= (float) $product['price'] ?>"
                                data-product-quantity="<?= (int) $product['quantity'] ?>" data-product-barcode="<?= htmlspecialchars(
                                       $product['barcode'] ?? '',
                                       ENT_QUOTES,
                                       'UTF-8'
                                   ) ?>">

                                <strong>

                                    <?= htmlspecialchars(
                                        $product['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </strong>

                                <span>

                                    <?= number_format(
                                        (float) $product['price'],
                                        2
                                    ) ?>

                                </span>

                                <small>

                                    المتوفر:
                                    <?= (int) $product['quantity'] ?>

                                </small>

                            </button>

                        <?php endforeach; ?>

                    </div>

                </section>

                <aside class="reservation-cart-column">

                    <section class="panel">

                        <div class="panel-header">

                            <div>

                                <h2>بيانات الزبون والتسليم</h2>

                            </div>

                        </div>

                        <div class="reservation-info-form">

                            <div class="form-group">

                                <label for="customerId">
                                    اختيار زبون مسجل
                                </label>

                                <select id="customerId" name="customer_id">

                                    <option value="">
                                        زبون جديد أو غير مسجل
                                    </option>

                                    <?php foreach ($customers as $customer): ?>

                                        <option value="<?= (int) $customer['id'] ?>" data-name="<?= htmlspecialchars(
                                               $customer['name'],
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ) ?>" data-phone="<?= htmlspecialchars(
                                                $customer['phone'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">

                                            <?= htmlspecialchars(
                                                $customer['name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                            <?php if (!empty($customer['phone'])): ?>

                                                -
                                                <?= htmlspecialchars(
                                                    $customer['phone'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            <?php endif; ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="form-group">

                                <label for="customerName">
                                    اسم الزبون
                                    <span class="required">*</span>
                                </label>

                                <input id="customerName" type="text" name="customer_name" required maxlength="100"
                                    placeholder="اسم الزبون">

                            </div>

                            <div class="form-group">

                                <label for="customerPhone">
                                    رقم الهاتف
                                </label>

                                <input id="customerPhone" type="text" name="phone" maxlength="20"
                                    placeholder="رقم الهاتف">

                            </div>

                            <div class="reservation-date-grid">

                                <div class="form-group">

                                    <label for="deliveryDate">
                                        تاريخ التسليم
                                        <span class="required">*</span>
                                    </label>

                                    <input id="deliveryDate" type="date" name="delivery_date" min="<?= htmlspecialchars((string)$pdo->query('SELECT CURDATE()')->fetchColumn(), ENT_QUOTES, 'UTF-8') ?>"
                                        value="<?= htmlspecialchars((string)$pdo->query('SELECT CURDATE()')->fetchColumn(), ENT_QUOTES, 'UTF-8') ?>" required>

                                </div>

                                <div class="form-group">

                                    <label for="deliveryTime">
                                        وقت التسليم
                                    </label>

                                    <input id="deliveryTime" type="time" name="delivery_time">

                                </div>

                            </div>

                            <div class="form-group">

                                <label for="reservationNotes">
                                    ملاحظات الطلب
                                </label>

                                <textarea id="reservationNotes" name="notes" rows="3"
                                    placeholder="التغليف، اللون، المناسبة أو أي تفاصيل إضافية"></textarea>

                            </div>

                        </div>

                    </section>

                    <section class="panel reservation-cart-panel">

                        <div class="panel-header">

                            <div>

                                <h2>الطلب المحجوز</h2>

                                <p id="cartItemsCount">
                                    لا توجد منتجات
                                </p>

                            </div>

                        </div>

                        <div class="reservation-cart-items" id="cartItems">

                            <div class="reservation-empty-cart">

                                لم تتم إضافة منتجات بعد.

                            </div>

                        </div>

                        <input type="hidden" name="cart_data" id="cartData">

                        <div class="reservation-payment-section">

                            <div class="form-group">

                                <label for="paymentStatus">
                                    حالة الدفع
                                </label>

                                <select id="paymentStatus" name="payment_status" required>

                                    <option value="unpaid">
                                        غير مدفوع
                                    </option>

                                    <option value="partial">
                                        عربون / دفع جزئي
                                    </option>

                                    <option value="paid">
                                        مدفوع بالكامل
                                    </option>

                                </select>

                            </div>

                            <div class="form-group">

                                <label for="paymentMethod">
                                    طريقة الدفع
                                </label>

                                <select id="paymentMethod" name="payment_method">

                                    <option value="">
                                        اختر طريقة الدفع
                                    </option>

                                    <option value="cash">
                                        نقدي
                                    </option>

                                    <option value="card">
                                        بطاقة
                                    </option>

                                    <option value="transfer">
                                        تحويل
                                    </option>

                                </select>

                            </div>

                            <div class="form-group">

                                <label for="paidAmount">
                                    المبلغ المدفوع
                                </label>

                                <input id="paidAmount" type="number" name="paid_amount" min="0" step="0.01" value="0">

                            </div>

                        </div>

                        <div class="reservation-summary">

                            <div>

                                <span>الإجمالي</span>

                                <strong id="reservationTotal">
                                    0.00
                                </strong>

                            </div>

                            <div>

                                <span>المدفوع</span>

                                <strong id="reservationPaid">
                                    0.00
                                </strong>

                            </div>

                            <div class="remaining-row">

                                <span>المتبقي</span>

                                <strong id="reservationRemaining">
                                    0.00
                                </strong>

                            </div>

                        </div>

                        <button type="submit" class="reservation-submit-button">
                            حفظ الحجز
                        </button>

                    </section>

                </aside>

            </div>

        </form>

    </main>

    <script>

        const productsGrid =
            document.getElementById('productsGrid');

        const productSearch =
            document.getElementById('productSearch');

        const cartItemsElement =
            document.getElementById('cartItems');

        const cartDataInput =
            document.getElementById('cartData');

        const cartItemsCount =
            document.getElementById('cartItemsCount');

        const totalElement =
            document.getElementById('reservationTotal');

        const paidElement =
            document.getElementById('reservationPaid');

        const remainingElement =
            document.getElementById('reservationRemaining');

        const paymentStatus =
            document.getElementById('paymentStatus');

        const paymentMethod =
            document.getElementById('paymentMethod');

        const paidAmount =
            document.getElementById('paidAmount');

        const customerId =
            document.getElementById('customerId');

        const customerName =
            document.getElementById('customerName');

        const customerPhone =
            document.getElementById('customerPhone');

        const reservationForm =
            document.getElementById('reservationForm');

        const cart = new Map();

        function escapeHtml(value) {
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function calculateTotal() {
            let total = 0;

            cart.forEach(item => {
                total += item.price * item.quantity;
            });

            return total;
        }

        function updatePaymentFields() {
            const total = calculateTotal();
            const status = paymentStatus.value;

            if (status === 'unpaid') {
                paidAmount.value = '0.00';
                paidAmount.readOnly = true;
                paymentMethod.value = '';
                paymentMethod.disabled = true;
            } else {
                paidAmount.readOnly = false;
                paymentMethod.disabled = false;
            }

            if (status === 'paid') {
                paidAmount.value = total.toFixed(2);
                paidAmount.readOnly = true;
            }

            let paid = Number(paidAmount.value) || 0;

            if (paid > total) {
                paid = total;
                paidAmount.value = total.toFixed(2);
            }

            const remaining = Math.max(
                0,
                total - paid
            );

            totalElement.textContent =
                total.toFixed(2);

            paidElement.textContent =
                paid.toFixed(2);

            remainingElement.textContent =
                remaining.toFixed(2);
        }

        function renderCart() {
            if (cart.size === 0) {
                cartItemsElement.innerHTML = `
            <div class="reservation-empty-cart">
                لم تتم إضافة منتجات بعد.
            </div>
        `;

                cartItemsCount.textContent =
                    'لا توجد منتجات';

                cartDataInput.value = '';

                updatePaymentFields();

                return;
            }

            let html = '';
            let totalQuantity = 0;
            const cartArray = [];

            cart.forEach(item => {
                totalQuantity += item.quantity;

                cartArray.push({
                    product_id: item.id,
                    quantity: item.quantity
                });

                html += `
            <div class="reservation-cart-item">

                <div class="reservation-cart-item-info">

                    <strong>
                        ${escapeHtml(item.name)}
                    </strong>

                    <small>
                        ${item.price.toFixed(2)}
                        ×
                        ${item.quantity}
                    </small>

                </div>

                <div class="reservation-cart-controls">

                    <button
                        type="button"
                        onclick="decreaseQuantity(${item.id})"
                    >
                        −
                    </button>

                    <span>
                        ${item.quantity}
                    </span>

                    <button
                        type="button"
                        onclick="increaseQuantity(${item.id})"
                    >
                        ＋
                    </button>

                    <button
                        type="button"
                        class="remove-item"
                        onclick="removeItem(${item.id})"
                    >
                        ×
                    </button>

                </div>

            </div>
        `;
            });

            cartItemsElement.innerHTML = html;

            cartItemsCount.textContent =
                `${totalQuantity} قطعة`;

            cartDataInput.value =
                JSON.stringify(cartArray);

            updatePaymentFields();
        }

        function addProduct(card) {
            const id =
                Number(card.dataset.productId);

            const name =
                card.dataset.productName;

            const price =
                Number(card.dataset.productPrice);

            const availableQuantity =
                Number(card.dataset.productQuantity);

            if (cart.has(id)) {
                const item = cart.get(id);

                if (item.quantity >= availableQuantity) {
                    alert('لا توجد كمية إضافية متوفرة.');
                    return;
                }

                item.quantity += 1;
            } else {
                cart.set(id, {
                    id,
                    name,
                    price,
                    quantity: 1,
                    availableQuantity
                });
            }

            card.classList.add('selected');

            renderCart();
        }

        function increaseQuantity(id) {
            const item = cart.get(id);

            if (!item) {
                return;
            }

            if (
                item.quantity
                >= item.availableQuantity
            ) {
                alert('تم الوصول إلى الكمية المتوفرة.');
                return;
            }

            item.quantity += 1;

            renderCart();
        }

        function decreaseQuantity(id) {
            const item = cart.get(id);

            if (!item) {
                return;
            }

            item.quantity -= 1;

            if (item.quantity <= 0) {
                removeItem(id);
                return;
            }

            renderCart();
        }

        function removeItem(id) {
            cart.delete(id);

            const card = document.querySelector(
                `[data-product-id="${id}"]`
            );

            if (card) {
                card.classList.remove('selected');
            }

            renderCart();
        }

        document
            .querySelectorAll('.reservation-product-card')
            .forEach(card => {
                card.addEventListener('click', () => {
                    addProduct(card);
                });
            });

        productSearch.addEventListener('input', () => {
            const keyword =
                productSearch.value
                    .trim()
                    .toLowerCase();

            document
                .querySelectorAll('.reservation-product-card')
                .forEach(card => {
                    const name =
                        card.dataset.productName
                            .toLowerCase();

                    const barcode =
                        String(
                            card.dataset.productBarcode
                            || ''
                        ).toLowerCase();

                    const matches =
                        name.includes(keyword)
                        || barcode.includes(keyword);

                    card.style.display =
                        matches ? '' : 'none';
                });
        });

        productSearch.addEventListener(
            'keydown',
            event => {
                if (event.key !== 'Enter') {
                    return;
                }

                event.preventDefault();

                const keyword =
                    productSearch.value.trim();

                if (keyword === '') {
                    return;
                }

                const matchedCard =
                    Array.from(
                        document.querySelectorAll(
                            '.reservation-product-card'
                        )
                    ).find(card => {
                        return String(
                            card.dataset.productBarcode
                            || ''
                        ) === keyword;
                    });

                if (matchedCard) {
                    addProduct(matchedCard);
                    productSearch.value = '';
                    productSearch.dispatchEvent(
                        new Event('input')
                    );
                }
            }
        );

        paymentStatus.addEventListener(
            'change',
            updatePaymentFields
        );

        paidAmount.addEventListener(
            'input',
            updatePaymentFields
        );

        customerId.addEventListener('change', () => {
            const selectedOption =
                customerId.options[
                customerId.selectedIndex
                ];

            if (customerId.value === '') {
                customerName.value = '';
                customerPhone.value = '';
                return;
            }

            customerName.value =
                selectedOption.dataset.name || '';

            customerPhone.value =
                selectedOption.dataset.phone || '';
        });

        reservationForm.addEventListener(
            'submit',
            event => {
                if (cart.size === 0) {
                    event.preventDefault();

                    alert(
                        'يجب إضافة منتج واحد على الأقل.'
                    );

                    return;
                }

                const total = calculateTotal();
                const paid =
                    Number(paidAmount.value) || 0;

                if (paid > total) {
                    event.preventDefault();

                    alert(
                        'المبلغ المدفوع لا يمكن أن يتجاوز الإجمالي.'
                    );

                    return;
                }

                if (
                    paymentStatus.value !== 'unpaid'
                    && paymentMethod.value === ''
                ) {
                    event.preventDefault();

                    alert(
                        'يجب اختيار طريقة الدفع.'
                    );
                }
            }
        );

        renderCart();
        updatePaymentFields();

    </script>

</body>

</html>