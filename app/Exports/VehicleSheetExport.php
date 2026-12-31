<?php

namespace App\Exports;

use App\Exports\Concerns\CompanySheet;
use App\Models\Fleet\Vehicle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Kurumsal şablonlu araç raporu; tabloyu VehicleSections'taki "sheet" tanımından kurar. */
class VehicleSheetExport implements WithEvents, WithTitle
{
    use CompanySheet;

    private const FORMATS = ['date' => 'dd.mm.yyyy', 'int' => '#,##0', 'km' => '#,##0" km"', 'money' => '#,##0.00" ₺"', 'percent' => '0%', 'text' => '@'];

    public function __construct(private Vehicle $vehicle, private array $report)
    {
    }

    public function title(): string
    {
        return mb_convert_case(strtr($this->report['sheet']['kind'], ['I' => 'ı', 'İ' => 'i']), MB_CASE_TITLE);
    }

    protected function build(): void
    {
        [$s, $sheet] = [$this->s, $this->report['sheet']];
        $columns = $sheet['tables'][0]['columns'];
        $letter = fn (int $i) => Coordinate::stringFromColumnIndex($i + 1);
        $widths = [];
        foreach ($columns as $i => $column) {
            $widths[$letter($i)] = $column[1];
        }
        $this->start("{$this->vehicle->plate} ".$this->title(), $widths);
        // Başlık yazısı logonun sağından başlar
        [$from, $used] = [0, 0];
        while ($used < 32 && $from < count($columns) - 1) {
            $used += $columns[$from++][1];
        }
        $this->band($sheet['kind'], $this->vehicle->plate, implode(' · ', array_filter([trim("{$this->vehicle->brand} {$this->vehicle->model}"), $this->vehicle->model_year ? "{$this->vehicle->model_year} model" : null, $this->report['period']])), $letter($from));
        $this->boxes($this->spread($sheet['boxes'], array_column($columns, 1), $letter), $sheet['note']);

        $row = 9;
        foreach ($sheet['tables'] as $n => $table) {
            if ($n) {
                $s->setCellValue("A{$row}", $table['title']);
                $this->font("A{$row}", 13, self::NAVY, true);
                $s->getRowDimension($row++)->setRowHeight(24);
            }
            $row = $this->table($table, $row, $letter, $n === 0) + 2;
        }
        $this->finish(9, $row - 2);
    }

    private function table(array $table, int $head, callable $letter, bool $filter): int
    {
        $s = $this->s;
        $left = $formats = $sums = [];
        foreach ($table['columns'] as $i => $column) {
            if (in_array($column[2], ['text', 'date'], true)) {
                $left[] = $letter($i);
            }
            $formats[$letter($i)] = self::FORMATS[$column[2]];
            if ($column[3] ?? false) {
                $sums[$letter($i)] = self::FORMATS[$column[2]];
            }
        }
        $last = max($head + 1, $head + count($table['rows']));
        $this->tableHead($head, array_column($table['columns'], 0), $left);
        $this->tableBody($head + 1, $last, $left, $formats, false);
        foreach (array_slice($left, 1) as $column) {
            $s->getStyle("{$column}{$head}:{$column}{$last}")->getAlignment()->setIndent(1);
        }
        foreach ($table['rows'] as $i => $values) {
            $row = $head + 1 + $i;
            if ($i % 2) {
                $this->fill("A{$row}:{$this->end}{$row}", 'F6F9FD');
            }
            $lines = 1;
            foreach ($values as $c => $value) {
                $cell = $letter($c).$row;
                [, $width, $type] = $table['columns'][$c];
                if ($type === 'text') {
                    $this->text($cell, $value);
                    $s->getStyle($cell)->getAlignment()->setWrapText(true);
                    $lines = max($lines, substr_count((string) $value, "\n") + (int) ceil(mb_strlen((string) $value) * 1.12 / $width));
                } elseif ($value !== null) {
                    $s->setCellValue($cell, $type === 'date' ? Date::PHPToExcel($value->format('Y-m-d')) : $value);
                }
                if (in_array("{$i}:{$c}", $table['bad'], true)) {
                    $this->red($cell);
                }
            }
            $s->getRowDimension($row)->setRowHeight(min(400, 6 + 15 * $lines));
        }
        if (! $table['rows']) {
            $this->emptyRow($last, $table['empty']);

            return $last;
        }
        if ($filter) {
            $s->setAutoFilter("A{$head}:{$letter(count($table['columns']) - 1)}{$last}");
        }
        $this->tableTotal($last + 1, $head + 1, $sums);

        return $last + 1;
    }

    /** Özet kutularını sütunlara genişlikleri dengeli olacak biçimde yayar */
    private function spread(array $boxes, array $widths, callable $letter): array
    {
        $result = [];
        $at = 0;
        foreach ($boxes as $n => $box) {
            $left = count($boxes) - $n;
            $target = array_sum(array_slice($widths, $at)) / $left;
            $end = $at;
            $sum = $widths[$at];
            while ($left > 1 && $end + 1 <= count($widths) - $left && $sum + $widths[$end + 1] / 2 < $target) {
                $sum += $widths[++$end];
            }
            $end = $left === 1 ? count($widths) - 1 : $end;
            $result[] = [$letter($at), $letter($end), mb_strtoupper(strtr($box[0], ['i' => 'İ'])), $box[1] ?? '–', self::FORMATS[$box[2]], $box[3] ?? false];
            $at = $end + 1;
        }

        return $result;
    }
}
