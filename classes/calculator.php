<?php
namespace local_connectattendance;

final class calculator {
    public static function evaluate(array $events, int $start, int $end, array $limits): array {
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
        $seconds = 0;
        foreach ($merged as [$a,$b]) {
            $seconds += $b-$a;
        }
        $first = $merged[0][0] ?? null;
        $last = $merged ? end($merged)[1] : null;
        $late = $merged ? $first-$start : null;
        $early = $merged ? $end-$last : null;
        $gap = $merged ? $last-$first-$seconds : 0;
        $count = max(0,count($merged)-1);
        $percent = 100*$seconds/($end-$start);
        $status = 0;
        foreach ($limits as $limit) {
            $status += (int)($percent < $limit);
        }
        return compact('events','seconds','first','last','late','early','gap','count','percent','status');
    }
}
