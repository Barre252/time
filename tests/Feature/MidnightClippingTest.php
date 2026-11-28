<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Entry;
use App\Models\User;
use App\Services\DayTimeline;
use App\Services\Report;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MidnightClippingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_entry_crossing_midnight_is_clipped_to_each_day(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 12:00:00');
        $user = User::factory()->create();
        $sleep = Category::factory()->for($user)->create(['name' => 'Sleep']);
        Entry::factory()->for($user)->for($sleep)->create([
            'task' => 'Night sleep',
            'started_at' => '2026-11-26 22:30:00',
            'ended_at' => '2026-11-27 06:00:00',
        ]);

        $before = DayTimeline::forUser($user, CarbonImmutable::parse('2026-11-26'), $now);
        $after = DayTimeline::forUser($user, CarbonImmutable::parse('2026-11-27'), $now);

        $this->assertSame(90 * 60, $before->trackedSeconds);
        $this->assertSame(6 * 3600, $after->trackedSeconds);
        $this->assertSame(1800, $before->hours[22]['seconds']);
        $this->assertSame(3600, $before->hours[23]['seconds']);
        $this->assertSame(3600, $after->hours[0]['seconds']);
        $this->assertSame(0, $after->hours[6]['seconds']);
        $this->assertSame((string) $sleep->id, (string) $after->hours[3]['dominant']);
        $this->assertSame(86400 - 6 * 3600, $after->unloggedSeconds);
    }

    public function test_day_view_shows_clipped_times(): void
    {
        Carbon::setTestNow('2026-11-28 12:00:00');
        $user = User::factory()->create();
        Entry::factory()->for($user)->create([
            'task' => 'Night sleep',
            'started_at' => '2026-11-26 22:30:00',
            'ended_at' => '2026-11-27 06:00:00',
        ]);

        $this->actingAs($user)->get('/?date=2026-11-26')->assertOk()->assertSee('Night sleep')->assertSee('1h 30m');
        $this->actingAs($user)->get('/?date=2026-11-27')->assertOk()->assertSee('Night sleep')->assertSee('6h');
        $this->actingAs($user)->get('/?date=2026-11-25')->assertOk()->assertDontSee('Night sleep');
    }

    public function test_running_entry_counts_up_to_now_and_is_clipped(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 01:15:00');
        $user = User::factory()->create();
        Entry::factory()->for($user)->running()->create(['started_at' => '2026-11-27 23:00:00']);

        $yesterday = DayTimeline::forUser($user, CarbonImmutable::parse('2026-11-27'), $now);
        $today = DayTimeline::forUser($user, CarbonImmutable::parse('2026-11-28'), $now);

        $this->assertSame(3600, $yesterday->trackedSeconds);
        $this->assertSame(75 * 60, $today->trackedSeconds);
        $this->assertSame(0, $today->unloggedSeconds);
    }

    public function test_dominant_category_wins_each_hour(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 23:00:00');
        $user = User::factory()->create();
        $work = Category::factory()->for($user)->create(['name' => 'Work', 'color' => '#111111']);
        $meals = Category::factory()->for($user)->create(['name' => 'Meals', 'color' => '#222222']);
        Entry::factory()->for($user)->for($meals)->create(['started_at' => '2026-11-28 12:00:00', 'ended_at' => '2026-11-28 12:20:00']);
        Entry::factory()->for($user)->for($work)->create(['started_at' => '2026-11-28 12:20:00', 'ended_at' => '2026-11-28 13:10:00']);

        $timeline = DayTimeline::forUser($user, CarbonImmutable::parse('2026-11-28'), $now);
        $details = $timeline->hourDetails();

        $this->assertSame('#111111', $details[12]['color']);
        $this->assertSame([['name' => 'Work', 'color' => '#111111', 'minutes' => 40], ['name' => 'Meals', 'color' => '#222222', 'minutes' => 20]], $details[12]['items']);
        $this->assertSame('#111111', $details[13]['color']);
        $this->assertNull($details[14]['color']);
    }

    public function test_report_splits_overnight_entry_across_days(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 12:00:00');
        $user = User::factory()->create();
        Entry::factory()->for($user)->create(['started_at' => '2026-11-27 22:00:00', 'ended_at' => '2026-11-28 02:00:00']);

        $report = Report::forUser($user, 7, $now);

        $this->assertCount(7, $report->daily);
        $this->assertSame(7200, $report->daily[5]['seconds']); // 27th
        $this->assertSame(7200, $report->daily[6]['seconds']); // 28th
        $this->assertSame(14400, $report->totalSeconds);
        $this->assertSame(intdiv(14400, 7), $report->dailyAverageSeconds());
        $this->assertEqualsWithDelta(100.0, array_values($report->totals)[0]['share'], 0.001);
    }
}
