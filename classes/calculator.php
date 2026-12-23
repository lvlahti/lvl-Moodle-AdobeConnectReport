<?php
namespace local_connectattendance;

final class calculator {
    public static function validate_breaks(array $breaks, int $start, int $end): array {
        sort($breaks);
        $previous = $start;
        foreach ($breaks as [$a,$b]) {
            if ($a <= $start || $a < $previous || $b <= $a || $b >= $end) {
                throw new \InvalidArgumentException();
            }
            $previous = $b;
        }
        return $breaks;
    }

    public static function evaluate(array $events, int $start, int $end, array $limits, array $breaks = []): array {
        if ($end <= $start || !($limits[0] <= 100 && $limits[0] > $limits[1] &&
                $limits[1] > $limits[2] && $limits[2] > 0)) {
            throw new \InvalidArgumentException('ساعات یا حدود درصد نامعتبر است');
        }
        sort($events);
        $merged = [];
        foreach ($events as [$in, $out]) {
            if ($out < $in) {
                throw new \InvalidArgumentException();
            }
            $a = max($start, $in);
            $b = min($end, $out);
            if ($b <= $a) {
                continue;
            }
            $i = count($merged)-1;
            if ($i >= 0 && $merged[$i][1] >= $a) {
                $merged[$i][1] = max($merged[$i][1], $b);
            } else {
                $merged[] = [$a,$b];
            }
        }
        // Keep wall-clock timestamps for display, but count only teaching seconds.
        $seconds = $duration = $gap = $count = 0;
        $first = $last = $late = $early = null;
        $cursor = $start;
        foreach (array_merge($breaks, [[$end,$end]]) as [$pause,$resume]) {
            if ($cursor >= $end) {
                break;
            }
            $stop = min($pause,$end);
            foreach ($merged as [$in,$out]) {
                $a = max($cursor,$in);
                $b = min($stop,$out);
                if ($b <= $a) {
                    continue;
                }
                $offset = $duration + $a - $cursor;
                if ($first === null) {
                    $first = $a;
                    $late = $offset;
                } else if ($offset > $lastoffset) {
                    $gap += $offset - $lastoffset;
                    $count++;
                }
                $seconds += $b-$a;
                $last = $b;
                $lastoffset = $duration + $b - $cursor;
            }
            $duration += $stop-$cursor;
            $cursor = $resume;
        }
        $early = $last === null ? null : $duration-$lastoffset;
        $percent = 100*$seconds/$duration;
        $status = 0;
        foreach ($limits as $limit) {
            $status += (int)($percent < $limit);
        }
        return compact('events','seconds','first','last','late','early','gap','count','percent','status','duration','breaks');
    }
}
