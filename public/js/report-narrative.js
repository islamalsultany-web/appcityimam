(() => {
    'use strict';
    const next = {daily: 'اليوم المقبل', weekly: 'الأسبوع المقبل', monthly: 'الشهر المقبل', semiannual: 'النصف السنوي المقبل', annual: 'العام المقبل'};
    const titles = frequency => ({summary: 'ملخص الأداء', analysis: 'قراءة تحليلية مقترحة بالذكاء الاصطناعي — للمراجعة', challenges: 'التحديات', plan: 'خطة ' + next[frequency]});
    function kind(title) {
        if (/قراءة تحليلية|القراءة التحليلية|تحليل الأداء|التحليل الإداري/.test(title)) return 'analysis';
        if (/ملخص الملفات وملاحظات القراءة|ملخص الأداء|ملخص تنفيذي|الملخص التنفيذي|موجز (اليوم|الأسبوع|الشهر|التقرير|عام)/.test(title)) return 'summary';
        if (/التحديات|المعوقات/.test(title)) return 'challenges';
        if (/خطة (اليوم|الأسبوع|الشهر|النصف|العام|الفترة)/.test(title)) return 'plan';
        return null;
    }
    function evidence(state, generated = new Map()) {
        let sampled = false, budget = 42000, hasData = false;
        const take = (value, limit) => {
            const text = String(value ?? '');
            const clipped = text.slice(0, Math.max(0, Math.min(limit, budget)));
            budget -= clipped.length;
            if (clipped.length < text.length) sampled = true;
            return clipped;
        };
        const sections = [];
        for (const item of state.content.sections.filter(s => s.enabled)) {
            const body = generated.get(item) === item.body ? '' : item.body || '';
            if (!body.trim() && !item.rows.length) continue;
            hasData = true;
            if (budget <= 0 || sections.length >= 60) { sampled = true; continue; }
            const rows = item.rows.slice(0, 12).map(row => row.slice(0, 20).map(cell => take(cell, 200)));
            if (rows.length < item.rows.length || item.columns.length > 20) sampled = true;
            sections.push({title: take(item.title, 255), source_kind: kind(item.title) ? 'existing_draft' : 'record_data', body: take(body, 3000), columns: item.columns.slice(0, 20).map(c => take(c, 100)), rows, total_rows: item.rows.length});
        }
        const metrics = state.content.metrics.slice(0, 60);
        const charts = (state.content.charts || []).slice(0, 20).map(chart => ({title: take(chart.title, 255), labels: chart.labels.slice(0, 30).map(label => take(label, 100)), values: chart.values.slice(0, 30), unit: chart.unit}));
        if (metrics.length < state.content.metrics.length || charts.length < (state.content.charts || []).length || (state.content.charts || []).some(chart => chart.labels.length > 30)) sampled = true;
        if (!hasData && !metrics.length && !charts.length) return null;
        const result = {title: state.title, division: state.division, unit: state.unit, period: [state.starts_on, state.ends_on], frequency: state.frequency, sampled, sections, metrics, charts};
        while (JSON.stringify(result).length > 58000) {
            result.sampled = true;
            const withRows = sections.find(s => s.rows.length);
            if (withRows) withRows.rows.pop();
            else if (sections.length) sections.pop();
            else if (charts.length) charts.pop();
            else if (metrics.length) metrics.pop();
            else return null;
        }
        return JSON.stringify(result);
    }
    function apply(state, narrative, generated, targets, before, force = false) {
        let applied = 0;
        Object.entries(titles(state.frequency)).forEach(([key, title]) => {
            let target = targets[key];
            const writable = !target || !(target.body || '').trim() || generated.get(target) === target.body;
            if (target && (!state.content.sections.includes(target) || (target.body || '') !== before[key] || (!force && !writable))) return;
            if (!target) { target = {title, body: '', enabled: true, columns: [], rows: []}; state.content.sections.push(target); }
            target.body = narrative[key]; target.enabled = true;
            generated.set(target, target.body); applied++;
        });
        return applied;
    }
    function ensureSections(state) {
        for (const [key, title] of Object.entries(titles(state.frequency))) {
            const existing = state.content.sections.find(s => kind(s.title) === key);
            if (!existing) state.content.sections.push({title, body: '', enabled: true, columns: [], rows: []});
            else if (key === 'plan') existing.title = title;
        }
    }
    globalThis.ReportNarrative = {next, titles, kind, evidence, apply, ensureSections};
})();
