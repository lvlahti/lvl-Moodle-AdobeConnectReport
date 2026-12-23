<?php
namespace local_connectattendance;
defined('MOODLE_INTERNAL') || die();

final class persian_date {
    private const MONTHS = ['ماه','فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
        'مهر','آبان','آذر','دی','بهمن','اسفند'];

    public static function key(int $time): int {
        static $formatter;
        $formatter ??= new \IntlDateFormatter('en_US@calendar=persian',0,0,'Asia/Tehran',
            \IntlDateFormatter::TRADITIONAL,'yyyyMMdd');
        return (int)$formatter->format($time);
    }

    public static function bound(int $year, int $month, int $day, bool $end): int {
        if (!$year && !$month && !$day) {
            return 0;
        }
        if ($year < 1300 || $year > 1500 || $month < 0 || $month > 12 || ($day && !$month)) {
            throw new \InvalidArgumentException();
        }
        $month = $month ?: ($end ? 12 : 1);
        $cal = \IntlCalendar::createInstance('Asia/Tehran','fa_IR@calendar=persian');
        $cal->set($year,$month-1,1);
        $last = $cal->getActualMaximum(\IntlCalendar::FIELD_DAY_OF_MONTH);
        if ($day < 0 || $day > $last) {
            throw new \InvalidArgumentException();
        }
        return $year*10000 + $month*100 + ($day ?: ($end ? $last : 1));
    }

    public static function picker(string $name, string $label, array $values, int $now): string {
        $digits = fn($n)=>str_replace(range(0,9),['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],(string)$n);
        $year = intdiv(self::key($now),10000);
        $html = '<fieldset class="lca-date"><legend>'.$label.'</legend><div>';
        foreach (['day','month','year'] as $field) {
            $options = ['day'=>[0=>'روز'],'month'=>self::MONTHS,'year'=>[0=>'سال']][$field];
            if ($field !== 'month') {
                foreach ($field==='day' ? range(1,31) : range($year+2,1300) as $n) {
                    $options[$n] = $digits($n);
                }
            }
            $key = $name.$field;
            $html .= \html_writer::select($options,$key,$values[$key],false,
                ['class'=>'form-select','aria-label'=>$label.' '.$options[0]]);
        }
        return $html.'</div></fieldset>';
    }
}
