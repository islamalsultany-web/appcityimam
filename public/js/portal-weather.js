/* Weather requests stay on the application's own origin; the token stays in Laravel. */
(() => {
    'use strict';
    const card = document.querySelector('[data-weather-url]');
    if (!card) return;
    const byId = id => document.getElementById(id);
    let inFlight = null, timer = null, hasWeather = false;
    const number = value => typeof value === 'number' && Number.isFinite(value) ? value : null;
    const temperature = value => number(value) === null ? '—' : `${Math.round(value)}°م`;

    function render(data) {
        if (data.available !== true || number(data.temperature) === null) throw new Error('Invalid weather response.');
        byId('weatherCity').textContent = data.city;
        byId('tempNow').textContent = temperature(data.temperature);
        byId('tempRange').textContent = `العظمى ${temperature(data.maximum)} · الصغرى ${temperature(data.minimum)}`;
        byId('weatherIcon').textContent = data.condition?.icon || '🌡️';
        byId('weatherCondition').textContent = data.condition?.label || 'حالة الطقس';
        byId('weatherFeelsLike').textContent = temperature(data.feels_like);
        byId('weatherHumidity').textContent = number(data.humidity) === null ? '—' : `${data.humidity}%`;
        byId('weatherWind').textContent = number(data.wind_kmh) === null ? '—' : `${data.wind_kmh} كم/س`;
        byId('weatherFacts').hidden = false;
        const updated = new Date(data.updated_at);
        const time = Number.isNaN(updated.getTime()) ? '' : new Intl.DateTimeFormat('ar-IQ', {timeZone: 'Asia/Baghdad', hour: '2-digit', minute: '2-digit'}).format(updated);
        byId('weatherState').textContent = `${data.stale ? 'تعذر التحديث؛ آخر بيانات محفوظة' : 'آخر تحديث'}${time ? ` ${time}` : ''}`;
        const list = byId('weatherForecast');
        list.replaceChildren();
        (Array.isArray(data.forecast) ? data.forecast : []).forEach(day => {
            const row = document.createElement('li'); row.className = 'weather-day';
            const date = document.createElement('span');
            const localDate = new Date(`${day.date}T12:00:00+03:00`);
            if (Number.isNaN(localDate.getTime())) return;
            const weekday = new Intl.DateTimeFormat('ar-IQ', {timeZone: 'Asia/Baghdad', weekday: 'short'}).format(localDate);
            date.textContent = `${weekday} ${day.date.split('-').reverse().join('/')}`;
            const range = document.createElement('span'); range.className = 'weather-day-range';
            range.textContent = `${temperature(day.maximum)} / ${temperature(day.minimum)}`;
            const description = document.createElement('small');
            description.textContent = `${day.condition?.icon || ''} ${day.condition?.label || ''}${number(day.rain_probability) === null ? '' : ` · احتمال المطر ${day.rain_probability}%`}`;
            row.append(date, range, description); list.append(row);
        });
        byId('weatherForecastDetails').hidden = !list.children.length;
        hasWeather = true;
    }

    function refresh() {
        if (inFlight) return inFlight;
        clearTimeout(timer);
        inFlight = (async () => {
            let delay = 300000;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 12000);
            card.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(card.dataset.weatherUrl, {headers: {Accept: 'application/json'}, credentials: 'same-origin', signal: controller.signal});
                if (!response.ok || response.redirected) throw new Error('Weather unavailable.');
                const data = await response.json();
                render(data);
                if (data.stale) delay = 60000;
            } catch (_) {
                delay = 60000;
                byId('weatherState').textContent = hasWeather ? 'تعذر التحديث؛ تظهر آخر بيانات تم جلبها.' : 'تعذر تحديث الطقس مؤقتًا. ستتم المحاولة تلقائيًا.';
            } finally {
                clearTimeout(timeout);
                card.setAttribute('aria-busy', 'false');
                inFlight = null;
                timer = setTimeout(refresh, delay);
            }
        })();
        return inFlight;
    }

    window.PortalWeather = {refresh};
    refresh();
})();
