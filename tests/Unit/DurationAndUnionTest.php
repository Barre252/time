<?php

namespace Tests\Unit;

use App\Services\DayTimeline;
use App\Support\Duration;
use PHPUnit\Framework\TestCase;

class DurationAndUnionTest extends TestCase
{
    public function test_duration_format(): void
    {
        $this->assertSame('0m', Duration::format(0));
        $this->assertSame('5m', Duration::format(300));
        $this->assertSame('2h', Duration::format(7200));
        $this->assertSame('1h 30m', Duration::format(5400));
    }

    public function test_union_does_not_double_count_overlaps(): void
    {
        $this->assertSame(0, DayTimeline::unionSeconds([]));
        $this->assertSame(150, DayTimeline::unionSeconds([[0, 100], [50, 150]]));
        $this->assertSame(200, DayTimeline::unionSeconds([[200, 300], [0, 100]]));
        $this->assertSame(100, DayTimeline::unionSeconds([[0, 100], [10, 20]]));
    }
}
