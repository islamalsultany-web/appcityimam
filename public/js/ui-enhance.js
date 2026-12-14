/* تحسينات الواجهة لبوابة المنتسب (هوية طيني وبترولي).
   كلها إضافات فقط: إذا تعطل هذا الملف تبقى الصفحات تعمل كما كانت. */
(function () {
    'use strict';

    var body = document.body;
    if (!body || !body.classList.contains('app-ui')) {
        return;
    }
    body.classList.add('ui-js');

    function el(tag, attrs, text) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) { node.setAttribute(key, attrs[key]); });
        if (text) { node.textContent = text; }
        return node;
    }

    var isMac = /Mac|iPhone|iPad/.test(navigator.platform || '');

    /* ---------- شريط التقدم عند التنقل ---------- */
    var progress = el('div', { 'class': 'ui-progress', 'aria-hidden': 'true' });
    body.appendChild(progress);
    function startProgress() {
        progress.classList.remove('done');
        void progress.offsetWidth;
        progress.classList.add('run');
    }
    function endProgress() {
        progress.classList.add('done');
        progress.classList.remove('run');
    }
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey) { return; }
        if (link.target === '_blank' || link.hasAttribute('download')) { return; }
        var href = link.getAttribute('href') || '';
        if (href.charAt(0) === '#' || href.indexOf('javascript:') === 0) { return; }
        if (link.origin && link.origin !== location.origin) { return; }
        startProgress();
    });
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.target === '_blank') { return; }
        setTimeout(function () { if (!event.defaultPrevented) { startProgress(); } }, 0);
    });
    window.addEventListener('pageshow', endProgress);

    /* ---------- زر العودة للأعلى ---------- */
    var topBtn = el('button', { 'type': 'button', 'class': 'ui-top', 'aria-label': 'العودة إلى أعلى الصفحة', 'title': 'إلى الأعلى' }, '↑');
    body.appendChild(topBtn);
    topBtn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
    var ticking = false;
    window.addEventListener('scroll', function () {
        if (ticking) { return; }
        ticking = true;
        requestAnimationFrame(function () {
            topBtn.classList.toggle('show', window.scrollY > 480);
            ticking = false;
        });
    }, { passive: true });

    /* ---------- القائمة الجانبية: درج الهاتف + البحث ---------- */
    var sidebar = document.querySelector('.management-page .sidebar');
    var searchInput = null;

    if (sidebar) {
        if (!sidebar.id) { sidebar.id = 'appSidebar'; }
        var topbar = document.querySelector('.topbar');
        var toggle = el('button', {
            'type': 'button', 'class': 'ui-nav-toggle', 'aria-controls': sidebar.id,
            'aria-expanded': 'false', 'aria-label': 'فتح القائمة'
        });
        toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span>القائمة</span>';
        if (topbar) { topbar.insertBefore(toggle, topbar.firstChild); }
        var scrim = el('div', { 'class': 'ui-scrim', 'aria-hidden': 'true' });
        body.appendChild(scrim);

        var setOpen = function (open) {
            body.classList.toggle('ui-nav-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'إغلاق القائمة' : 'فتح القائمة');
        };
        var isDrawer = function () { return window.matchMedia('(max-width: 900px)').matches; };
        toggle.addEventListener('click', function () {
            var open = !body.classList.contains('ui-nav-open');
            setOpen(open);
            if (open && searchInput) { setTimeout(function () { searchInput.focus(); }, 60); }
        });
        scrim.addEventListener('click', function () { setOpen(false); toggle.focus(); });
        sidebar.addEventListener('click', function (event) {
            if (isDrawer() && event.target.closest('a.sidebar-link')) { setOpen(false); }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && body.classList.contains('ui-nav-open')) { setOpen(false); toggle.focus(); }
        });
        window.addEventListener('resize', function () { if (!isDrawer()) { setOpen(false); } });

        /* بحث داخل القائمة */
        var menu = sidebar.querySelector('.sidebar-menu');
        var links = Array.prototype.slice.call(sidebar.querySelectorAll('a.sidebar-link'));
        if (menu && links.length > 4) {
            var wrap = el('div', { 'class': 'ui-side-search', 'role': 'search' });
            searchInput = el('input', { 'type': 'search', 'placeholder': 'ابحث في القائمة', 'aria-label': 'ابحث في القائمة', 'autocomplete': 'off' });
            wrap.appendChild(searchInput);
            wrap.appendChild(el('kbd', { 'aria-hidden': 'true' }, isMac ? '⌘K' : 'Ctrl K'));
            menu.parentNode.insertBefore(wrap, menu);
            var empty = el('p', { 'class': 'ui-side-empty', 'hidden': '' }, 'لا توجد نتائج');
            menu.parentNode.insertBefore(empty, menu.nextSibling);

            var normalize = function (text) {
                return String(text || '').toLowerCase()
                    .replace(/[ً-ْـ]/g, '')
                    .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
            };
            var sections = Array.prototype.slice.call(menu.querySelectorAll('.sidebar-section-title'));
            var filter = function () {
                var q = normalize(searchInput.value);
                var shown = 0;
                links.forEach(function (link) {
                    var hit = !q || normalize(link.textContent).indexOf(q) !== -1;
                    link.classList.toggle('ui-hidden', !hit);
                    if (hit) { shown++; }
                });
                sections.forEach(function (title) {
                    var next = title.nextElementSibling, visible = false;
                    while (next && !next.classList.contains('sidebar-section-title')) {
                        if (next.matches('a.sidebar-link') && !next.classList.contains('ui-hidden')) { visible = true; }
                        if (next.matches('form')) { visible = visible || !q; }
                        next = next.nextElementSibling;
                    }
                    title.hidden = !!q && !visible;
                });
                Array.prototype.forEach.call(menu.querySelectorAll('form'), function (form) { form.hidden = !!q; });
                empty.hidden = shown > 0;
            };
            searchInput.addEventListener('input', filter);
            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    var first = links.filter(function (l) { return !l.classList.contains('ui-hidden'); })[0];
                    if (first) { event.preventDefault(); first.click(); }
                } else if (event.key === 'Escape') {
                    searchInput.value = '';
                    filter();
                }
            });
            document.addEventListener('keydown', function (event) {
                var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement && document.activeElement.tagName) || (document.activeElement && document.activeElement.isContentEditable);
                if (((event.ctrlKey || event.metaKey) && (event.key === 'k' || event.key === 'K')) || (event.key === '/' && !typing)) {
                    event.preventDefault();
                    if (isDrawer()) { setOpen(true); }
                    searchInput.focus();
                    searchInput.select();
                }
            });
        }
    }

    /* ---------- شريط السياق (مسار التنقل) ---------- */
    var cardBody = document.querySelector('.management-page main.card > .card-body');
    if (cardBody && !body.hasAttribute('data-no-context')) {
        var heading = document.querySelector('.management-page .card-head h1');
        var active = sidebar ? sidebar.querySelector('a.sidebar-link.active') : null;
        var section = null;
        if (active) {
            var prev = active.previousElementSibling;
            while (prev) {
                if (prev.classList.contains('sidebar-section-title')) { section = prev.textContent.trim(); break; }
                prev = prev.previousElementSibling;
            }
        }
        var bar = el('nav', { 'class': 'ui-context', 'aria-label': 'مسار التنقل' });
        var list = el('ol', { 'class': 'ui-crumbs' });
        var home = el('li');
        home.appendChild(el('a', { 'href': '/' }, 'الرئيسية'));
        list.appendChild(home);
        if (section) { list.appendChild(el('li', {}, section)); }
        if (active && heading && active.textContent.trim() !== heading.textContent.trim()) {
            var mid = el('li');
            mid.appendChild(el('a', { 'href': active.getAttribute('href') }, active.textContent.trim()));
            list.appendChild(mid);
        }
        list.appendChild(el('li', { 'aria-current': 'page' }, heading ? heading.textContent.trim() : document.title));
        bar.appendChild(list);

        var tools = el('div', { 'class': 'ui-context-tools' });
        var dateText = '';
        try {
            dateText = new Intl.DateTimeFormat('ar-IQ', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Baghdad' }).format(new Date());
        } catch (e) { dateText = ''; }
        if (dateText) { tools.appendChild(el('span', { 'class': 'ui-date' }, dateText)); }
        if (history.length > 1) {
            var back = el('button', { 'type': 'button' }, 'رجوع');
            back.addEventListener('click', function () { history.back(); });
            tools.appendChild(back);
        }
        bar.appendChild(tools);
        cardBody.insertBefore(bar, cardBody.firstChild);
    }


    /* ---------- أيقونات الأزرار حسب نصها (الإصدار الثاني) ---------- */
    var ICONS = {"search": "<circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"M20 20l-4-4\"/>", "plus": "<path d=\"M12 5v14M5 12h14\"/>", "edit": "<path d=\"M4 20h4L19 9l-4-4L4 16z\"/><path d=\"M13.5 6.5l4 4\"/>", "trash": "<path d=\"M4 7h16\"/><path d=\"M9 7V4h6v3\"/><path d=\"M6 7l1 13h10l1-13\"/><path d=\"M10 11v6M14 11v6\"/>", "eye": "<path d=\"M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/>", "print": "<path d=\"M7 8V3h10v5\"/><rect x=\"3\" y=\"8\" width=\"18\" height=\"9\" rx=\"2\"/><path d=\"M7 14h10v7H7z\"/>", "sheet": "<rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"2\"/><path d=\"M4 9h16M4 15h16M10 3v18\"/>", "back": "<path d=\"M9 6l6 6-6 6\"/>", "next": "<path d=\"M15 6l-6 6 6 6\"/>", "reset": "<path d=\"M4 12a8 8 0 1 0 2.5-5.8\"/><path d=\"M4 4v4h4\"/>", "reply": "<path d=\"M14 8H6l4-4M6 8l4 4\"/><path d=\"M6 8h9a5 5 0 0 1 5 5v6\"/>", "save": "<path d=\"M5 3h11l3 3v15H5z\"/><path d=\"M8 3v5h7V3\"/><rect x=\"8\" y=\"13\" width=\"8\" height=\"6\"/>", "restore": "<path d=\"M3 12a9 9 0 1 0 3-6.7\"/><path d=\"M3 3v5h5\"/><path d=\"M12 8v4l3 2\"/>", "columns": "<rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M9 4v16M15 4v16\"/>", "logout": "<path d=\"M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4\"/><path d=\"M16 17l5-5-5-5\"/><path d=\"M21 12H9\"/>", "home": "<path d=\"M3 11l9-7 9 7\"/><path d=\"M5 10v10h14V10\"/><path d=\"M10 20v-6h4v6\"/>", "user": "<circle cx=\"12\" cy=\"8\" r=\"4\"/><path d=\"M4 21c1-4 4.2-6 8-6s7 2 8 6\"/>", "key": "<circle cx=\"8\" cy=\"15\" r=\"4\"/><path d=\"M11 12l9-9M17 6l3 3\"/>", "check": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M8 12.5l2.5 2.5L16 9.5\"/>", "send": "<path d=\"M21 3L10 14\"/><path d=\"M21 3l-7 18-4-7-7-4z\"/>", "shield": "<path d=\"M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z\"/><path d=\"M9 12l2 2 4-4\"/>", "chart": "<path d=\"M4 20V10M10 20V4M16 20v-7M22 20H2\"/>", "file": "<path d=\"M6 3h8l5 5v13H6z\"/><path d=\"M14 3v5h5\"/><path d=\"M9 13h6M9 17h6\"/>", "login": "<path d=\"M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4\"/><path d=\"M10 17l5-5-5-5\"/><path d=\"M15 12H3\"/>"};
    var RULES = [
        [/تسجيل (ال)?خروج/, 'logout'], [/تسجيل (ال)?دخول/, 'login'], [/^بحث|^ابحث/, 'search'],
        [/استرجاع|استعادة/, 'restore'], [/حذف|محذوف/, 'trash'], [/تعديل|تحرير/, 'edit'],
        [/طباعة/, 'print'], [/اكسل|إكسل|excel|تصدير|استيراد|قالب/i, 'sheet'],
        [/إنشاء|اضافة|إضافة|جديد|^\+/, 'plus'], [/إجابة|رد/, 'reply'], [/حفظ/, 'save'],
        [/اعتماد|تدقيق|تأكيد|تحقق/, 'check'], [/إرسال|ارسال/, 'send'],
        [/عرض|تفاصيل/, 'eye'], [/إعادة ضبط|مسح/, 'reset'], [/أعمدة/, 'columns'],
        [/كلمة المرور|بيانات الدخول|المصادقة/, 'key'], [/صلاحيات/, 'shield'],
        [/معلومات المستخدم|حسابي/, 'user'], [/الرئيسية|البوابة|بوابة البرامج/, 'home'],
        [/التالي/, 'next'], [/السابق|رجوع|العودة/, 'back'], [/تقرير/, 'file']
    ];
    function svgIcon(name) {
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('class', 'ui-ico');
        svg.setAttribute('aria-hidden', 'true');
        svg.innerHTML = ICONS[name];
        return svg;
    }
    Array.prototype.forEach.call(document.querySelectorAll('.app-ui :is(.btn, .topbar-nav a, .top-actions button, .top-actions .portal-action-btn, .back, .card-head .actions button)'), function (node) {
        if (node.querySelector('svg') || node.hasAttribute('data-theme-toggle') || node.classList.contains('user-chip') || node.closest('.sidebar')) { return; }
        var text = (node.textContent || '').trim();
        if (!text || text.length > 40 || /^صفحة /.test(text)) { return; }
        for (var i = 0; i < RULES.length; i++) {
            if (RULES[i][0].test(text)) {
                if (/^\+\s*/.test(text) && node.childNodes.length === 1) { node.textContent = text.replace(/^\+\s*/, ''); }
                node.insertBefore(svgIcon(RULES[i][1]), node.firstChild);
                break;
            }
        }
    });

    /* ---------- صف الجدول الفارغ ---------- */
    Array.prototype.forEach.call(document.querySelectorAll('.table-wrap tbody tr'), function (row) {
        if (row.cells.length === 1 && row.cells[0].colSpan > 1) { row.classList.add('ui-empty-row'); }
    });

    /* ---------- أيقونة عنوان الصفحة من القائمة ---------- */
    var titleIcon = document.querySelector('.card-title-icon');
    if (titleIcon) {
        var activeLink = document.querySelector('.sidebar a.sidebar-link.active[data-icon]');
        var path = location.pathname;
        var guess = activeLink ? activeLink.getAttribute('data-icon')
            : (/users/.test(path) ? 'users' : /permissions/.test(path) ? 'shield' : /audit/.test(path) ? 'audit'
            : /two-factor|credentials|user\/info/.test(path) ? 'key' : /create/.test(path) ? 'send' : /responder/.test(path) ? 'inbox'
            : /reviewer/.test(path) ? 'check' : /asker/.test(path) ? 'dashboard' : '');
        if (guess) { titleIcon.setAttribute('data-icon', guess); }
    }

    /* ---------- الترحيب والساعة ---------- */
    var greet = document.querySelector('[data-ui-greet]');
    if (greet) {
        var h = new Date().getHours();
        greet.textContent = (h < 12 ? 'صباح الخير' : (h < 17 ? 'نهارك سعيد' : 'مساء الخير')) + (greet.getAttribute('data-ui-greet') ? '، ' + greet.getAttribute('data-ui-greet') : '');
    }
    var clock = document.querySelector('[data-ui-clock]');
    var today = document.querySelector('[data-ui-today]');
    function tick() {
        try {
            var now = new Date();
            if (clock) { clock.textContent = new Intl.DateTimeFormat('ar-IQ', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Baghdad' }).format(now); }
            if (today) { today.textContent = new Intl.DateTimeFormat('ar-IQ', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'Asia/Baghdad' }).format(now); }
        } catch (e) { /* يبقى النص الذي كتبه الخادم */ }
    }
    if (clock || today) { tick(); setInterval(tick, 20000); }

    /* ---------- المخططات ---------- */
    Array.prototype.forEach.call(document.querySelectorAll('.ui-hbars .fill[data-value]'), function (fill) {
        var value = Math.max(0, Math.min(100, parseFloat(fill.getAttribute('data-value')) || 0));
        requestAnimationFrame(function () { fill.style.width = value + '%'; });
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-chart-toggle]'), function (button) {
        button.addEventListener('click', function () {
            var chart = button.closest('.ui-chart');
            if (!chart) { return; }
            var table = chart.classList.toggle('as-table');
            button.setAttribute('aria-pressed', String(table));
            button.textContent = table ? 'مخطط' : 'جدول';
        });
    });
})();
