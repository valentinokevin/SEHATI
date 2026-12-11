<?php

declare(strict_types=1);

namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\Appointment\SlotSchedule;
class SlotScheduleTest extends TestCase {
    public function test_weekday_candidates(): void { $slots=(new SlotSchedule)->candidates('2026-12-10'); $this->assertCount(6,$slots); $this->assertStringContainsString('13:00:00+07:00',$slots[0]['start_at']); $this->assertStringContainsString('16:00:00+07:00',$slots[5]['end_at']); }
    public function test_sunday_is_closed(): void { $this->assertSame([], (new SlotSchedule)->candidates('2026-12-13')); }
}
