import test from 'node:test';
import assert from 'node:assert/strict';
import '../public/js/report-narrative.js';

const section = (title, body = '') => ({title, body, enabled: true, columns: [], rows: []});
const state = () => ({title: 'Report', division: 'D', unit: 'U', frequency: 'monthly', starts_on: '2026-11-01', ends_on: '2026-11-29', content: {sections: [section('الأعمال المنجزة', 'إصلاح جهازين')], metrics: [], charts: []}});

test('manual and Excel data form evidence while generated text does not trigger a generation loop', () => {
    const value = state(), generated = new Map();
    const before = ReportNarrative.evidence(value, generated);
    assert.equal(JSON.parse(before).sections[0].body, 'إصلاح جهازين');
    const narrative = {summary: 'ملخص', analysis: 'تحليل السجلات', challenges: 'تحديات', plan: 'خطة'};
    assert.equal(ReportNarrative.apply(value, narrative, generated, {}, {}, false), 4);
    assert.equal(ReportNarrative.evidence(value, generated), before);
    const target = value.content.sections.find(s => s.title === 'ملخص الأداء');
    target.body = 'تعديل يدوي';
    const targets = Object.fromEntries(Object.keys(narrative).map(key => [key, value.content.sections.find(s => ReportNarrative.kind(s.title) === key)]));
    const bodies = Object.fromEntries(Object.entries(targets).map(([key, item]) => [key, item.body]));
    ReportNarrative.apply(value, narrative, generated, targets, bodies);
    assert.equal(target.body, 'تعديل يدوي');
    ReportNarrative.apply(value, narrative, generated, targets, bodies, true);
    assert.equal(target.body, narrative.summary);
    assert.equal(value.content.sections.length, 5);
});

test('in-flight changes to a target are never overwritten even during explicit regeneration', () => {
    const value = state(), target = section('التحديات', 'قبل');
    value.content.sections.push(target);
    target.body = 'بعد';
    ReportNarrative.apply(value, {summary: 'S', analysis: 'A', challenges: 'C', plan: 'P'}, new Map(), {challenges: target}, {challenges: 'قبل'}, true);
    assert.equal(target.body, 'بعد');
});

test('large tables use bounded evidence with explicit sampling and retain original data', () => {
    const value = state();
    value.content.sections = Array.from({length: 80}, () => ({...section('جدول'), columns: Array(25).fill('عمود'), rows: Array.from({length: 100}, () => Array(25).fill('م'.repeat(500)))}));
    const evidence = ReportNarrative.evidence(value);
    assert.ok(evidence.length <= 58000);
    assert.equal(JSON.parse(evidence).sampled, true);
    assert.equal(value.content.sections[0].rows.length, 100);
    assert.equal(JSON.parse(evidence).sections[0].total_rows, 100);
});

test('no evidence generates no request and next-period headings cover all five report types', () => {
    const value = state(); value.content.sections = [section('فارغ')];
    assert.equal(ReportNarrative.evidence(value), null);
    for (const [frequency, phrase] of Object.entries({daily: 'اليوم', weekly: 'الأسبوع', monthly: 'الشهر', semiannual: 'النصف السنوي', annual: 'العام'})) {
        assert.match(ReportNarrative.titles(frequency).plan, new RegExp(phrase));
        assert.equal(ReportNarrative.kind(ReportNarrative.titles(frequency).plan), 'plan');
        assert.equal(ReportNarrative.kind(ReportNarrative.titles(frequency).analysis), 'analysis');
    }
});

test('all templates receive editable analysis, challenges, and a plan for their period without duplicates', () => {
    for (const frequency of Object.keys(ReportNarrative.next)) {
        const value = state(); value.frequency = frequency;
        value.content.sections.push(section('خطة الشهر المقبل', 'خطة مكتوبة يدويًا'));
        ReportNarrative.ensureSections(value);
        ReportNarrative.ensureSections(value);
        for (const key of ['summary', 'analysis', 'challenges', 'plan']) {
            assert.equal(value.content.sections.filter(s => ReportNarrative.kind(s.title) === key).length, 1);
        }
        const plan = value.content.sections.find(s => ReportNarrative.kind(s.title) === 'plan');
        assert.equal(plan.title, ReportNarrative.titles(frequency).plan);
        assert.equal(plan.body, 'خطة مكتوبة يدويًا');
    }
});
