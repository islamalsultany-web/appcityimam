import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {JSDOM} from 'jsdom';

const script = readFileSync(new URL('../public/js/portal-weather.js', import.meta.url), 'utf8');
const markup = `<section data-weather-url="/portal/weather"><span id="weatherCity"></span><strong id="tempNow">—°م</strong>
<span id="tempRange"></span><span id="weatherIcon"></span><span id="weatherCondition"></span>
<dl id="weatherFacts" hidden><dd id="weatherFeelsLike"></dd><dd id="weatherHumidity"></dd><dd id="weatherWind"></dd></dl>
<small id="weatherState"></small><details id="weatherForecastDetails" hidden><ol id="weatherForecast"></ol></details></section>`;
const snapshot = () => ({available: true, city: 'كربلاء', temperature: 12.5, minimum: 8, maximum: 17,
    feels_like: 9.8, humidity: 75, wind_kmh: 5.4, condition: {label: 'غائم', icon: '☁️'},
    updated_at: '2026-12-14T10:00:00+03:00', stale: false,
    forecast: [{date: '2026-12-14', minimum: 8, maximum: 17, condition: {label: 'غائم', icon: '☁️'}, rain_probability: 0}]});

async function page(t, responses) {
    const dom = new JSDOM(markup, {url: 'http://localhost', runScripts: 'outside-only'});
    t.after(() => dom.window.close());
    const calls = [];
    dom.window.fetch = async (...args) => {
        calls.push(args);
        const next = responses.shift();
        if (next instanceof Error) throw next;
        return {ok: next?.available === true, redirected: false, json: async () => next};
    };
    dom.window.eval(script);
    await dom.window.PortalWeather.refresh();
    return {window: dom.window, document: dom.window.document, calls};
}

test('weather card renders Arabic readings, fifteen-day area, and local date format using its own server', async t => {
    const {document, calls} = await page(t, [snapshot()]);
    assert.equal(calls.length, 1);
    assert.equal(calls[0][0], '/portal/weather');
    assert.equal(calls[0][1].credentials, 'same-origin');
    assert.equal(document.getElementById('tempNow').textContent, '13°م');
    assert.match(document.getElementById('tempRange').textContent, /17°م.*8°م/);
    assert.equal(document.getElementById('weatherHumidity').textContent, '75%');
    assert.equal(document.getElementById('weatherWind').textContent, '5.4 كم/س');
    assert.match(document.getElementById('weatherForecast').textContent, /14\/12\/2026/);
    assert.match(document.getElementById('weatherForecast').textContent, /احتمال المطر 0%/);
    assert.equal(document.getElementById('weatherForecastDetails').hidden, false);
    assert.equal(document.querySelector('[data-weather-url]').getAttribute('aria-busy'), 'false');
});

test('temporary errors retain the latest displayed data and forecasts', async t => {
    const {window, document} = await page(t, [snapshot(), new Error('offline')]);
    const previous = document.getElementById('weatherForecast').textContent;
    await window.PortalWeather.refresh();
    assert.equal(document.getElementById('tempNow').textContent, '13°م');
    assert.equal(document.getElementById('weatherForecast').textContent, previous);
    assert.match(document.getElementById('weatherState').textContent, /آخر بيانات/);
});

test('cold failures show a retry message and do not invent temperature readings', async t => {
    const {document} = await page(t, [{available: false}]);
    assert.equal(document.getElementById('tempNow').textContent, '—°م');
    assert.match(document.getElementById('weatherState').textContent, /المحاولة تلقائيًا/);
    assert.equal(document.getElementById('weatherFacts').hidden, true);
});

test('cached stale responses are clearly labeled, zero is valid, and missing values remain unknown', async t => {
    const data = snapshot();
    Object.assign(data, {stale: true, temperature: 0, humidity: 0, wind_kmh: 0, feels_like: null});
    const {document} = await page(t, [data]);
    assert.equal(document.getElementById('tempNow').textContent, '0°م');
    assert.equal(document.getElementById('weatherHumidity').textContent, '0%');
    assert.equal(document.getElementById('weatherWind').textContent, '0 كم/س');
    assert.equal(document.getElementById('weatherFeelsLike').textContent, '—');
    assert.match(document.getElementById('weatherState').textContent, /آخر بيانات محفوظة/);
});

test('provider text is rendered as text and cannot insert HTML', async t => {
    const data = snapshot();
    data.condition.label = '<img src=x onerror=alert(1)>';
    data.forecast[0].condition.label = '<script>bad()</script>';
    const {document} = await page(t, [data]);
    assert.equal(document.querySelector('img,script'), null);
    assert.match(document.getElementById('weatherCondition').textContent, /<img/);
});

test('corrupted city names cannot replace the readable label, including cached responses', async t => {
    const broken = snapshot(); broken.city = '??????';
    const custom = snapshot(); custom.city = 'النجف';
    const corrupted = snapshot(); corrupted.city = 'كرب�لاء';
    const {window, document} = await page(t, [broken, custom, corrupted]);
    assert.equal(document.getElementById('weatherCity').textContent, 'كربلاء');
    await window.PortalWeather.refresh();
    assert.equal(document.getElementById('weatherCity').textContent, 'النجف');
    await window.PortalWeather.refresh();
    assert.equal(document.getElementById('weatherCity').textContent, 'النجف');
});
