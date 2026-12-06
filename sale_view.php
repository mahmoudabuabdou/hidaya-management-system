<?php

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    die('رقم الفاتورة غير صحيح.');
}

/*
|--------------------------------------------------------------------------
| بيانات الفاتورة
|--------------------------------------------------------------------------
*/

$saleStmt = $pdo->prepare(
    'SELECT
        s.id,
        s.total_amount,
        s.discount_amount,
        s.payment_method,
        s.created_at,
        u.username,
        c.name AS customer_name,
        c.phone AS customer_phone
     FROM sales s
     LEFT JOIN users u
        ON u.id = s.user_id
     LEFT JOIN customers c
        ON c.id = s.customer_id
     WHERE s.id = :id
     LIMIT 1'
);

$saleStmt->execute([
    'id' => $id
]);

$sale = $saleStmt->fetch();

if (!$sale) {
    http_response_code(404);
    die('الفاتورة غير موجودة.');
}

/*
|--------------------------------------------------------------------------
| تفاصيل الفاتورة
|--------------------------------------------------------------------------
*/

$detailsStmt = $pdo->prepare(
    'SELECT
        sd.quantity,
        sd.price_at_sale,
        p.name AS product_name,
        p.barcode
     FROM sales_details sd
     INNER JOIN products p
        ON p.id = sd.product_id
     WHERE sd.sale_id = :sale_id
     ORDER BY sd.id'
);

$detailsStmt->execute([
    'sale_id' => $id
]);

$details = $detailsStmt->fetchAll();

// Use the historical unit prices and stored invoice total, not current prices.
function invoice_escape($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function invoice_money(int $cents): string { return number_format($cents / 100, 2, '.', ','); }
$subtotal = 0; $quantityTotal = 0; $items = [];
foreach ($details as $detail) {
    $qty = (int)$detail['quantity'];
    $unit = money_cents((string)$detail['price_at_sale']);
    $line = $qty * $unit;
    $subtotal += $line; $quantityTotal += $qty;
    $items[] = ['name'=>(string)$detail['product_name'], 'barcode'=>(string)($detail['barcode'] ?? ''), 'qty'=>$qty,'unit'=>invoice_money($unit),'total'=>invoice_money($line)];
}
$discount = money_cents((string)($sale['discount_amount'] ?? '0'));
$total = money_cents((string)$sale['total_amount']);
$payment = ['cash'=>'نقدي','card'=>'بطاقة','transfer'=>'تحويل'][$sale['payment_method']] ?? 'غير محدد';
$invoiceNo = str_pad((string)$id, 4, '0', STR_PAD_LEFT);
$customer = trim((string)($sale['customer_name'] ?? '')) ?: 'زبون نقدي';
$phone = trim((string)($sale['customer_phone'] ?? ''));
$date = (string)$sale['created_at'];
$invoice = ['number'=>$invoiceNo, 'date'=>$date, 'customer'=>$customer, 'phone'=>$phone, 'payment'=>$payment, 'items'=>$items, 'quantity'=>$quantityTotal, 'subtotal'=>invoice_money($subtotal), 'discount'=>invoice_money($discount), 'total'=>invoice_money($total), 'consistent'=>($subtotal-$discount===$total && count($items)>0)];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>هداية | فاتورة <?= invoice_escape($invoiceNo) ?></title>
<link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__.'/style.css') ?>">
<link rel="stylesheet" href="invoice_v12.css?v=<?= filemtime(__DIR__.'/invoice_v12.css') ?>">
<style id="invoicePageSize">@page {size:A4; margin:12mm;}</style>
</head>
<body class="hidaya-invoice">
<div class="no-print"><?php require __DIR__.'/header.php'; ?></div>
<main class="hi-invoice-shell">
    <section class="hi-toolbar no-print">
        <div><span class="hi-kicker">المبيعات / تفاصيل الفاتورة</span><h1>فاتورة #<?= invoice_escape($invoiceNo) ?></h1><p>يمكنك طباعة الفاتورة أو مشاركة نسخة منها.</p><p>الموظف: <?= invoice_escape($sale['username'] ?? '—') ?></p></div>
        <div class="hi-actions">
            <a class="hi-btn hi-secondary" href="sales.php">العودة للمبيعات</a>
            <a class="hi-btn hi-primary" href="sale_create.php">+ فاتورة جديدة</a>
        </div>
    </section>
    <?php if (!$invoice['consistent']): ?>
        <div class="hi-warning no-print">تنبيه: تفاصيل الفاتورة لا تطابق الإجمالي المحفوظ أو لا توجد بنود. راجع السجل قبل مشاركته أو طباعته. لم يتم تعديل أي مبلغ محفوظ.</div>
    <?php endif; ?>
    <section class="hi-tools no-print" aria-label="خيارات الفاتورة">
        <div class="hi-actions">
            <button type="button" class="hi-btn hi-primary" id="printA4">طباعة A4</button>
            <button type="button" class="hi-btn hi-secondary" id="printThermal">طباعة حرارية 80mm</button>
            <button type="button" class="hi-btn hi-secondary" id="downloadPdf">تحميل PDF</button>
            <button type="button" class="hi-btn hi-whatsapp" id="showWhatsApp" <?= $phone===''?'disabled':'' ?>>إرسال عبر واتساب</button>
        </div>
        <p class="hi-tool-note">ملف PDF يُنشأ محلياً على جهازك. الطباعة الحرارية تحتاج اختيار ورق 80mm في إعدادات الطابعة.</p>
        <?php if($phone===''): ?><p class="hi-tool-note">الواتساب غير متاح لأن الفاتورة لا تحتوي على رقم هاتف للزبون.</p><?php endif; ?>
        <div id="whatsappPanel" class="hi-wa-panel" hidden>
            <label for="whatsappNumber">رقم واتساب الزبون (تحقق من رمز الدولة)</label>
            <input id="whatsappNumber" type="tel" maxlength="25" dir="ltr" autocomplete="off">
            <p id="phoneHint" class="hi-tool-note"></p>
            <label for="whatsappMessage">نص الرسالة</label>
            <textarea id="whatsappMessage" rows="8" readonly></textarea>
            <label class="hi-checkbox"><input type="checkbox" id="confirmWhatsApp"> تأكدت من الرقم وموافقة الزبون على استلام الفاتورة.</label>
            <a id="openWhatsApp" class="hi-btn hi-whatsapp" target="_blank" rel="noopener noreferrer" aria-disabled="true">تحميل PDF وفتح المحادثة</a>
            <p class="hi-tool-note">بعد فتح واتساب، أرفق ملف PDF الذي تم تنزيله واضغط إرسال بنفسك. لن يرسل النظام أي شيء تلقائياً.</p>
        </div>
        <p class="hi-tool-note" id="invoiceActionStatus" role="status"></p>
    </section>
    <article class="hi-paper" aria-label="فاتورة المبيعات">
        <div class="hi-paper-head">
            <div class="hi-brand"><svg viewBox="0 0 48 48" width="47" height="47" aria-hidden="true"><rect width="48" height="48" rx="11" fill="#1f5fae"/><path d="M12 22h24v15H12zM10 16h28v6H10zM24 16v21M24 16c-12 0-10-12-4-8 3 2 4 8 4 8m0 0c12 0 10-12 4-8-3 2-4 8-4 8" fill="none" stroke="white" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/></svg><div><h2>محل هداية</h2><p dir="ltr">HIDAYA</p></div></div>
            <div class="hi-reference"><span>فاتورة مبيعات</span><strong dir="ltr">#<?= invoice_escape($invoiceNo) ?></strong></div>
        </div>
        <div class="hi-meta">
            <div><span>الزبون</span><strong><?= invoice_escape($customer) ?></strong></div>
            <div><span>رقم الهاتف</span><strong dir="ltr"><?= invoice_escape($phone?:'—') ?></strong></div>
            <div><span>التاريخ والوقت</span><strong dir="ltr"><?= invoice_escape($date) ?></strong></div>
            <div><span>طريقة الدفع</span><strong><?= invoice_escape($payment) ?></strong></div>
        </div>
        <table class="hi-items">
            <colgroup><col class="hi-col-index"><col class="hi-col-name"><col class="hi-col-qty"><col class="hi-col-unit"><col class="hi-col-total"></colgroup>
            <thead><tr><th scope="col">#</th><th scope="col">المنتج</th><th scope="col">الكمية</th><th scope="col">السعر</th><th scope="col">الإجمالي</th></tr></thead>
            <tbody>
            <?php foreach($items as $i=>$item): ?>
                <tr><td><?= $i+1 ?></td><td><strong><?= invoice_escape($item['name']) ?></strong><?php if($item['barcode']!==''): ?><small dir="ltr"><?= invoice_escape($item['barcode']) ?></small><?php endif; ?></td><td><?= $item['qty'] ?></td><td dir="ltr"><?= invoice_escape($item['unit']) ?></td><td dir="ltr"><strong><?= invoice_escape($item['total']) ?></strong></td></tr>
            <?php endforeach; ?>
            <?php if (!$items): ?><tr><td colspan="5">لا توجد بنود.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <div class="hi-paper-bottom">
            <div class="hi-thanks"><strong>شكراً لاختياركم محل هداية</strong><p>يرجى الاحتفاظ بهذه الفاتورة عند الحاجة إلى المراجعة.</p><small>جميع المبالغ بالشيكل.</small></div>
            <div class="hi-totals">
                <div><span>عدد القطع</span><b><?= $quantityTotal ?></b></div>
                <div><span>المجموع قبل الخصم</span><b dir="ltr"><?= invoice_escape($invoice['subtotal']) ?></b></div>
                <div><span>الخصم</span><b dir="ltr"><?= invoice_escape($invoice['discount']) ?></b></div>
                <div class="hi-total"><span>الإجمالي النهائي</span><b dir="ltr"><?= invoice_escape($invoice['total']) ?> ₪</b></div>
            </div>
        </div>
        <footer class="hi-footer"><span>هداية | فاتورة مبيعات</span><span dir="ltr">#<?= invoice_escape($invoiceNo) ?></span></footer>
    </article>
</main>
<script id="invoiceData" type="application/json"><?= json_encode($invoice, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script src="invoice_pdf.js?v=<?= filemtime(__DIR__.'/invoice_pdf.js') ?>" defer></script>
<script src="invoice_actions.js?v=<?= filemtime(__DIR__.'/invoice_actions.js') ?>" defer></script>
</body>
</html>
