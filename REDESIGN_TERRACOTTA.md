# هوية «طيني وبترولي» لبوابة المنتسب — ملخص التغييرات (2026-12-14)

## الفكرة
- لون أساسي طيني `#B4532A` مع بترولي `#2F7D8C` للتمييز، وأرضية دافئة `#F6F2EF`.
- قائمة جانبية فحمية داكنة `#262220` والرابط النشط طيني مع خط بترولي.
- حاويات بيضاء، وخط Cairo المحلي كما هو (سياسة الأمان CSP تسمح بالخطوط المحلية فقط).
- الوضع الداكن يعمل بنفس الزر الحالي.

## ملفات جديدة
- `public/css/theme/terracotta-theme.css`: طبقة الهوية، تُحمّل بعد `app-theme.css`. كل الشكل داخل `@media screen` فلا تتأثر الطباعة.
- `public/css/theme/login.css`: صفحة الدخول المقسومة.
- `public/js/ui-enhance.js`: إضافات فقط:
  - بحث داخل القائمة الجانبية (Ctrl+K أو `/`، وEnter يفتح أول نتيجة، وEsc يمسح)
  - قائمة منزلقة للهاتف مع زر «القائمة» (تُغلق بـ Esc أو بالضغط خارجها)
  - شريط مسار التنقل أعلى كل صفحة إدارة، مع التاريخ وزر رجوع (لإخفائه أضف `data-no-context` على `<body>`)
  - شريط تقدم عند التنقل وزر العودة للأعلى
  - تبديل المخططات إلى جدول
- `resources/views/dashboards/partials/insights.blade.php`: ترحيب حسب الوقت مع ساعة، ومخطط أعمدة لآخر 6 أشهر، وحلقة توزيع الحالات، وأشرطة حسب نوع الاستفسار. المخططات بـ CSS وSVG فقط بدون مكتبات وبدون `style` داخل الوسوم (متوافقة مع CSP).

## ملفات معدّلة
- `resources/views/partials/theme-head.blade.php`: ربط ملف الهوية و`ui-enhance.js` مع `?v=terracotta-20261214` لكسر الكاش على Hostinger.
- `resources/views/auth/login.blade.php`: صفحة دخول مقسومة: لوحة هوية فيها مسار الاستفسار (إرسال، معالجة، تدقيق، اعتماد) ومخطط توضيحي متحرك، ونموذج دخول فيه تحية حسب الوقت وتنبيه Caps Lock ومنع الإرسال المكرر. أسماء الحقول (`username` و`password`) والمسار `login.submit` كما هي.
- `resources/views/dashboards/asker.blade.php` و`responder.blade.php` و`reviewer.blade.php`: سطر واحد يضيف لوحة الترحيب والمخططات في أعلى الصفحة.
- `app/Http/Controllers/InquiryController.php`: دالة جديدة `buildInsights()` تحسب عدد الاستفسارات شهرياً وحسب النوع، ضمن نفس صلاحيات كل لوحة. كل جزء محمي بـ try/catch حتى لا تتعطل الصفحة.
- `.gitignore`: تجاهل مجلد `redesign-backup/`.

## النسخة الاحتياطية والرجوع
- نسخة من كل ملف قبل تعديله في `redesign-backup/` بنفس المسارات.
- لإلغاء الهوية فقط: احذف سطري `terracotta-theme.css` و`ui-enhance.js` من `theme-head.blade.php`.

## النشر على Hostinger
لا يحتاج `npm run build`. ارفع الملفات أعلاه ثم نفّذ `php artisan view:clear`.
