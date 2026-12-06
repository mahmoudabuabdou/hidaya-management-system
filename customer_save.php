<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

require_post_csrf();

try {
$id = nonnegative_int($_POST['id'] ?? '0');
$name = post_text('name');
$phone = post_text('phone');

if ($name === '' || mb_strlen($name) > 100 || mb_strlen($phone) > 20) {
    $_SESSION['message'] = 'اسم الزبون مطلوب (حتى 100 حرف)، ورقم الهاتف حتى 20 حرفاً.';
    header('Location: customers.php');
    exit;
}

if ($id > 0) {
    $stmt = $pdo->prepare(
        'UPDATE customers
         SET name = :name, phone = :phone
         WHERE id = :id'
    );

    $stmt->execute([
        'name' => $name,
        'phone' => $phone !== '' ? $phone : null,
        'id' => $id,
    ]);

    $_SESSION['message'] = 'تم تعديل الزبون.';
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO customers (name, phone)
         VALUES (:name, :phone)'
    );

    $stmt->execute([
        'name' => $name,
        'phone' => $phone !== '' ? $phone : null,
    ]);

    $_SESSION['message'] = 'تمت إضافة الزبون.';
}

} catch (Throwable $e) {
    $_SESSION['message'] = friendly_error($e);
}
header('Location: customers.php');
exit;
