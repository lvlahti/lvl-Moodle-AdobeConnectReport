<?php
defined('MOODLE_INTERNAL') || die();

function lca_duration($n) {
    return $n === null ? '—' : sprintf('%02d:%02d:%02d', intdiv($n,3600),intdiv($n%3600,60),$n%60);
}

function lca_export($tables,$colors) {
    $book = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    foreach ($tables as $i=>$table) {
        [$title,$head,$body] = $table;
        $sheet = $i ? $book->createSheet() : $book->getActiveSheet();
        $sheet->setTitle($title)->setRightToLeft(true);
        $sheet->freezePane('B2');
        $last = PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($head));
        foreach (array_merge([$head],$body) as $index=>$line) {
            $n = $index+1;
            foreach ($line as $j=>$value) {
                $sheet->setCellValueExplicit([$j+1,$n],$value,is_numeric($value) && !is_string($value) ? 'n':'s');
                if (!$index) {
                    $sheet->getColumnDimension(PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j+1))->setWidth($j===0 ? 32 : 21);
                }
            }
            if (!$index || ($i===0 && isset($colors[$index-1]))) {
                $style = $sheet->getStyle("A$n:$last$n");
                $color = $index ? $colors[$index-1] : '174967';
                $style->getFill()->setFillType('solid')->getStartColor()->setRGB($color);
                $style->getFont()->getColor()->setRGB(in_array($color,['174967','991B1B'])?'FFFFFF':'172132');
            }
        }
        $sheet->setAutoFilter("A1:$last".(count($body)+1));
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="attendance.xlsx"');
    header('Cache-Control: private, no-store');
    (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
    exit;
}
