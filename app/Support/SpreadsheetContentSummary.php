<?php

namespace App\Support;

class SpreadsheetContentSummary
{
    public static function examples(array $columns, array $rows): array
    {
        $indices = array_keys(array_filter($columns, fn ($header) => preg_match('/المهمة|العمل|وصف|ملاحظ|حالة|الحالة|عطل|إجراء|اجراء|نشاط|إنجاز|انجاز|نتيجة|status|task|description|issue|action|result/iu', $header)));
        $indices = array_slice($indices, 0, 8);
        if (! $indices || ! $rows) return [];
        $examples = [];
        $count = min(12, count($rows));
        for ($i = 0; $i < $count; $i++) {
            $rowIndex = $count === 1 ? 0 : (int) floor($i * (count($rows) - 1) / ($count - 1));
            $example = [];
            foreach ($indices as $index) $example[] = ['column' => $columns[$index], 'value' => mb_substr((string) ($rows[$rowIndex][$index] ?? ''), 0, 200)];
            $examples[] = $example;
        }
        return $examples;
    }

    public static function describe(array $columns, array $rows, array $numericNotes): string
    {
        $lines = [];
        foreach ($columns as $index => $header) {
            if (! preg_match('/الحالة|حالة|المهمة|العمل|وصف|ملاحظ|عطل|إجراء|اجراء|نشاط|إنجاز|انجاز|نتيجة|نوع|قسم|شعبة|وحدة|status|task|description|issue|action|result|type|department/iu', $header)) continue;
            $counts = [];
            foreach ($rows as $row) {
                $value = trim((string) ($row[$index] ?? ''));
                if ($value !== '') $counts[$value] = ($counts[$value] ?? 0) + 1;
            }
            if (! $counts) continue;
            arsort($counts);
            $values = [];
            foreach (array_slice($counts, 0, 5, true) as $value => $count) {
                $values[] = mb_substr((string) $value, 0, 200).' ('.$count.')';
            }
            $lines[] = $header.': '.implode('، ', $values).(count($counts) > 5 ? '؛ وهذه أمثلة من القيم المسجلة وليست جميعها.' : '.');
        }
        if (! $lines && ! $numericNotes) {
            // For general tables, show actual non-identifying values rather than file statistics.
            foreach ($columns as $index => $header) {
                if (preg_match('/اسم|رقم|هاتف|بريد|عنوان|راتب|name|number|\bid\b|phone|email|address|salary/iu', $header)) continue;
                $values = array_values(array_unique(array_filter(array_column($rows, $index), fn ($value) => trim((string) $value) !== '')));
                if ($values) $lines[] = $header.': '.implode('، ', array_map(fn ($value) => mb_substr((string) $value, 0, 160), array_slice($values, 0, 3))).' (أمثلة من السجلات).';
                if (count($lines) >= 5) break;
            }
        }
        return implode("\n", array_merge($lines, $numericNotes)) ?: 'تتضمن السجلات بيانات تعريفية فقط، ولا تتوفر تفاصيل أعمال أو نتائج تسمح باستخلاص ملخص أداء.';
    }
}
