<?php

namespace Tests\Unit;

use App\Support\ReportNarrativeResponse;
use PHPUnit\Framework\TestCase;

class ReportNarrativeResponseTest extends TestCase
{
    public function test_common_provider_formats_are_normalized_without_losing_sections(): void
    {
        $expected = ['summary' => 'الأداء', 'analysis' => 'تحليل', 'challenges' => 'تحديات', 'plan' => 'الخطة'];
        $json = json_encode($expected, JSON_UNESCAPED_UNICODE);
        foreach ([$json, "```json\n$json\n```", "إليك التقرير:\n$json\nانتهى", json_encode(['narrative' => $expected]), [['type' => 'text', 'text' => $json]]] as $content) {
            $this->assertSame($expected, ReportNarrativeResponse::parse($content));
        }
        $this->assertSame($expected, ReportNarrativeResponse::parse(json_encode([
            'ملخص الأداء' => ['الأداء'], 'القراءة التحليلية' => ['تحليل'], 'التحديات' => ['تحديات'], 'خطة الشهر المقبل' => ['الخطة'],
        ])));
    }

    public function test_missing_truncated_blank_and_invalid_fields_are_rejected(): void
    {
        foreach (['{"summary":"only"}', '{"summary":', 'plain text', '{"summary":" ","challenges":"C","plan":"P"}', '{"summary":{"unexpected":"value"},"challenges":"C","plan":"P"}'] as $content) {
            $this->assertNull(ReportNarrativeResponse::parse($content));
        }
    }
}
