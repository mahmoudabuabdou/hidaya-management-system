<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/inventory.php';
require_post_csrf();
try {
    $customerId = post_text('customer_id') === '' ? null : nonnegative_int(post_text('customer_id'));
    $selected = $_POST['selected_products'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    if (!is_array($selected) || !$selected || !is_array($quantities)) throw new InvalidArgumentException('اختر منتجاً واحداً على الأقل.');
    $discount = money_cents(post_text('discount_amount','0'));
    $method = post_text('payment_method','cash');
    if (!in_array($method,['cash','card','transfer'],true)) throw new InvalidArgumentException('طريقة الدفع غير صحيحة.');
    $requested=[];
    foreach ($selected as $value) {
        $id=nonnegative_int($value); $qty=nonnegative_int($quantities[$id] ?? 0);
        if (!$id || !$qty || isset($requested[$id])) throw new InvalidArgumentException('منتج مكرر أو كمية غير صحيحة.');
        $requested[$id]=$qty;
    }
    ksort($requested,SORT_NUMERIC);
    begin_stock_transaction($pdo);
    $items=[]; $subtotal=0;
    foreach ($requested as $id=>$qty) {
        $product=lock_product($pdo,$id);
        if ($qty>available_quantity($pdo,$product)) throw new RuntimeException('الكمية المطلوبة أكبر من المخزون المتاح للمنتج: '.$product['name']);
        $price=money_cents((string)$product['price']);
        if ($price && $qty>intdiv(9999999999-$subtotal,$price)) throw new InvalidArgumentException('إجمالي الفاتورة خارج النطاق المسموح.');
        $subtotal+=$price*$qty; $items[]=[$id,$qty,decimal_amount($price)];
    }
    if ($discount>$subtotal) throw new InvalidArgumentException('الخصم أكبر من إجمالي الفاتورة.');
    $s=$pdo->prepare('INSERT INTO sales(user_id,customer_id,total_amount,discount_amount,payment_method) VALUES (?,?,?,?,?)');
    $s->execute([(int)$_SESSION['user_id'],$customerId,decimal_amount($subtotal-$discount),decimal_amount($discount),$method]);
    $saleId=(int)$pdo->lastInsertId();
    $s=$pdo->prepare('INSERT INTO sales_details(sale_id,product_id,quantity,price_at_sale) VALUES (?,?,?,?)');
    foreach ($items as [$id,$qty,$price]) { $s->execute([$saleId,$id,$qty,$price]); decrease_stock($pdo,$id,$qty); }
    $pdo->commit(); header('Location: sale_view.php?id='.$saleId); exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['sale_error']=friendly_error($e); header('Location: sale_create.php'); exit;
}
