/* Arabic date controls: display DD/MM/YYYY, submit YYYY-MM-DD. */
((root) => {
    'use strict';

    function toIso(value) {
        if (typeof value !== 'string' || !value.trim()) return '';
        const text = value.trim().replace(/[٠-٩۰-۹]/g, digit => String('٠١٢٣٤٥٦٧٨٩'.includes(digit) ? '٠١٢٣٤٥٦٧٨٩'.indexOf(digit) : '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit)));
        const iso = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text);
        const display = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(text);
        if (!iso && !display) return '';
        const [year, month, day] = iso ? iso.slice(1).map(Number) : [Number(display[3]), Number(display[2]), Number(display[1])];
        const date = new Date(year, month - 1, day);
        if (year < 1000 || year > 9999 || date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return '';
        return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    function formatDisplay(value) {
        const iso = toIso(value);
        return iso ? iso.split('-').reverse().join('/') : value ?? '';
    }

    const locale = {
        firstDayOfWeek: 6,
        weekdays: {
            shorthand: ['أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'],
            longhand: ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
        },
        months: {
            shorthand: ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
            longhand: ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'],
        },
        rangeSeparator: ' إلى ',
        scrollTitle: 'مرّر للتغيير',
        toggleTitle: 'اضغط للتبديل',
        yearAriaLabel: 'السنة',
        monthAriaLabel: 'الشهر',
    };

    function setValue(input, value) {
        const iso = toIso(value);
        if (input._flatpickr) {
            input.dispatchEvent(new Event('app-date-reset'));
            input._flatpickr.setDate(iso, false, 'Y-m-d');
        } else {
            input.value = iso;
        }
    }

    function init(container = document) {
        if (typeof root.flatpickr !== 'function') return;
        const inputs = [];
        if (container.matches?.('input[type="date"]')) inputs.push(container);
        inputs.push(...container.querySelectorAll('input[type="date"]'));
        inputs.forEach(input => {
            if (input._flatpickr || input.readOnly) return;
            const labels = Array.from(input.labels || []);
            const defaultValue = input.defaultValue;
            let draft = '', invalid = false;
            const invalidMessage = 'أدخل تاريخًا صحيحًا بصيغة يوم/شهر/سنة ضمن الفترة المتاحة.';
            const restoreDraft = instance => {
                if (!invalid) return;
                instance.input.value = '';
                instance.altInput.value = draft;
                instance.altInput.setCustomValidity(invalidMessage);
            };
            const picker = root.flatpickr(input, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                altInputClass: 'app-date-display',
                allowInput: true,
                disableMobile: true,
                locale,
                ariaDateFormat: 'l، j F Y',
                minDate: input.min || undefined,
                maxDate: input.max || undefined,
                position: 'auto right',
                parseDate(value) {
                    const iso = toIso(value);
                    if (!iso) return undefined;
                    const [year, month, day] = iso.split('-').map(Number);
                    return new Date(year, month - 1, day);
                },
                onValueUpdate: (dates, _, instance) => { if (!dates.length) restoreDraft(instance); },
                onClose: (_, __, instance) => restoreDraft(instance),
                onChange(dates, _, instance) {
                    if (!dates.length && invalid) return restoreDraft(instance);
                    invalid = false;
                    const value = dates.length ? instance.formatDate(dates[0], 'Y-m-d') : '';
                    instance.input.value = value;
                    draft = instance.altInput.value = formatDisplay(value);
                    instance.altInput.setCustomValidity('');
                },
            });
            if (!picker.altInput) return;
            const visible = picker.altInput;
            visible.dir = 'ltr';
            visible.inputMode = 'text';
            visible.autocomplete = 'off';
            visible.placeholder = input.placeholder || 'يوم/شهر/سنة';
            ['aria-label', 'aria-labelledby', 'aria-describedby', 'aria-required', 'aria-invalid'].forEach(name => {
                if (input.hasAttribute(name)) visible.setAttribute(name, input.getAttribute(name));
            });
            if (input.id) {
                visible.id = `${input.id}-display`;
                labels.forEach(label => { label.htmlFor = visible.id; });
            }
            picker.calendarContainer.dir = 'rtl';
            visible.addEventListener('input', () => {
                draft = visible.value;
                const iso = toIso(draft);
                invalid = Boolean(draft.trim()) && (!iso || !picker.isEnabled(iso, true));
                visible.setCustomValidity(invalid ? invalidMessage : '');
                input.value = invalid ? '' : iso;
                input.dispatchEvent(new Event('input', {bubbles: true}));
            });
            visible.addEventListener('keydown', event => {
                if (event.key === 'Enter' && invalid) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    visible.reportValidity();
                }
            }, true);
            input.addEventListener('app-date-reset', () => {
                invalid = false;
                visible.setCustomValidity('');
            });
            input.form?.addEventListener('reset', event => {
                setTimeout(() => {
                    if (!event.defaultPrevented && input.isConnected) setValue(input, defaultValue);
                }, 0);
            });
        });
    }

    root.AppDates = {toIso, formatDisplay, setValue, init};
    if (typeof document === 'undefined') return;
    function start() {
        init();
        new MutationObserver(records => {
            records.forEach(record => record.addedNodes.forEach(node => {
                if (node.nodeType === 1) init(node);
            }));
        }).observe(document.body, {childList: true, subtree: true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once: true});
    else start();
})(typeof window === 'undefined' ? globalThis : window);
