<?php

namespace Tests\Unit;

use App\Support\DisplayDate;
use PHPUnit\Framework\TestCase;

class DisplayDateTest extends TestCase
{
    public function test_only_valid_iso_dates_are_formatted_for_display(): void
    {
        $this->assertSame('14/12/2026', DisplayDate::value('2026-12-14'));
        $this->assertSame('29/02/2024', DisplayDate::value('2024-02-29'));

        foreach (['2025-02-29', '2026-04-31', 'ملاحظات', '2026-12-14 سجل', '14/12/2026', '', null, 0, 123] as $value) {
            $this->assertSame($value, DisplayDate::value($value));
        }
    }
}
