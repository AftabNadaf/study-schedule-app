<?php

namespace App\Http\Controllers;

use App\Services\StudyScheduleService;
use Illuminate\Http\JsonResponse;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly StudyScheduleService $scheduleService
    ) {}

    public function index(): JsonResponse
    {
        $schedule = $this->scheduleService->buildSchedule();
        $weekly   = $this->scheduleService->calculateWeeklyStudyTime($schedule);
        $holidays = $this->scheduleService->getHolidays();

        return response()->json([
            'success'  => true,
            'data'     => array_map(fn($day) => $day->toArray(), $schedule),
            'weekly'   => $weekly,
            'holidays' => $holidays,
            'meta'     => [
                'dailyLimitMinutes' => StudyScheduleService::DAILY_LIMIT_MINUTES,
                'thresholdMinutes'  => StudyScheduleService::THRESHOLD_MINUTES,
                'totalDays'         => count($schedule),
                'totalWeeks'        => count($weekly),
            ],
        ]);
    }

    public function activities(): JsonResponse
    {
        $activities = $this->scheduleService->getActivities();

        return response()->json([
            'success' => true,
            'data'    => array_map(fn($a) => $a->toArray(), $activities),
            'meta'    => [
                'total' => count($activities),
            ],
        ]);
    }
}
