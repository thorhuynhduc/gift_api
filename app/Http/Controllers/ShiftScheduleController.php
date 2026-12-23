<?php

namespace App\Http\Controllers;

use App\Services\ShiftSchedulerService;
use Illuminate\Http\Request;

class ShiftScheduleController extends Controller
{
    public function __construct(private ShiftSchedulerService $scheduler) {}

    /**
     * Hiển thị lịch trực tuần dạng bảng HTML.
     */
    public function index(Request $request)
    {
        $seniorsPerDay = (int) $request->input('seniors', 2);
        $juniorsPerDay = (int) $request->input('juniors', 2);

        $scheduler = new ShiftSchedulerService($seniorsPerDay, $juniorsPerDay);
        $schedule  = $scheduler->generateWeeklySchedule();

        return view('shift-schedule', compact('schedule', 'seniorsPerDay', 'juniorsPerDay'));
    }

    /**
     * Trả về lịch trực dạng JSON (dùng cho API).
     */
    public function api(Request $request)
    {
        $seniorsPerShift = (int) $request->input('seniors', 2);
        $juniorsPerShift = (int) $request->input('juniors', 2);

        $scheduler = new ShiftSchedulerService($seniorsPerShift, $juniorsPerShift);
        $schedule  = $scheduler->generateWeeklySchedule();

        $mapEmp = fn($e) => [
            'id'                => $e->id,
            'name'              => $e->full_name ?? $e->name,
            'personality_type'  => $e->personality_type,
            'sensitivity_level' => $e->sensitivity_level,
            'attendance_score'  => $e->attendance_score,
        ];

        // Format gọn cho JSON: {Mon: {morning: {seniors:[...], juniors:[...]}, afternoon: {...}}, ...}
        $result = [];
        foreach ($schedule as $day => $times) {
            $result[$day] = [];
            foreach ($times as $time => $shifts) {
                $result[$day][$time] = [
                    'seniors' => collect($shifts['seniors'])->map($mapEmp)->values(),
                    'juniors' => collect($shifts['juniors'])->map($mapEmp)->values(),
                ];
            }
        }

        return response()->json([
            'config' => [
                'seniors_per_shift' => $seniorsPerShift,
                'juniors_per_shift' => $juniorsPerShift,
            ],
            'schedule' => $result,
        ]);
    }
}
