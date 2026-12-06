<?php
// Shared session, CSRF and input validation helpers (PHP 8.1+).
function start_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'httponly'=>true,
            'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite'=>'Lax']);
        session_start();
    }
    header('Cache-Control: no-store');
}
function csrf_token(): string {
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8').'">';
}
function require_post_csrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(csrf_token(), $_POST['csrf_token'])) {
        http_response_code(403); exit('انتهت صلاحية النموذج. ارجع إلى الصفحة وحدّثها ثم حاول مجدداً.');
    }
}
function end_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'], 'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>'Lax']);
    }
    session_destroy();
}
function post_text(string $key, string $default = ''): string {
    $v = $_POST[$key] ?? $default;
    if (!is_string($v)) throw new InvalidArgumentException('بيانات النموذج غير صحيحة.');
    return trim($v);
}
function money_cents($value): int {
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', (string)$value)) throw new InvalidArgumentException('المبلغ يجب أن يكون رقماً غير سالب وبمنزلتين عشريتين كحد أقصى.');
    $parts = explode('.', (string)$value, 2);
    return ((int)$parts[0])*100 + (int)str_pad($parts[1] ?? '', 2, '0');
}
function decimal_amount(int $cents): string {
    if ($cents < 0 || $cents > 9999999999) throw new InvalidArgumentException('المبلغ خارج النطاق المسموح.');
    return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
}
function nonnegative_int($value): int {
    if ((!is_string($value) && !is_int($value)) || !preg_match('/^\d{1,10}$/D',(string)$value) || (int)$value > 2147483647) throw new InvalidArgumentException('الكمية أو الرقم غير صحيح.');
    return (int)$value;
}
function valid_date(string $value): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value && $value >= '1000-01-01';
}
function valid_time(string $value): bool {
    return $value === '' || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$value) === 1;
}
function friendly_error(Throwable $e): string {
    if ($e instanceof InvalidArgumentException || ($e instanceof RuntimeException && !($e instanceof PDOException))) return $e->getMessage();
    error_log((string)$e);
    return 'تعذر تنفيذ العملية. لم يتم حفظ عملية غير مكتملة.';
}
