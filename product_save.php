<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/inventory.php';
require_post_csrf();
try {
    $id=nonnegative_int($_POST['id'] ?? '0');
    $name=post_text('name'); $barcode=post_text('barcode');
    $price=decimal_amount(money_cents($_POST['price'] ?? ''));
    $quantity=nonnegative_int($_POST['quantity'] ?? '');
    if ($name==='' || mb_strlen($name)>100 || mb_strlen($barcode)>50) throw new InvalidArgumentException('راجع اسم المنتج والباركود.');
    $barcode=$barcode!=='' ? $barcode : null;
    begin_stock_transaction($pdo);
    if ($id>0) {
        $current=lock_product($pdo,$id);
        if (nonnegative_int($_POST['original_quantity'] ?? '') !== (int)$current['quantity']) throw new RuntimeException('تغيرت كمية المخزون أثناء التعديل. أعد فتح المنتج ثم حاول مجدداً.');
        if ($quantity<reserved_quantity($pdo,$id)) throw new InvalidArgumentException('الكمية لا يمكن أن تقل عن الكميات المحجوزة.');
        $s=$pdo->prepare('UPDATE products SET name=?, barcode=?, price=?, quantity=? WHERE id=?');
        $s->execute([$name,$barcode,$price,$quantity,$id]);
        $_SESSION['message']='تم تعديل المنتج.';
    } else {
        $s=$pdo->prepare('INSERT INTO products(name,barcode,price,quantity) VALUES (?,?,?,?)');
        $s->execute([$name,$barcode,$price,$quantity]);
        $_SESSION['message']='تمت إضافة المنتج.';
    }
    $pdo->commit();
} catch(Throwable $e) {
    if($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['message']=($e instanceof PDOException && $e->getCode()==='23000')?'تعذر الحفظ. تأكد أن الباركود غير مكرر.':friendly_error($e);
}
header('Location: products.php'); exit;
