<?php

namespace App\Support;

class ReportNarrativeResponse
{
    public static function parse(mixed $content): ?array
    {
        if (is_array($content)) {
            // Some compatible providers return content as text blocks.
            $content = implode("\n", array_map(fn ($block) => is_array($block) && is_string($block['text'] ?? null) ? $block['text'] : '', $content));
        }
        if (! is_string($content) || strlen($content) > 300000) return null;
        $text = trim(preg_replace('/^\xEF\xBB\xBF/', '', $content));
        $candidates = [$text];
        if (preg_match('/```(?:json)?\s*(.*?)```/su', $text, $match)) $candidates[] = trim($match[1]);
        $start = strpos($text, '{'); $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) $candidates[] = substr($text, $start, $end - $start + 1);
        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (! is_array($decoded)) continue;
            foreach (['narrative', 'data', 'result'] as $wrapper) {
                if (is_array($decoded[$wrapper] ?? null)) { $decoded = $decoded[$wrapper]; break; }
            }
            $result = [];
            foreach ([
                'summary' => ['summary', 'performance_summary', 'ملخص الأداء', 'ملخص_الأداء'],
                'analysis' => ['analysis', 'analytical_reading', 'قراءة تحليلية', 'القراءة التحليلية', 'التحليل'],
                'challenges' => ['challenges', 'التحديات', 'المعوقات'],
                'plan' => ['plan', 'next_period_plan', 'next_month_plan', 'خطة الفترة المقبلة', 'خطة الشهر المقبل', 'الخطة'],
            ] as $key => $aliases) {
                foreach ($aliases as $alias) {
                    if (! array_key_exists($alias, $decoded)) continue;
                    $value = $decoded[$alias];
                    if (is_array($value) && array_is_list($value) && count(array_filter($value, 'is_string')) === count($value)) $value = implode("\n", $value);
                    if (is_string($value) && trim($value) !== '' && mb_strlen($value) <= 12000) $result[$key] = trim($value);
                    break;
                }
            }
            if (count($result) === 4) return $result;
        }
        return null;
    }
}
