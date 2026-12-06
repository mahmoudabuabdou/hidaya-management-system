<?php
require_once __DIR__ . '/admin_check.php';
require_post_csrf();
$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM customers WHERE id = :id');
        $stmt->execute(['id'=>$id]);
        $_SESSION['message'] = $stmt->rowCount() ? 'تم حذف الزبون.' : 'الزبون غير موجود.';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['message'] = $e->getCode() === '23000' ? 'لا يمكن حذف زبون مرتبط بمبيعات أو حجوزات سابقة.' : 'تعذر حذف الزبون.';
    }
}
header('Location: customers.php'); exit;
