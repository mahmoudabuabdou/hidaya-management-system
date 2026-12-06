<?php
require_once __DIR__ . '/auth_check.php';
header('Content-Type: application/json; charset=utf-8');
require_post_csrf();
try {
    $customerName = post_text('name');
    $customerPhone = post_text('phone');
    if ($customerName === '' || mb_strlen($customerName, 'UTF-8') > 100 || mb_strlen($customerPhone, 'UTF-8') > 20) {
        throw new InvalidArgumentException('اسم الزبون مطلوب (حتى 100 حرف) ورقم الهاتف حتى 20 حرفاً.');
    }
    $stmt = $pdo->prepare('INSERT INTO customers (name, phone) VALUES (:name, :phone)');
    $stmt->execute(['name'=>$customerName,'phone'=>$customerPhone !== '' ? $customerPhone : null]);
    echo json_encode(['ok'=>true, 'customer'=>['id'=>(int)$pdo->lastInsertId(),'name'=>$customerName,'phone'=>$customerPhone]], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(['ok'=>false,'message'=>friendly_error($e)], JSON_UNESCAPED_UNICODE);
}
