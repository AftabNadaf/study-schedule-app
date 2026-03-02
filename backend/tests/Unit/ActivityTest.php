<?php

namespace Tests\Unit;

use App\Models\Activity;
use PHPUnit\Framework\TestCase;

class ActivityTest extends TestCase
{
    public function test_from_array_creates_activity_with_correct_properties(): void
    {
        $data = [
            'activityId'      => 6421,
            'name'            => 'Getting Started',
            'durationMinutes' => 3,
            'isComplete'      => false,
        ];

        $activity = Activity::fromArray($data);

        $this->assertSame(6421, $activity->activityId);
        $this->assertSame('Getting Started', $activity->name);
        $this->assertSame(3, $activity->durationMinutes);
        $this->assertFalse($activity->isComplete);
    }

    public function test_from_array_defaults_is_complete_to_false(): void
    {
        $activity = Activity::fromArray([
            'activityId'      => 1,
            'name'            => 'Test',
            'durationMinutes' => 10,
        ]);

        $this->assertFalse($activity->isComplete);
    }

    public function test_to_array_returns_all_fields(): void
    {
        $activity = new Activity(6421, 'Getting Started', 3, false);
        $arr = $activity->toArray();

        $this->assertArrayHasKey('activityId',      $arr);
        $this->assertArrayHasKey('name',            $arr);
        $this->assertArrayHasKey('durationMinutes', $arr);
        $this->assertArrayHasKey('isComplete',      $arr);
    }
}
