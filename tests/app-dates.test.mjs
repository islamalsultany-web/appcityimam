import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {JSDOM, VirtualConsole} from 'jsdom';

const library = readFileSync(new URL('../public/vendor/flatpickr/flatpickr.min.js', import.meta.url), 'utf8');
const adapter = readFileSync(new URL('../public/js/app-dates.js', import.meta.url), 'utf8');

async function page(t, markup = '<form><label for="date">التاريخ</label><input id="date" name="date" type="date" value="2026-12-14" required><button>حفظ</button></form>', loadLibrary = true) {
    const dom = new JSDOM(`<html lang="ar" dir="rtl"><body class="app-ui">${markup}</body></html>`, {
        url: 'http://localhost', runScripts: 'outside-only', pretendToBeVisual: true, virtualConsole: new VirtualConsole(),
    });
    t.after(() => dom.window.close());
    if (dom.window.document.readyState === 'loading') await new Promise(resolve => dom.window.document.addEventListener('DOMContentLoaded', resolve, {once: true}));
    if (loadLibrary) dom.window.eval(library);
    dom.window.eval(adapter);
    const input = dom.window.document.getElementById('date');
    return {window: dom.window, document: dom.window.document, input, picker: input?._flatpickr};
}

test('Arabic calendar shows DD/MM/YYYY while FormData submits ISO, with accessible labels', async t => {
    const {window, document, input, picker} = await page(t);
    assert.ok(picker);
    assert.equal(picker.altInput.value, '14/12/2026');
    assert.equal(new window.FormData(input.form).get('date'), '2026-12-14');
    assert.equal(document.querySelector('label').control, picker.altInput);
    assert.equal(picker.altInput.required, true);
    assert.equal(picker.altInput.dir, 'ltr');
    assert.equal(picker.calendarContainer.dir, 'rtl');
    assert.equal(picker.l10n.firstDayOfWeek, 6);
    assert.equal(picker.l10n.months.longhand[0], 'كانون الثاني');
    assert.equal(picker.l10n.weekdays.longhand[6], 'السبت');
});

test('manual dates, including Arabic digits, update ISO before submission and notify report listeners', async t => {
    const {window, input, picker} = await page(t);
    const values = [];
    input.addEventListener('input', () => values.push(input.value));
    picker.altInput.value = '٢١/١٢/٢٠٢٦';
    picker.altInput.dispatchEvent(new window.Event('input', {bubbles: true}));
    assert.equal(input.value, '2026-12-21');
    assert.equal(new window.FormData(input.form).get('date'), '2026-12-21');
    picker.altInput.dispatchEvent(new window.FocusEvent('blur'));
    assert.equal(picker.altInput.value, '21/12/2026');
    assert.ok(values.includes('2026-12-21'));
    assert.equal(picker.altInput.checkValidity(), true);
});

test('invalid dates cannot silently roll into another month or submit the previous date', async t => {
    const {window, input, picker} = await page(t);
    picker.altInput.value = '31/02/2026';
    picker.altInput.dispatchEvent(new window.Event('input', {bubbles: true}));
    picker.altInput.dispatchEvent(new window.FocusEvent('blur'));
    picker.close();
    assert.equal(input.value, '');
    assert.equal(picker.altInput.value, '31/02/2026');
    assert.equal(input.form.checkValidity(), false);
    picker.setDate('2026-12-20', true);
    assert.equal(input.value, '2026-12-20');
    assert.equal(picker.altInput.value, '20/12/2026');
    assert.equal(input.form.checkValidity(), true);
});

test('min/max bounds are respected for manual entry and a blank optional date clears the stored value', async t => {
    const {window, input, picker} = await page(t, '<form><input id="date" name="date" type="date" min="2026-12-01" max="2026-12-31" value="2026-12-14"></form>');
    picker.altInput.value = '01/01/2027';
    picker.altInput.dispatchEvent(new window.Event('input', {bubbles: true}));
    assert.equal(input.value, '');
    assert.equal(picker.altInput.checkValidity(), false);
    picker.altInput.value = '';
    picker.altInput.dispatchEvent(new window.Event('input', {bubbles: true}));
    picker.altInput.dispatchEvent(new window.FocusEvent('blur'));
    assert.equal(input.value, '');
    assert.equal(input.form.checkValidity(), true);
});

test('report date changes update both controls without firing user edits, and form reset restores defaults', async t => {
    const {window, input, picker} = await page(t);
    let edits = 0;
    input.addEventListener('input', () => edits++);
    window.AppDates.setValue(input, '2027-01-05');
    assert.equal(input.value, '2027-01-05');
    assert.equal(picker.altInput.value, '05/01/2027');
    assert.equal(edits, 0);
    input.form.reset();
    await new Promise(resolve => window.setTimeout(resolve, 5));
    assert.equal(input.value, '2026-12-14');
    assert.equal(picker.altInput.value, '14/12/2026');
});

test('new date fields are initialized once and disabled fields stay disabled', async t => {
    const {window, document} = await page(t, '');
    const input = document.createElement('input');
    input.type = 'date'; input.value = '2026-12-14'; input.disabled = true;
    document.body.append(input);
    await new Promise(resolve => window.setTimeout(resolve, 5));
    assert.ok(input._flatpickr);
    assert.equal(input._flatpickr.altInput.disabled, true);
    const picker = input._flatpickr;
    window.AppDates.init();
    assert.equal(input._flatpickr, picker);
    assert.equal(document.querySelectorAll('.app-date-display').length, 1);
});

test('missing library keeps native inputs usable, and strict conversion handles leap years and preserves other data', async t => {
    const {window, input} = await page(t, undefined, false);
    assert.equal(input.type, 'date');
    assert.equal(input.value, '2026-12-14');
    const {toIso, formatDisplay} = window.AppDates;
    assert.equal(toIso('29/02/2024'), '2024-02-29');
    assert.equal(toIso('29/02/2025'), '');
    assert.equal(toIso('31/04/2026'), '');
    assert.equal(toIso('١٤/١٢/٢٠٢٦'), '2026-12-14');
    assert.equal(toIso('۱۴/۱۲/۲۰۲۶'), '2026-12-14');
    assert.equal(formatDisplay('2026-12-14'), '14/12/2026');
    assert.equal(formatDisplay('ملاحظات'), 'ملاحظات');
    assert.equal(formatDisplay(0), 0);
});
