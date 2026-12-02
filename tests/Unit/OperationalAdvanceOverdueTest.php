<?php

namespace Tests\Unit;

use App\Models\OperationalAdvance;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class OperationalAdvanceOverdueTest extends TestCase
{
    public function test_due_date_is_evaluated_using_the_jakarta_calendar_day(): void
    {
        $instant = CarbonImmutable::parse('2026-11-24 18:00:00', 'UTC');
        $advanceDueToday = new OperationalAdvance(['due_date' => '2026-11-25']);
        $advanceDueYesterday = new OperationalAdvance(['due_date' => '2026-11-24']);

        $this->assertSame(0, $advanceDueToday->overdueDaysAt($instant));
        $this->assertSame(1, $advanceDueYesterday->overdueDaysAt($instant));
    }

    public function test_overdue_days_advance_after_a_full_jakarta_calendar_day(): void
    {
        $advance = new OperationalAdvance(['due_date' => '2026-11-24']);

        $this->assertSame(2, $advance->overdueDaysAt(CarbonImmutable::parse('2026-11-25 17:00:00', 'UTC')));
    }
}
