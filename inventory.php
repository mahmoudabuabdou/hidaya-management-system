<?php
require_once __DIR__ . '/security.php';
const ACTIVE_RESERVATIONS = ['pending','preparing','ready'];
function begin_stock_transaction(PDO $pdo): void {
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
}
function reserved_quantity(PDO $pdo, int $productId): int {
    $s=$pdo->prepare("SELECT COALESCE(SUM(rd.quantity),0) FROM reservation_details rd JOIN reservations r ON r.id=rd.reservation_id WHERE rd.product_id=:id AND r.status IN ('pending','preparing','ready')");
    $s->execute(['id'=>$productId]); return (int)$s->fetchColumn();
}
function available_quantity(PDO $pdo, array $product): int {
    return max(0, (int)$product['quantity'] - reserved_quantity($pdo,(int)$product['id']));
}
function available_products(PDO $pdo): array {
    return $pdo->query("SELECT p.id,p.name,p.barcode,p.price,GREATEST(0,p.quantity-COALESCE(h.qty,0)) AS quantity FROM products p LEFT JOIN (SELECT rd.product_id,SUM(rd.quantity) qty FROM reservation_details rd JOIN reservations r ON r.id=rd.reservation_id WHERE r.status IN ('pending','preparing','ready') GROUP BY rd.product_id) h ON h.product_id=p.id WHERE p.quantity>COALESCE(h.qty,0) ORDER BY p.name")->fetchAll();
}
function decrease_stock(PDO $pdo,int $id,int $qty): void {
    $s=$pdo->prepare('UPDATE products SET quantity=quantity-:qty WHERE id=:id AND quantity>=:minimum');
    $s->execute(['qty'=>$qty,'id'=>$id,'minimum'=>$qty]);
    if ($s->rowCount()!==1) throw new RuntimeException('المخزون غير كافٍ. لم يتم حفظ العملية.');
}
function lock_product(PDO $pdo,int $id): array {
    $s=$pdo->prepare('SELECT id,name,price,quantity FROM products WHERE id=:id FOR UPDATE');
    $s->execute(['id'=>$id]); $p=$s->fetch();
    if (!$p) throw new RuntimeException('المنتج غير موجود.'); return $p;
}
