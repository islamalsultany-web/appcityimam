<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>تسجيل الدخول — بوابة المنتسب</title>
    <link rel="stylesheet" href="{{ asset('css/cairo-font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/responsive-shell.css') }}">
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/theme/login.css') }}?v=face-20261229">
</head>
<body class="app-ui login-page lg-page" data-no-context>
<a class="skip-link" href="#main-content">انتقل إلى المحتوى</a>

<div class="lg-shell">
    {{-- لوحة الهوية --}}
    <aside class="lg-brand" aria-label="عن البوابة">
        <div class="lg-brand-top">
            <a class="lg-org" href="{{ route('home') }}" aria-label="بوابة البرامج">
                <span class="lg-logo"><img src="{{ asset('brand-logo-clean.png') }}" alt="" data-hide-on-error></span>
                <span>
                    <strong>مدينة الإمام الحسين (عليه السلام) للزائرين</strong>
                    <small>بوابة المنتسب الرقمية</small>
                </span>
            </a>
            <span class="lg-time"><span id="lgDate">{{ now()->format('Y/m/d') }}</span> · <span id="lgClock">{{ now()->format('H:i') }}</span></span>
        </div>

        <div class="lg-brand-body">
            <h1 class="lg-title">بيانات المنتسب<br>في مكان واحد</h1>
            <p class="lg-lead">استفسارات ومتابعة إدارية ومالية، مع تدقيق واعتماد للإجابات وتقارير رسمية جاهزة للطباعة.</p>

            <ol class="lg-flow" id="lgFlow" aria-label="مسار الاستفسار">
                <li class="on" data-desc="يرسل المنتسب استفساره مع المرفقات ويتابع حالته من لوحته.">إرسال</li>
                <li data-desc="يستلم المجيب الاستفسار حسب نوعه، ويعالجه أو يطلب معلومات إضافية.">معالجة</li>
                <li data-desc="يراجع المدقق الإجابة قبل أن تصل إلى المنتسب، ويعتمدها أو يعيدها.">تدقيق</li>
                <li data-desc="تظهر الإجابة المعتمدة للمنتسب، ويمكن طباعتها أو طباعة تقرير شامل.">اعتماد</li>
            </ol>
            <p class="lg-flow-desc" id="lgFlowDesc" aria-live="polite">يرسل المنتسب استفساره مع المرفقات ويتابع حالته من لوحته.</p>

            <figure class="lg-chart" aria-hidden="true">
                <div class="lg-chart-row">
                    <div class="lg-bars">
                        <i class="h1"></i><i class="h2"></i><i class="h3"></i><i class="h4"></i><i class="h5"></i><i class="h6"></i><i class="h7 hot"></i>
                    </div>
                    <svg class="lg-ring" viewBox="0 0 42 42">
                        <circle cx="21" cy="21" r="15.915" fill="none" stroke-width="5" class="bg"></circle>
                        <circle cx="21" cy="21" r="15.915" fill="none" stroke-width="5" class="a" stroke-dasharray="62 38" stroke-dashoffset="25"></circle>
                        <circle cx="21" cy="21" r="15.915" fill="none" stroke-width="5" class="b" stroke-dasharray="24 76" stroke-dashoffset="-37"></circle>
                    </svg>
                </div>
                <figcaption>لوحتك تعرض مخططات الاستفسارات الشهرية وتوزيع الحالات (الشكل توضيحي)</figcaption>
            </figure>
        </div>

        <ul class="lg-features">
            <li>صلاحيات حسب الدور</li>
            <li>مصادقة ثنائية للمدراء</li>
            <li>سجل تدقيق للعمليات</li>
        </ul>
    </aside>

    {{-- نموذج الدخول --}}
    <main class="lg-form-side" id="main-content" tabindex="-1">
        <div class="lg-form-wrap">
            <div class="lg-tools">@include('partials.theme-toggle')</div>
            <div class="lg-form-head">
                <span class="lg-greet" id="lgGreeting">أهلاً بك</span>
                <h2>تسجيل الدخول</h2>
                <p>مرحبًا بك في بوابة المنتسب الرقمية</p>
            </div>

            @if ($errors->any())
                <div class="lg-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" id="loginForm">
                @csrf

                <div class="lg-field">
                    <label for="username">اسم المستخدم أو الرقم الوظيفي</label>
                    <div class="lg-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.4 1.7-2 3-2s2.4.6 3 2M15 10h3M15 13h3"/></svg>
                        <input id="username" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="مثال: 10245">
                    </div>
                </div>

                <div class="lg-field">
                    <label for="password">كلمة المرور</label>
                    <div class="lg-input">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="كلمة المرور">
                        <button type="button" class="lg-eye" id="togglePassword" aria-label="إظهار كلمة المرور" aria-pressed="false">إظهار</button>
                    </div>
                    <span class="lg-caps" id="capsWarning" hidden>زر الأحرف الكبيرة (Caps Lock) مفعّل</span>
                </div>

                <button type="submit" class="lg-submit" id="loginSubmit"><span>دخول</span></button>
            </form>

            <div class="lg-or" aria-hidden="true"><span>أو</span></div>
            <button type="button" class="lg-face" id="faceLogin" data-ready="{{ $faceReady ? '1' : '0' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2M9 9.5v1M15 9.5v1M12 9.5V13h-1M9 15.5c1.8 1.4 4.2 1.4 6 0"/></svg>
                <span>الدخول ببصمة الوجه</span>
            </button>
            <p class="lg-face-note" id="faceNote" role="status" hidden>لتفعيل بصمة الوجه على هذا الهاتف: ادخل بكلمة المرور مرة واحدة، ثم اضغط «بصمة الوجه» في الصفحة الرئيسية.</p>

            <p class="lg-hint">يمكنك الدخول بالرقم الوظيفي أو اسم المستخدم. إذا نسيت كلمة المرور، تواصل مع مسؤول النظام.</p>
            <a class="lg-back" href="{{ route('home') }}">العودة إلى بوابة البرامج</a>
        </div>
    </main>
</div>

@include('partials.face-scanner', ['faceAction' => route('login.face')])
<script nonce="{{ $cspNonce }}">
    (function () {
        document.querySelectorAll('img[data-hide-on-error]').forEach(function (img) {
            img.addEventListener('error', function () { img.hidden = true; });
        });

        var hour = new Date().getHours();
        var greet = document.getElementById('lgGreeting');
        if (greet) {
            greet.textContent = hour < 12 ? 'صباح الخير' : (hour < 17 ? 'نهارك سعيد' : 'مساء الخير');
        }

        function tick() {
            try {
                var now = new Date();
                document.getElementById('lgDate').textContent = new Intl.DateTimeFormat('ar-IQ', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'Asia/Baghdad' }).format(now);
                document.getElementById('lgClock').textContent = new Intl.DateTimeFormat('ar-IQ', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Baghdad' }).format(now);
            } catch (e) {}
        }
        tick();
        setInterval(tick, 20000);

        var input = document.getElementById('password');
        var toggle = document.getElementById('togglePassword');
        if (input && toggle) {
            toggle.addEventListener('click', function () {
                var visible = input.type === 'text';
                input.type = visible ? 'password' : 'text';
                toggle.textContent = visible ? 'إظهار' : 'إخفاء';
                toggle.setAttribute('aria-label', visible ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور');
                toggle.setAttribute('aria-pressed', visible ? 'false' : 'true');
                input.focus();
            });

            var caps = document.getElementById('capsWarning');
            var checkCaps = function (e) {
                if (caps && e.getModifierState) { caps.hidden = !e.getModifierState('CapsLock'); }
            };
            input.addEventListener('keyup', checkCaps);
            input.addEventListener('keydown', checkCaps);
        }

        var form = document.getElementById('loginForm');
        var submit = document.getElementById('loginSubmit');
        if (form && submit) {
            form.addEventListener('submit', function (e) {
                if (submit.disabled) { e.preventDefault(); return; }
                if (!form.checkValidity()) { return; }
                submit.disabled = true;
                submit.classList.add('busy');
                submit.querySelector('span').textContent = 'جاري الدخول...';
            });
            window.addEventListener('pageshow', function () {
                submit.disabled = false;
                submit.classList.remove('busy');
                submit.querySelector('span').textContent = 'دخول';
            });
        }

        var face = document.getElementById('faceLogin');
        if (face) {
            face.addEventListener('click', function () {
                if (face.dataset.ready === '1' && window.FaceScanner) {
                    window.FaceScanner.open();
                } else {
                    document.getElementById('faceNote').hidden = false;
                }
            });
        }

        var steps = Array.prototype.slice.call(document.querySelectorAll('#lgFlow li'));
        var desc = document.getElementById('lgFlowDesc');
        var current = 0;
        function show(i) {
            steps.forEach(function (s, n) { s.classList.toggle('on', n === i); });
            if (desc) { desc.textContent = steps[i].getAttribute('data-desc'); }
            current = i;
        }
        steps.forEach(function (s, i) {
            s.tabIndex = 0;
            s.addEventListener('click', function () { show(i); });
            s.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(i); } });
        });
        if (steps.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            setInterval(function () { show((current + 1) % steps.length); }, 3500);
        }
    })();
</script>
</body>
</html>
