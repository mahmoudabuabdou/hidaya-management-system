<?php
require_once __DIR__ . '/security.php';
start_session();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <title>تسجيل الدخول | هداية</title>
    <style>
        :root{color-scheme:light;--navy:#152c49;--blue:#1f5fae;--ink:#182d45;--muted:#60728a;--line:#d9e2ec;--paper:#f1f5fa}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;min-height:100svh;font-family:Tahoma,Arial,"Noto Sans Arabic",sans-serif;color:var(--ink);background:radial-gradient(ellipse at 9% 12%,#e1edfc 0,transparent 39%),var(--paper);display:flex;flex-direction:column;line-height:1.75}
        button,input{font:inherit}button{cursor:pointer}svg{display:block;flex-shrink:0}
        .shell{width:min(1170px,calc(100% - 64px));margin:auto;display:flex;flex-direction:column;gap:24px;padding:32px 0}
        .top{display:flex;align-items:center;justify-content:space-between;gap:20px}
        .brand{display:flex;align-items:center;gap:12px}
        .brand-icon{width:48px;height:48px;border-radius:14px;background:var(--blue);color:white;display:grid;place-items:center;box-shadow:0 5px 16px #1f5fae29}
        .brand-name{font-size:23px;line-height:1.2;font-weight:800;letter-spacing:-.5px}
        .brand-en{font:700 10px/1.5 Arial,sans-serif;letter-spacing:2px;color:var(--muted);margin-top:5px;direction:ltr}
        .internal{display:flex;align-items:center;gap:7px;font-size:12px;color:#4d647e;border:1px solid #d4dfeb;border-radius:40px;padding:7px 14px;background:#ffffff80}
        .layout{display:grid;grid-template-columns:1.13fr 1fr;border:1px solid #e0e7f0;border-radius:28px;overflow:hidden;background:#fff;box-shadow:0 25px 70px #22395412,0 5px 18px #22395409;min-height:580px}
        .hero{position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(145deg,#10263f 0%,#1b3e69 58%,#245b96 100%);color:#fff;padding:44px 42px;display:flex;flex-direction:column;justify-content:space-between;gap:34px}
        .hero:before{content:"";position:absolute;z-index:-1;width:430px;height:430px;border:1px solid #ffffff19;border-radius:50%;left:-260px;top:-180px;box-shadow:0 0 0 40px #ffffff05,0 0 0 85px #ffffff04,0 0 0 130px #ffffff03}
        .hero:after{content:"";position:absolute;z-index:-1;inset:0;background:radial-gradient(ellipse at 10% 95%,#7aafea25,transparent 54%);pointer-events:none}
        .hero-kicker{display:flex;align-items:center;gap:9px;color:#c6dcf7;font-size:13px;font-weight:bold}
        .hero-kicker:before{content:"";height:8px;width:8px;border-radius:50%;background:#f3ce91;box-shadow:0 0 0 5px #f3ce9120}
        .hero h1{font-size:clamp(29px,3.3vw,47px);line-height:1.55;letter-spacing:-1.4px;margin:22px 0 12px;max-width:460px}
        .hero h1 span{color:#cce1ff}
        .hero p{color:#d6e4f5;font-size:14px;line-height:2;max-width:430px;margin:0}
        .features{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .feature{display:flex;align-items:center;gap:10px;border:1px solid #ffffff23;background:#ffffff0b;border-radius:13px;padding:12px 10px;color:#f0f6ff;font-size:13px;font-weight:700;min-width:0}
        .feature-icon{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:#ffffff14;color:#b9d6ff}
        .hero-end{display:flex;align-items:center;gap:9px;color:#ccdbed;font-size:11px;border-top:1px solid #ffffff21;padding-top:19px}
        .form-pane{display:flex;align-items:center;justify-content:center;padding:42px 48px;min-width:0}
        .form-inner{width:100%;max-width:390px}
        .form-icon{width:47px;height:47px;display:grid;place-items:center;color:var(--blue);background:#eaf2fd;border:1px solid #dae8fb;border-radius:13px;margin-bottom:18px}
        .eyebrow{font-size:12px;color:var(--blue);font-weight:bold;margin:0 0 4px}
        h2{font-size:31px;line-height:1.5;letter-spacing:-.8px;margin:0 0 4px}
        .intro{font-size:14px;color:var(--muted);margin:0 0 24px}
        .field{margin-bottom:18px}
        label{display:block;font-size:13px;font-weight:700;margin-bottom:7px}
        .input-wrap{position:relative;display:flex;align-items:center}
        .input-icon{position:absolute;right:14px;pointer-events:none;color:#74869c}
        input{width:100%;height:53px;padding:0 43px 0 14px;border:1px solid var(--line);border-radius:11px;background:#f8fafc;color:var(--ink);font-size:15px;min-width:0;transition:border-color .18s,box-shadow .18s,background .18s}
        input[name=password]{padding-left:49px}
        input::placeholder{color:#7a899b;font-size:13px}
        input:focus{outline:none;border-color:#5189cf;box-shadow:0 0 0 4px #1f5fae17;background:#fff}
        .toggle{position:absolute;left:7px;width:39px;height:39px;display:grid;place-items:center;background:transparent;border:0;color:#526a85;border-radius:8px;padding:0}
        .toggle[hidden]{display:none}
        .toggle:hover{background:#e6edf7;color:var(--blue)}
        .submit{margin-top:6px;width:100%;height:53px;display:flex;align-items:center;justify-content:center;gap:12px;color:#fff;border:0;border-radius:11px;background:linear-gradient(105deg,#1f5fae,#1b4e91);font-weight:700;font-size:15px;box-shadow:0 6px 16px #1f5fae25;transition:transform .18s,box-shadow .18s,background .18s}
        .submit:hover{transform:translateY(-2px);box-shadow:0 9px 18px #1f5fae35}.submit:active{transform:translateY(0)}
        button:focus-visible{outline:3px solid #75a4e0;outline-offset:3px}
        .notice{display:flex;align-items:flex-start;gap:8px;background:#fff2f1;border:1px solid #f4d2ce;border-radius:11px;color:#9c312c;padding:11px 12px;font-size:13px;margin-bottom:19px;overflow-wrap:anywhere}
        .notice svg{margin-top:3px}
        .help{display:flex;align-items:flex-start;gap:8px;border-top:1px solid #e9edf3;margin-top:23px;padding-top:17px;color:var(--muted);font-size:12px;line-height:1.8}
        .help svg{margin-top:3px;color:#768ea9}
        footer{text-align:center;color:#64768c;font-size:11px;line-height:1.8}
        .hero,.form-inner{animation:enter .55s ease both}.form-inner{animation-delay:.08s}
        @keyframes enter{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
        @media(max-width:950px){.shell{width:calc(100% - 40px)}.hero{padding:35px 27px}.form-pane{padding:35px 28px}.feature{font-size:12px;gap:8px}.feature-icon{width:32px;height:32px}}
        @media(max-width:700px){.shell{width:calc(100% - 28px);padding:18px 0;gap:17px}.top{gap:8px}.brand-icon{width:42px;height:42px}.brand-name{font-size:20px}.internal{font-size:10px;padding:6px 9px}.layout{grid-template-columns:1fr;border-radius:20px;min-height:0}.hero{padding:24px;gap:0}.hero h1{font-size:26px;line-height:1.6;margin:12px 0 5px;letter-spacing:-.5px}.hero p{font-size:12px}.hero-kicker{font-size:11px}.features,.hero-end{display:none}.form-pane{padding:26px 23px 30px}.form-icon{width:40px;height:40px;margin-bottom:12px}h2{font-size:27px}.intro{margin-bottom:20px}.field{margin-bottom:15px}.help{margin-top:18px;padding-top:13px}}
        @media(max-width:360px){.internal{display:none}.hero,.form-pane{padding-right:18px;padding-left:18px}.shell{width:calc(100% - 20px)}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;transition:none!important}}
    </style>
</head>
<body>
    <main class="shell">
        <header class="top">
            <div class="brand">
                <span class="brand-icon" aria-hidden="true"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H8.5C4 8 4 2 7.5 3.5 10 4.4 12 8 12 8zm0 0h3.5C20 8 20 2 16.5 3.5 14 4.4 12 8 12 8z"/></svg></span>
                <div><div class="brand-name">هداية</div><div class="brand-en">HIDAYA MANAGEMENT</div></div>
            </div>
            <span class="internal"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg> نظام الإدارة الداخلي</span>
        </header>
        <div class="layout">
            <section class="hero" aria-labelledby="hero-heading">
                <div>
                    <div class="hero-kicker">مساحة عملك اليومية</div>
                    <h1 id="hero-heading">كل تفاصيل محلك،<br><span>في مكان واحد.</span></h1>
                    <p>نظام هداية لإدارة المبيعات والمخزون والحجوزات، ومتابعة أعمال المحل من واجهة موحدة.</p>
                </div>
                <div class="features" aria-label="أقسام النظام">
                    <div class="feature"><span class="feature-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6m-6 4h3"/></svg></span> المبيعات والفواتير</div>
                    <div class="feature"><span class="feature-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M7.5 5l9 4"/></svg></span> المنتجات والمخزون</div>
                    <div class="feature"><span class="feature-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg></span> إدارة الحجوزات</div>
                    <div class="feature"><span class="feature-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v16h16M8 15v-4m5 4V7m5 8V4"/></svg></span> التقارير والإحصائيات</div>
                </div>
                <div class="hero-end"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6zM9 12l2 2 4-4"/></svg> مخصص للإدارة والموظفين المصرح لهم</div>
            </section>
            <section class="form-pane" aria-labelledby="login-heading">
                <div class="form-inner">
                    <div class="form-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></svg></div>
                    <p class="eyebrow">أهلاً بعودتك</p>
                    <h2 id="login-heading">تسجيل الدخول</h2>
                    <p class="intro">أدخل بيانات حسابك للوصول إلى نظام هداية.</p>
                    <?php if ($error !== ''): ?>
                        <div class="notice" role="alert"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></svg><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <form method="POST" action="auth.php">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="username">اسم المستخدم</label>
                            <div class="input-wrap">
                                <svg class="input-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                                <input id="username" type="text" name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="أدخل اسم المستخدم">
                            </div>
                        </div>
                        <div class="field">
                            <label for="password">كلمة المرور</label>
                            <div class="input-wrap">
                                <svg class="input-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="أدخل كلمة المرور">
                                <button type="button" class="toggle" id="password-toggle" aria-controls="password" aria-pressed="false" aria-label="إظهار كلمة المرور" title="إظهار كلمة المرور" hidden><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path id="eye-slash" d="m3 3 18 18" visibility="hidden"/></svg></button>
                            </div>
                        </div>
                        <button type="submit" class="submit">دخول إلى النظام <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg></button>
                    </form>
                    <div class="help"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg> عند مواجهة مشكلة في تسجيل الدخول، يرجى التواصل مع مسؤول النظام.</div>
                </div>
            </section>
        </div>
        <footer>هداية &nbsp;·&nbsp; نظام إدارة المحل والمبيعات والحجوزات</footer>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('password-toggle');
        passwordToggle.hidden = false;
        passwordToggle.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            const label = show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور';
            passwordToggle.setAttribute('aria-pressed', String(show));
            passwordToggle.setAttribute('aria-label', label);
            passwordToggle.title = label;
            document.getElementById('eye-slash').setAttribute('visibility', show ? 'visible' : 'hidden');
        });
    </script>
</body>
</html>
