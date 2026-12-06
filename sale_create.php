<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

$error = $_SESSION['sale_error'] ?? '';
unset($_SESSION['sale_error']);

$customers = $pdo->query(
    'SELECT id, name, phone
     FROM customers
     ORDER BY name'
)->fetchAll();

require_once __DIR__ . '/inventory.php';
$products = available_products($pdo);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>فاتورة جديدة</title>

    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <link rel="stylesheet" href="customer_picker.css?v=<?= filemtime(__DIR__ . '/customer_picker.css') ?>">
</head>

<body>

    <?php require __DIR__ . '/header.php'; ?>

    <main class="container pos-page">

        <div class="page-heading">

            <div>
                <h1>فاتورة جديدة</h1>

                <p>
                    اختر المنتجات وأضفها إلى سلة البيع
                </p>
            </div>

            <a href="sales.php" class="button secondary">
                عرض المبيعات
            </a>

        </div>

        <?php if ($error !== ''): ?>

            <div class="alert error">
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="sale_store.php" id="saleForm">
            <?= csrf_field() ?>

            <div class="pos-layout">

                <!-- المنتجات -->

                <section class="panel pos-products-panel">

                    <div class="panel-header">

                        <div>
                            <h2>المنتجات</h2>

                            <p>
                                اضغط على المنتج لإضافته إلى السلة
                            </p>
                        </div>

                        <span class="products-count">
                            <?= count($products) ?> منتج
                        </span>

                    </div>

                    <div class="pos-search-box">

                        <span>⌕</span>

                        <input type="search" id="productSearch" placeholder="ابحث بالاسم أو الباركود..."
                            autocomplete="off">

                    </div>

                    <div class="pos-products-grid" id="productsGrid">

                        <?php foreach ($products as $product): ?>

                            <button type="button" class="pos-product-card" data-id="<?= (int) $product['id'] ?>" data-name="<?= htmlspecialchars(
                                   $product['name'],
                                   ENT_QUOTES,
                                   'UTF-8'
                               ) ?>" data-barcode="<?= htmlspecialchars(
                                    $product['barcode'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>" data-price="<?= (float) $product['price'] ?>"
                                data-stock="<?= (int) $product['quantity'] ?>">

                                <div class="pos-product-icon">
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

                                <div class="pos-product-content">

                                    <strong>
                                        <?= htmlspecialchars(
                                            $product['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>

                                    <?php if (!empty($product['barcode'])): ?>

                                        <small>
                                            <?= htmlspecialchars(
                                                $product['barcode'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </small>

                                    <?php else: ?>

                                        <small>بدون باركود</small>

                                    <?php endif; ?>

                                    <div class="pos-product-footer">

                                        <span class="pos-product-price">
                                            <?= number_format(
                                                (float) $product['price'],
                                                2
                                            ) ?>
                                        </span>

                                        <span class="pos-product-stock">
                                            متوفر:
                                            <?= (int) $product['quantity'] ?>
                                        </span>

                                    </div>

                                </div>

                            </button>

                        <?php endforeach; ?>

                        <?php if (!$products): ?>

                            <div class="pos-empty-products">
                                لا توجد منتجات متوفرة في المخزون.
                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="pos-empty-products" id="searchEmptyState" hidden>
                        لا توجد منتجات مطابقة للبحث.
                    </div>

                </section>

                <!-- السلة -->

                <aside class="panel pos-cart-panel">

                    <div class="panel-header">

                        <div>
                            <h2>سلة البيع</h2>

                            <p>
                                المنتجات المضافة إلى الفاتورة
                            </p>
                        </div>

                        <span class="cart-items-count" id="cartItemsCount">
                            0
                        </span>

                    </div>

                    <div class="customer-selector customer-picker">
                        <label for="customerSearch">البحث عن الزبون</label>
                        <input type="search" id="customerSearch" placeholder="الاسم أو رقم الهاتف..." autocomplete="off">
                        <p id="customerCount" class="customer-hint" aria-live="polite"></p>
                        <label for="customerId">اختر الزبون</label>
                        <select name="customer_id" id="customerId">
                            <option value="">زبون نقدي</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= (int)$customer['id'] ?>" data-name="<?= htmlspecialchars($customer['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" data-phone="<?= htmlspecialchars($customer['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(($customer['name'] ?? '') . (!empty($customer['phone']) ? ' - ' . $customer['phone'] : ''), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="customerResults" class="customer-results" hidden></div>
                        <details class="customer-add" id="customerAdd">
                            <summary>+ إضافة زبون جديد</summary>
                            <label for="newCustomerName">الاسم</label>
                            <input id="newCustomerName" maxlength="100" autocomplete="off" placeholder="اسم الزبون">
                            <label for="newCustomerPhone">رقم الهاتف (اختياري)</label>
                            <input id="newCustomerPhone" type="tel" maxlength="20" autocomplete="off" placeholder="رقم الهاتف" dir="ltr">
                            <button type="button" id="saveNewCustomer">حفظ واختيار الزبون</button>
                            <p id="customerMessage" class="customer-hint" role="status"></p>
                        </details>
                    </div>

                    <div class="cart-items" id="cartItems">

                        <div class="cart-empty-state" id="cartEmptyState">

                            <div class="cart-empty-icon">
                                🛒
                            </div>

                            <strong>
                                السلة فارغة
                            </strong>

                            <p>
                                اختر منتجًا من القائمة لإضافته.
                            </p>

                        </div>

                    </div>
                    <div class="sale-options">

                        <div class="sale-option-group">

                            <label for="paymentMethod">
                                طريقة الدفع
                            </label>

                            <select name="payment_method" id="paymentMethod">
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

                        <div class="sale-option-group">

                            <label for="discountAmount">
                                قيمة الخصم
                            </label>

                            <input type="number" name="discount_amount" id="discountAmount" min="0" step="0.01"
                                value="0" placeholder="0.00">

                        </div>

                    </div>
                    <div class="cart-summary">

                        <div class="cart-summary-row">

                            <span>
                                عدد القطع
                            </span>

                            <strong id="cartQuantity">
                                0
                            </strong>

                        </div>

                        <div class="cart-summary-row">

                            <span>
                                المجموع قبل الخصم
                            </span>

                            <strong id="cartSubtotal">
                                0.00
                            </strong>

                        </div>

                        <div class="cart-summary-row">

                            <span>
                                الخصم
                            </span>

                            <strong id="cartDiscount">
                                0.00
                            </strong>

                        </div>

                        <div class="cart-summary-row total">

                            <span>
                                الإجمالي النهائي
                            </span>

                            <strong id="cartTotal">
                                0.00
                            </strong>

                        </div>

                    </div>

                    <div id="cartHiddenInputs"></div>

                    <button type="submit" class="checkout-button" id="checkoutButton" disabled>
                        حفظ الفاتورة
                    </button>

                </aside>

            </div>

        </form>

    </main>
    <script>
        const productCards = document.querySelectorAll('.pos-product-card');

        const productSearch = document.getElementById('productSearch');
        const searchEmptyState = document.getElementById('searchEmptyState');

        const cartItemsContainer = document.getElementById('cartItems');
        const cartEmptyState = document.getElementById('cartEmptyState');

        const cartItemsCount = document.getElementById('cartItemsCount');
        const cartQuantity = document.getElementById('cartQuantity');
        const cartTotal = document.getElementById('cartTotal');

        const checkoutButton = document.getElementById('checkoutButton');
        const hiddenInputsContainer = document.getElementById('cartHiddenInputs');
        const saleForm = document.getElementById('saleForm');
        const discountInput = document.getElementById('discountAmount');
        const cartSubtotal = document.getElementById('cartSubtotal');
        const cartDiscount = document.getElementById('cartDiscount');

        const cart = {};

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value;
            return div.innerHTML;
        }

        function findProductCard(productId) {
            return document.querySelector(
                `.pos-product-card[data-id="${productId}"]`
            );
        }

        function showAddedEffect(productId) {
            const card = findProductCard(productId);

            if (!card) {
                return;
            }

            card.classList.remove('product-added-effect');

            void card.offsetWidth;

            card.classList.add('product-added-effect');

            window.setTimeout(() => {
                card.classList.remove('product-added-effect');
            }, 500);
        }

        function updateProductCardStates() {
            productCards.forEach((card) => {
                const productId = String(card.dataset.id);
                const product = cart[productId];

                card.classList.toggle(
                    'in-cart',
                    Boolean(product)
                );

                let badge = card.querySelector('.product-cart-badge');

                if (product) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'product-cart-badge';
                        card.appendChild(badge);
                    }

                    badge.textContent = product.quantity;
                } else if (badge) {
                    badge.remove();
                }
            });
        }

        function addProductToCart(product) {
            const productId = String(product.id);

            if (cart[productId]) {
                if (cart[productId].quantity >= product.stock) {
                    alert('لا يمكن تجاوز الكمية المتوفرة في المخزون.');
                    return;
                }

                cart[productId].quantity += 1;
            } else {
                cart[productId] = {
                    id: product.id,
                    name: product.name,
                    price: product.price,
                    stock: product.stock,
                    quantity: 1
                };
            }

            showAddedEffect(productId);
            renderCart();
        }

        function increaseQuantity(productId) {
            const product = cart[productId];

            if (!product) {
                return;
            }

            if (product.quantity >= product.stock) {
                alert('الكمية المطلوبة أكبر من المتوفر.');
                return;
            }

            product.quantity += 1;

            showAddedEffect(productId);
            renderCart();
        }

        function decreaseQuantity(productId) {
            const product = cart[productId];

            if (!product) {
                return;
            }

            product.quantity -= 1;

            if (product.quantity <= 0) {
                delete cart[productId];
            }

            renderCart();
        }

        function removeFromCart(productId) {
            delete cart[productId];
            renderCart();
        }

        function updateQuantity(productId, value) {
            const product = cart[productId];

            if (!product) {
                return;
            }

            let quantity = Number.parseInt(value, 10);

            if (!Number.isInteger(quantity) || quantity < 1) {
                quantity = 1;
            }

            if (quantity > product.stock) {
                quantity = product.stock;
                alert('تم تعديل الكمية حسب المخزون المتوفر.');
            }

            product.quantity = quantity;
            renderCart();
        }

        function renderCart() {
            const items = Object.values(cart);

            cartItemsContainer.innerHTML = '';
            hiddenInputsContainer.innerHTML = '';

            if (items.length === 0) {
                cartItemsContainer.appendChild(cartEmptyState);
                cartEmptyState.hidden = false;

                cartItemsCount.textContent = '0';
                cartQuantity.textContent = '0';
                cartSubtotal.textContent = '0.00';
                cartDiscount.textContent = '0.00';
                cartTotal.textContent = '0.00';
                checkoutButton.disabled = true;

                updateProductCardStates();
                return;
            }

            cartEmptyState.hidden = true;

            let totalQuantity = 0;
            let totalAmount = 0;

            items.forEach((product) => {
                const lineTotal = product.price * product.quantity;

                totalQuantity += product.quantity;
                totalAmount += lineTotal;

                const item = document.createElement('div');

                item.className = 'cart-item';

                item.innerHTML = `
                <div class="cart-item-main">

                    <div class="cart-item-info">
                        <strong>
                            ${escapeHtml(product.name)}
                        </strong>

                        <small>
                            ${product.price.toFixed(2)}
                            ×
                            ${product.quantity}
                        </small>
                    </div>

                    <button
                        type="button"
                        class="cart-remove-button"
                        aria-label="حذف المنتج"
                    >
                        ×
                    </button>

                </div>

                <div class="cart-item-bottom">

                    <div class="quantity-control">

                        <button
                            type="button"
                            class="quantity-plus"
                        >
                            +
                        </button>

                        <input
                            type="number"
                            min="1"
                            max="${product.stock}"
                            value="${product.quantity}"
                            class="quantity-input"
                        >

                        <button
                            type="button"
                            class="quantity-minus"
                        >
                            −
                        </button>

                    </div>

                    <strong class="cart-line-total">
                        ${lineTotal.toFixed(2)}
                    </strong>

                </div>
            `;

                item.querySelector('.quantity-plus')
                    .addEventListener('click', () => {
                        increaseQuantity(String(product.id));
                    });

                item.querySelector('.quantity-minus')
                    .addEventListener('click', () => {
                        decreaseQuantity(String(product.id));
                    });

                item.querySelector('.cart-remove-button')
                    .addEventListener('click', () => {
                        removeFromCart(String(product.id));
                    });

                item.querySelector('.quantity-input')
                    .addEventListener('change', (event) => {
                        updateQuantity(
                            String(product.id),
                            event.target.value
                        );
                    });

                cartItemsContainer.appendChild(item);

                const selectedInput = document.createElement('input');

                selectedInput.type = 'hidden';
                selectedInput.name = 'selected_products[]';
                selectedInput.value = product.id;

                hiddenInputsContainer.appendChild(selectedInput);

                const quantityInput = document.createElement('input');

                quantityInput.type = 'hidden';
                quantityInput.name = `quantities[${product.id}]`;
                quantityInput.value = product.quantity;

                hiddenInputsContainer.appendChild(quantityInput);
            });

            cartItemsCount.textContent = String(items.length);
            cartQuantity.textContent = String(totalQuantity);
            let discount = Number.parseFloat(discountInput.value);

            if (!Number.isFinite(discount) || discount < 0) {
                discount = 0;
            }

            if (discount > totalAmount) {
                discount = totalAmount;
                discountInput.value = discount.toFixed(2);
            }

            const finalTotal = totalAmount - discount;

            cartSubtotal.textContent = totalAmount.toFixed(2);
            cartDiscount.textContent = discount.toFixed(2);
            cartTotal.textContent = finalTotal.toFixed(2);
            checkoutButton.disabled = false;

            updateProductCardStates();
        }

        function getProductFromCard(card) {
            return {
                id: Number(card.dataset.id),
                name: card.dataset.name,
                barcode: card.dataset.barcode,
                price: Number(card.dataset.price),
                stock: Number(card.dataset.stock)
            };
        }

        function filterProducts(searchValue) {
            let visibleProducts = 0;

            productCards.forEach((card) => {
                const productName = card.dataset.name.toLowerCase();
                const productBarcode = card.dataset.barcode.toLowerCase();

                const isVisible =
                    productName.includes(searchValue)
                    || productBarcode.includes(searchValue);

                card.hidden = !isVisible;

                if (isVisible) {
                    visibleProducts += 1;
                }
            });

            searchEmptyState.hidden = visibleProducts !== 0;

            return visibleProducts;
        }

        function addProductByExactBarcode(barcode) {
            const normalizedBarcode = barcode.trim().toLowerCase();

            if (normalizedBarcode === '') {
                return false;
            }

            const matchingCard = Array.from(productCards).find((card) => {
                return card.dataset.barcode
                    .trim()
                    .toLowerCase() === normalizedBarcode;
            });

            if (!matchingCard) {
                return false;
            }

            addProductToCart(getProductFromCard(matchingCard));

            productSearch.value = '';
            filterProducts('');

            return true;
        }

        productCards.forEach((card) => {
            card.addEventListener('click', () => {
                addProductToCart(getProductFromCard(card));
            });
        });

        productSearch.addEventListener('input', () => {
            const searchValue = productSearch.value
                .trim()
                .toLowerCase();

            filterProducts(searchValue);
        });

        productSearch.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();

            const searchValue = productSearch.value.trim();

            if (searchValue === '') {
                return;
            }

            const addedByBarcode = addProductByExactBarcode(searchValue);

            if (addedByBarcode) {
                return;
            }

            const visibleCards = Array.from(productCards).filter(
                (card) => !card.hidden
            );

            if (visibleCards.length === 1) {
                addProductToCart(
                    getProductFromCard(visibleCards[0])
                );

                productSearch.value = '';
                filterProducts('');

                return;
            }

            alert('لم يتم العثور على باركود مطابق بشكل مباشر.');
        });
        
        discountInput.addEventListener('input', () => {
            renderCart();
        });

        saleForm.addEventListener('submit', (event) => {
            if (Object.keys(cart).length === 0) {
                event.preventDefault();
                alert('أضف منتجًا واحدًا على الأقل إلى السلة.');
            }
        });

    </script>

    <script src="customer_picker.js?v=<?= filemtime(__DIR__ . '/customer_picker.js') ?>" defer></script>
</body>

</html>