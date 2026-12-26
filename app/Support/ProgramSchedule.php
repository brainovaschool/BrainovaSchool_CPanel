<?php

namespace App\Support;

use App\Models\WebsiteSetup\Program;
use Carbon\Carbon;

/** Turns a Program's plain-text weekly schedule (class_days = "Mon, Wed",
 *  class_time = "5:00 PM to 6:00 PM" - see ProgramRepository::
 *  formatTimeRange()) into the next real date/time it starts. Program
 *  stores no recurrence rule beyond those two strings, so this is the one
 *  place that turns them into an actual next occurrence - used by both the
 *  student and teacher dashboards' "Upcoming Class" card so the same class
 *  days/time set on the Program edit form is what each of them sees. */
class ProgramSchedule
{
    private const DAY_NUM = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];

    /** [hour, minute] (24h) of class_time's start, or null if it holds
     *  nothing parseable (free-text field, pre-picker programs may have
     *  saved something else entirely). */
    public static function startTime(?string $classTime): ?array
    {
        if (!$classTime || !preg_match('/(\d{1,2}):(\d{2})\s*(am|pm)/i', $classTime, $m)) {
            return null;
        }
        $hour = (int) $m[1];
        $meridiem = strtolower($m[3]);
        if ($meridiem === 'pm' && $hour !== 12) {
            $hour += 12;
        } elseif ($meridiem === 'am' && $hour === 12) {
            $hour = 0;
        }

        return [$hour, (int) $m[2]];
    }

    /** The next future (today included) datetime this program's weekly
     *  schedule starts, at or after $from. Null if class_days/class_time
     *  are empty or unparseable, or (in practice never) no match in the
     *  next 8 days. */
    public static function nextOccurrence(Program $program, ?Carbon $from = null): ?Carbon
    {
        $start = self::startTime($program->class_time);
        $days  = strtolower((string) $program->class_days);
        if (!$start || trim($days) === '') {
            return null;
        }

        $activeDayNums = [];
        foreach (self::DAY_NUM as $abbr => $num) {
            if (str_contains($days, $abbr)) {
                $activeDayNums[] = $num;
            }
        }
        if (!$activeDayNums) {
            return null;
        }

        $from = $from ? $from->copy() : Carbon::now();
        for ($i = 0; $i < 8; $i++) {
            $candidate = $from->copy()->addDays($i)->setTime($start[0], $start[1], 0);
            if (in_array((int) $candidate->dayOfWeek, $activeDayNums, true) && $candidate->greaterThanOrEqualTo($from)) {
                return $candidate;
            }
        }

        return null;
    }
}
