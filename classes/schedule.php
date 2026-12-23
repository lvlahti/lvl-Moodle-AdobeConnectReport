<?php
namespace local_connectattendance;
defined('MOODLE_INTERNAL') || die();

final class schedule {
    /** Return a saved template for display only. The save handler assigns the target date. */
    public static function suggest(array $target, array $windows, array $sessions, bool $single): ?object {
        $tz = new \DateTimeZone('Asia/Tehran');
        $local = fn($stamp)=>(new \DateTimeImmutable('@'.$stamp))->setTimezone($tz);
        $day = $local($target['a']);
        $best = $rank = null;
        foreach ($windows as $window) {
            $room = ($window->roomscoid ?? 0) ?: ($sessions[$window->sessionkey]['sco'] ?? ($single ? $target['sco'] : null));
            if ((int)$room !== (int)$target['sco']) {
                continue;
            }
            $start = $local($window->timestart);
            $finish = $local($window->timeend);
            if ($start->format('N') !== $day->format('N') || $start->format('Ymd') === $day->format('Ymd')) {
                continue;
            }
            $ondate = fn($time)=>$day->setTime((int)$time->format('H'),(int)$time->format('i'),(int)$time->format('s'))->getTimestamp();
            $a = $ondate($start);
            $b = $ondate($finish);
            $overlap = $b > $target['a'] && (!$target['b'] || $a < $target['b']);
            // Prefer a matching time slot, then a preceding week, then the nearest date.
            $score = [(int)!$overlap, (int)($start > $day), $start->setTime(0,0)->diff($day->setTime(0,0))->days,
                abs($a-$target['a']), -(int)$window->id];
            if ($rank === null || $score < $rank) {
                $rank = $score;
                $best = $window;
            }
        }
        return $best;
    }
}
