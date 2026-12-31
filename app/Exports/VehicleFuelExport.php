<?php

namespace App\Exports;

use App\Models\Fleet\Vehicle;
use App\Services\VehicleFuels;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Kurumsal şablonlu araç yakıt raporu. Sayılar ve tarihler gerçek Excel değeridir, toplam satırı süzgece uyar. */
class VehicleFuelExport implements WithEvents, WithTitle
{
    private const NAVY = '0B3A75';
    private const BLUE = '0E56A4';
    private const SOFT = 'EAF2FB';
    private const LINE = 'DCE5F0';
    private const INK = '0F1F38';
    private const MUTED = '5B6B82';
    private const RED = 'C62828';

    public function __construct(private Vehicle $vehicle, private array $report)
    {
    }

    public function title(): string
    {
        return 'Yakıt Raporu';
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $event) => $this->build($event->sheet->getDelegate())];
    }

    private function build(Worksheet $s): void
    {
        $r = $this->report;
        $fill = fn (string $range, string $color) => $s->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setRGB($color);
        $font = fn (string $range, float $size, string $color, bool $bold = false) => $s->getStyle($range)->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB($color);
        $align = fn (string $range, string $side) => $s->getStyle($range)->getAlignment()->setHorizontal($side);
        // Kullanıcının yazdığı metin formül olarak çalışmasın
        $text = fn (string $cell, ?string $value) => $s->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);

        $s->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $s->getParent()->getProperties()->setCreator('Mehmet Çelebi Turizm')->setTitle("{$this->vehicle->plate} Yakıt Raporu");
        $s->setShowGridlines(false);
        foreach (['A' => 14, 'B' => 36, 'C' => 12, 'D' => 12, 'E' => 12, 'F' => 14, 'G' => 14, 'H' => 14, 'I' => 17] as $column => $width) {
            $s->getColumnDimension($column)->setWidth($width);
        }

        // Üst bant: logo, başlık, araç
        foreach ([1 => 26, 2 => 24, 3 => 20, 4 => 10, 5 => 10] as $row => $height) {
            $s->getRowDimension($row)->setRowHeight($height);
        }
        $fill('A1:I3', self::NAVY);
        $fill('A4:I4', self::BLUE);
        $s->getRowDimension(4)->setRowHeight(4);
        $logo = new Drawing();
        $logo->setName('Mehmet Çelebi Turizm')->setPath(resource_path('brand/logo-white.png'))->setHeight(66)->setCoordinates('A1')->setOffsetX(10)->setOffsetY(13)->setWorksheet($s);
        $car = implode(' · ', array_filter([trim("{$this->vehicle->brand} {$this->vehicle->model}"), $this->vehicle->model_year ? "{$this->vehicle->model_year} model" : null]));
        foreach ([1 => ['YAKIT RAPORU', 11, 'A9CBF2'], 2 => [$this->vehicle->plate, 18, 'FFFFFF'], 3 => [implode(' · ', array_filter([$car, $r['period']])), 11, 'DCEAFB']] as $row => [$value, $size, $color]) {
            $s->mergeCells("D{$row}:I{$row}");
            $text("D{$row}", $value);
            $font("D{$row}", $size, $color, $row < 3);
            $align("D{$row}", 'right');
            $s->getStyle("D{$row}")->getAlignment()->setVertical($row === 1 ? 'bottom' : 'center')->setIndent(1);
        }

        // Özet kutuları
        $low = VehicleFuels::isLow($r['average'], $r['limit']);
        $boxes = [
            ['A', 'B', 'TOPLAM GİDER', $r['cost'], '#,##0.00" ₺"'],
            ['C', 'D', 'ALINAN YAKIT', $r['liters'], '#,##0.00" L"'],
            ['E', 'F', 'YAPILAN YOL', $r['distance'], '#,##0" km"'],
            ['G', 'H', '1 LİTREYLE GİDİLEN', $r['average'] ? round($r['average'], 2) : '–', '0.00" km"'],
            ['I', 'I', 'ALIM SAYISI', $r['count'], '0'],
        ];
        $s->getRowDimension(6)->setRowHeight(20);
        $s->getRowDimension(7)->setRowHeight(28);
        foreach ($boxes as $i => [$from, $to, $label, $value, $format]) {
            foreach ([6 => $label, 7 => $value] as $row => $content) {
                if ($from !== $to) {
                    $s->mergeCells("{$from}{$row}:{$to}{$row}");
                }
                $s->setCellValue("{$from}{$row}", $content);
            }
            $bad = $i === 3 && $low;
            $fill("{$from}6:{$to}7", $bad ? 'FDECEC' : self::SOFT);
            $font("{$from}6", 9, $bad ? self::RED : self::MUTED, true);
            $font("{$from}7", 16, $bad ? self::RED : self::NAVY, true);
            $s->getStyle("{$from}7")->getNumberFormat()->setFormatCode($format);
            $s->getStyle("{$from}6:{$to}7")->getAlignment()->setHorizontal('center')->setVertical('center');
            $s->getStyle("{$from}6:{$to}7")->getBorders()->getOutline()->setBorderStyle('medium')->getColor()->setRGB('FFFFFF');
        }
        $s->mergeCells('A8:I8');
        $s->setCellValue('A8', $r['limit'] ? 'Bu araç için sınır: 1 litreyle en az ' . number_format($r['limit'], 2, ',', '.') . ' km. Altında kalan alımlar kırmızı yazılır.' : 'Bu araç için tüketim sınırı girilmemiş.');
        $font('A8', 9.5, self::MUTED);
        $s->getRowDimension(8)->setRowHeight(22);
        $s->getStyle('A8')->getAlignment()->setVertical('center');

        // Alımlar
        $head = 9;
        $this->tableHead($s, $head, ['Tarih', 'İstasyon', 'Yakıt', 'Litre', 'Litre fiyatı', 'Km', 'Yapılan yol', 'Km / litre', 'Tutar']);
        $row = $head;
        foreach ($r['rows'] as $fuel) {
            $row++;
            if ($fuel->date) {
                $s->setCellValue("A{$row}", Date::PHPToExcel($fuel->date->format('Y-m-d')));
            }
            $text("B{$row}", $fuel->place ?: '–');
            $text("C{$row}", $fuel->fuel_type ?: 'Dizel');
            $s->fromArray([[(float) $fuel->liters, (float) $fuel->price_per_liter, $fuel->km ? (int) $fuel->km : null, $fuel->km_difference, $fuel->km_per_liter ? round($fuel->km_per_liter, 2) : null, (float) $fuel->total_cost]], null, "D{$row}", true);
            if (($row - $head) % 2 === 0) {
                $fill("A{$row}:I{$row}", 'F6F9FD');
            }
            if ($fuel->is_low) {
                $fill("H{$row}", 'FDECEC');
                $font("H{$row}", 11, self::RED, true);
            }
        }
        $last = max($row, $head + 1);
        if ($row === $head) {
            $s->mergeCells("A{$last}:I{$last}");
            $s->setCellValue("A{$last}", 'Bu döneme ait yakıt alımı yok.');
            $align("A{$last}", 'center');
        } else {
            $s->setAutoFilter("A{$head}:I{$last}");
        }
        $this->tableBody($s, $head + 1, $last);
        foreach (['A' => 'dd.mm.yyyy', 'D' => '#,##0.00', 'E' => '#,##0.00" ₺"', 'F' => '#,##0', 'G' => '#,##0', 'H' => '0.00', 'I' => '#,##0.00" ₺"'] as $column => $format) {
            $s->getStyle("{$column}" . ($head + 1) . ":{$column}{$last}")->getNumberFormat()->setFormatCode($format);
        }
        $align('A' . ($head + 1) . ":A{$last}", $row === $head ? 'center' : 'left');
        $s->getStyle('I' . ($head + 1) . ":I{$last}")->getFont()->setBold(true);

        $total = $last + 1;
        $s->setCellValue("A{$total}", 'TOPLAM');
        foreach (['D' => '#,##0.00', 'G' => '#,##0', 'I' => '#,##0.00" ₺"'] as $column => $format) {
            $s->setCellValue("{$column}{$total}", '=SUBTOTAL(9,' . $column . ($head + 1) . ":{$column}{$last})");
            $s->getStyle("{$column}{$total}")->getNumberFormat()->setFormatCode($format);
        }
        $s->setCellValue("H{$total}", $r['average'] ? round($r['average'], 2) : null);
        $s->getStyle("H{$total}")->getNumberFormat()->setFormatCode('0.00');
        $this->tableTotal($s, $total);

        // Aylara göre (birden çok ay varsa)
        $end = $total;
        if ($r['shown_months']->count() > 1) {
            $start = $total + 2;
            $s->setCellValue("A{$start}", 'Aylara göre');
            $font("A{$start}", 13, self::NAVY, true);
            $s->getRowDimension($start)->setRowHeight(24);
            $this->tableHead($s, $start + 1, ['Ay', '', 'Alım', 'Litre', '', '', 'Yapılan yol', 'Km / litre', 'Tutar']);
            $end = $start + 1;
            foreach ($r['shown_months'] as $month => $sum) {
                $end++;
                $s->setCellValue("A{$end}", VehicleFuels::monthName($month));
                $s->fromArray([[$sum['count'], $sum['liters'], null, null, $sum['distance'] ?: null, $sum['average'] ? round($sum['average'], 2) : null, $sum['cost']]], null, "C{$end}", true);
                if (VehicleFuels::isLow($sum['average'], $r['limit'])) {
                    $fill("H{$end}", 'FDECEC');
                    $font("H{$end}", 11, self::RED, true);
                }
            }
            $this->tableBody($s, $start + 2, $end);
            foreach (['C' => '0', 'D' => '#,##0.00', 'G' => '#,##0', 'H' => '0.00', 'I' => '#,##0.00" ₺"'] as $column => $format) {
                $s->getStyle("{$column}" . ($start + 2) . ":{$column}{$end}")->getNumberFormat()->setFormatCode($format);
            }
            $align('C' . ($start + 2) . ":C{$end}", 'right');
        }

        $s->freezePane('A' . ($head + 1));
        $s->setSelectedCell('A' . ($head + 1));
        $s->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd($head, $head)->setPrintArea("A1:I{$end}")->setHorizontalCentered(true);
        $s->getPageMargins()->setTop(0.4)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        // &8'den sonraki boşluk şart: yoksa tarihin ilk rakamları yazı boyutu sayılır
        $s->getHeaderFooter()->setOddFooter('&L&8Mehmet Çelebi Turizm · www.mehmetcelebiturizm.com&C&8 ' . now()->format('d.m.Y H:i') . '&R&8Sayfa &P / &N');
    }

    private function tableHead(Worksheet $s, int $row, array $labels): void
    {
        $s->fromArray([$labels], null, "A{$row}");
        $style = $s->getStyle("A{$row}:I{$row}");
        $style->getFill()->setFillType('solid')->getStartColor()->setRGB(self::BLUE);
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getAlignment()->setVertical('center')->setHorizontal('right');
        $s->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal('left');
        if ($labels[2] !== 'Alım') {
            $s->getStyle("C{$row}")->getAlignment()->setHorizontal('left');
        }
        $s->getRowDimension($row)->setRowHeight(24);
    }

    private function tableBody(Worksheet $s, int $from, int $to): void
    {
        $style = $s->getStyle("A{$from}:I{$to}");
        $style->getAlignment()->setVertical('center');
        $style->getBorders()->getHorizontal()->setBorderStyle('thin')->getColor()->setRGB(self::LINE);
        $style->getBorders()->getBottom()->setBorderStyle('thin')->getColor()->setRGB(self::LINE);
        for ($row = $from; $row <= $to; $row++) {
            $s->getRowDimension($row)->setRowHeight(20);
        }
    }

    private function tableTotal(Worksheet $s, int $row): void
    {
        $style = $s->getStyle("A{$row}:I{$row}");
        $style->getFill()->setFillType('solid')->getStartColor()->setRGB(self::SOFT);
        $style->getFont()->setBold(true)->getColor()->setRGB(self::INK);
        $style->getAlignment()->setVertical('center');
        $style->getBorders()->getTop()->setBorderStyle('medium')->getColor()->setRGB(self::BLUE);
        $s->getRowDimension($row)->setRowHeight(24);
    }
}
