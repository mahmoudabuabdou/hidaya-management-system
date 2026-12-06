<?php
require_once __DIR__ . '/admin_check.php';
require_once __DIR__ . '/config.php';

require_post_csrf();
$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $_SESSION['message'] = 'تم حذف المنتج.';
    } catch (PDOException $e) {
        $_SESSION['message'] = 'تعذر حذف المنتج. قد يكون مرتبطاً بفاتورة أو حجز سابق.';
    }
}

header('Location: products.php');
exit;
