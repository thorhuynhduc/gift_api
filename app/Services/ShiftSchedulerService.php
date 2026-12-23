<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShiftSchedulerService
{
    private int $seniorsPerShift;
    private int $juniorsPerShift;

    private array $busyDays = ['Sat', 'Sun'];
    private array $weekDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    private array $shiftTimes = ['morning', 'afternoon'];

    public function __construct(int $seniorsPerShift = 2, int $juniorsPerShift = 2)
    {
        $this->seniorsPerShift = $seniorsPerShift;
        $this->juniorsPerShift = $juniorsPerShift;
    }

    /**
     * Sinh lịch trực cả tuần với ca sáng và ca chiều.
     *
     * Trả về:
     * [
     *   'Mon' => [
     *     'morning'   => ['seniors' => [...], 'juniors' => [...]],
     *     'afternoon' => ['seniors' => [...], 'juniors' => [...]],
     *   ],
     *   ...
     * ]
     */
    public function generateWeeklySchedule(): array
    {
        $employees  = $this->loadEmployees();
        $shiftCount = $employees->pluck('id')->mapWithKeys(fn($id) => [$id => 0])->toArray();
        $schedule   = [];

        foreach ($this->weekDays as $day) {
            $isBusy        = in_array($day, $this->busyDays);
            $schedule[$day] = [];

            foreach ($this->shiftTimes as $time) {
                // Lọc nhân viên available cho ngày + ca này
                $available = $employees->filter(
                    fn($emp) => $this->isAvailable($emp, $day, $time)
                );

                $seniors = $available->where('shift_role', 'senior')->values();
                $juniors = $available->where('shift_role', 'junior')->values();

                $pickedSeniors = $this->pickStaff($seniors, $this->seniorsPerShift, $isBusy, $shiftCount);
                $pickedJuniors = $this->pickStaff($juniors, $this->juniorsPerShift, $isBusy, $shiftCount, $pickedSeniors);

                foreach (array_merge($pickedSeniors, $pickedJuniors) as $emp) {
                    $shiftCount[$emp->id]++;
                }

                $schedule[$day][$time] = [
                    'seniors' => $pickedSeniors,
                    'juniors' => $pickedJuniors,
                ];
            }
        }

        return $schedule;
    }

    /**
     * Kiểm tra nhân viên có rảnh ngày + ca đó không.
     *
     * Hỗ trợ 2 format:
     *   - Mới: {"Mon": ["morning","afternoon"], "Tue": ["morning"]}
     *   - Cũ:  ["Mon","Tue","Fri"]  → coi như rảnh cả ngày (cả 2 ca)
     */
    private function isAvailable(object $emp, string $day, string $time): bool
    {
        $raw = $emp->available_days ?? null;
        if (!$raw) return false;

        $data = is_string($raw) ? json_decode($raw, true) : $raw;
        if (!is_array($data)) return false;

        // Format mới: associative array
        if (array_keys($data) !== range(0, count($data) - 1)) {
            return isset($data[$day]) && in_array($time, (array) $data[$day]);
        }

        // Format cũ: indexed array of day strings
        return in_array($day, $data);
    }

    private function pickStaff(
        Collection $pool,
        int $needed,
        bool $isBusy,
        array &$shiftCount,
        array $alreadyPicked = []
    ): array {
        $sorted = $pool->sortByDesc(
            fn($emp) => $this->calcPriority($emp, $isBusy, $shiftCount)
        )->values();

        $picked = [];

        foreach ($sorted as $candidate) {
            if (count($picked) >= $needed) break;

            if ($this->violatesRules($candidate, array_merge($alreadyPicked, $picked), $isBusy)) {
                continue;
            }

            $picked[] = $candidate;
        }

        return $picked;
    }

    private function calcPriority(object $emp, bool $isBusy, array $shiftCount): float
    {
        $attendanceWeight = $isBusy ? $emp->attendance_score : (1 - $emp->attendance_score);
        $currentShifts    = $shiftCount[$emp->id] ?? 0;
        $balanceBonus     = max(0, 4 - $currentShifts) * 0.1;

        return $attendanceWeight + $balanceBonus;
    }

    private function violatesRules(object $candidate, array $picked, bool $isBusy): bool
    {
        foreach ($picked as $existing) {
            if ($candidate->sensitivity_level >= 4 && $existing->sensitivity_level >= 4) {
                return true;
            }
            if ($isBusy
                && $candidate->personality_type === 'introvert'
                && $existing->personality_type === 'introvert'
            ) {
                return true;
            }
        }
        return false;
    }

    private function loadEmployees(): Collection
    {
        return collect(
            DB::table('users')
                ->whereNotNull('shift_role')
                ->whereIn('shift_role', ['senior', 'junior'])
                ->select('id', 'full_name', 'name', 'shift_role', 'personality_type', 'sensitivity_level', 'attendance_score', 'available_days')
                ->get()
        );
    }
}
