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
