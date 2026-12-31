<?php

namespace App\Exports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Kurumsal Excel şablonu: logolu üst bant, özet kutuları, tablo biçimleri ve yazdırma ayarı. */
trait CompanySheet
{
    protected const NAVY = '0B3A75';
    protected const BLUE = '0E56A4';
    protected const SOFT = 'EAF2FB';
    protected const LINE = 'DCE5F0';
    protected const INK = '0F1F38';
    protected const MUTED = '5B6B82';
    protected const RED = 'C62828';

    private Worksheet $s;
    /** Tablonun son sütunu */
    private string $end;

    abstract protected function build(): void;

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $this->s = $event->sheet->getDelegate();
            $this->build();
        }];
    }

    /** @param array<string, int|float> $widths */
    protected function start(string $title, array $widths): void
    {
        $this->end = array_key_last($widths);
        $this->s->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $this->s->getParent()->getProperties()->setCreator('Mehmet Çelebi Turizm')->setTitle($title);
        $this->s->setShowGridlines(false);
        foreach ($widths as $column => $width) {
            $this->s->getColumnDimension($column)->setWidth($width);
        }
    }

    protected function fill(string $range, string $color): void
    {
        $this->s->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setRGB($color);
    }

    protected function font(string $range, float $size, string $color, bool $bold = false): void
    {
        $this->s->getStyle($range)->getFont()->setSize($size)->setBold($bold)->getColor()->setRGB($color);
    }

    protected function align(string $range, string $side): void
    {
        $this->s->getStyle($range)->getAlignment()->setHorizontal($side);
    }

    protected function format(string $range, string $code): void
    {
        $this->s->getStyle($range)->getNumberFormat()->setFormatCode($code);
    }

    /** Kullanıcının yazdığı metin formül olarak çalışmasın */
    protected function text(string $cell, ?string $value): void
    {
        $this->s->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
    }

    protected function red(string $cell): void
    {
        $this->fill($cell, 'FDECEC');
        $this->font($cell, 11, self::RED, true);
    }

    /** 1-5. satırlar: logo, rapor adı, başlık, alt başlık */
    protected function band(string $kind, string $title, string $subtitle, string $from = 'D'): void
    {
        foreach ([1 => 26, 2 => 24, 3 => 20, 4 => 4, 5 => 10] as $row => $height) {
            $this->s->getRowDimension($row)->setRowHeight($height);
        }
        $this->fill("A1:{$this->end}3", self::NAVY);
        $this->fill("A4:{$this->end}4", self::BLUE);
        (new Drawing())->setName('Mehmet Çelebi Turizm')->setPath(resource_path('brand/logo-white.png'))->setHeight(66)
            ->setCoordinates('A1')->setOffsetX(10)->setOffsetY(13)->setWorksheet($this->s);
        foreach ([1 => [$kind, 11, 'A9CBF2'], 2 => [$title, 18, 'FFFFFF'], 3 => [$subtitle, 11, 'DCEAFB']] as $row => [$value, $size, $color]) {
            $this->s->mergeCells("{$from}{$row}:{$this->end}{$row}");
            $this->text("{$from}{$row}", $value);
            $this->font("{$from}{$row}", $size, $color, $row < 3);
            $this->s->getStyle("{$from}{$row}")->getAlignment()->setHorizontal('right')->setVertical($row === 1 ? 'bottom' : 'center')->setIndent(1);
        }
    }

    /**
     * 6-8. satırlar: özet kutuları ve not
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: mixed, 4: string, 5?: bool}>  $boxes  [ilk sütun, son sütun, etiket, değer, biçim, kırmızı mı]
     */
    protected function boxes(array $boxes, string $note): void
    {
        $this->s->getRowDimension(6)->setRowHeight(20);
        $this->s->getRowDimension(7)->setRowHeight(28);
        foreach ($boxes as $box) {
            [$from, $to, $label, $value, $format] = $box;
            $bad = $box[5] ?? false;
            foreach ([6 => $label, 7 => $value] as $row => $content) {
                if ($from !== $to) {
                    $this->s->mergeCells("{$from}{$row}:{$to}{$row}");
                }
                is_string($content) ? $this->text("{$from}{$row}", $content) : $this->s->setCellValue("{$from}{$row}", $content);
            }
            $this->fill("{$from}6:{$to}7", $bad ? 'FDECEC' : self::SOFT);
            $this->font("{$from}6", 9, $bad ? self::RED : self::MUTED, true);
            $this->font("{$from}7", 16, $bad ? self::RED : self::NAVY, true);
            $this->format("{$from}7", $format);
            $style = $this->s->getStyle("{$from}6:{$to}7");
            $style->getAlignment()->setHorizontal('center')->setVertical('center');
            $style->getBorders()->getOutline()->setBorderStyle('medium')->getColor()->setRGB('FFFFFF');
        }
        $this->s->mergeCells("A8:{$this->end}8");
        $this->text('A8', $note);
        $this->font('A8', 9.5, self::MUTED);
        $this->s->getRowDimension(8)->setRowHeight(22);
        $this->s->getStyle('A8')->getAlignment()->setVertical('center');
    }

    /** @param list<string> $left Sola yaslı sütunlar; diğerleri sağa yaslanır */
    protected function tableHead(int $row, array $labels, array $left): void
    {
        $this->s->fromArray([$labels], null, "A{$row}");
        $range = "A{$row}:{$this->end}{$row}";
        $this->fill($range, self::BLUE);
        $this->font($range, 11, 'FFFFFF', true);
        $this->s->getStyle($range)->getAlignment()->setVertical('center')->setHorizontal('right');
        foreach ($left as $column) {
            $this->align("{$column}{$row}", 'left');
        }
        $this->s->getRowDimension($row)->setRowHeight(24);
    }

    protected function tableBody(int $from, int $to, array $left, array $formats, bool $fixedHeight = true): void
    {
        $style = $this->s->getStyle("A{$from}:{$this->end}{$to}");
        $style->getAlignment()->setVertical('center')->setHorizontal('right');
        $style->getBorders()->getHorizontal()->setBorderStyle('thin')->getColor()->setRGB(self::LINE);
        $style->getBorders()->getBottom()->setBorderStyle('thin')->getColor()->setRGB(self::LINE);
        foreach ($left as $column) {
            $this->align("{$column}{$from}:{$column}{$to}", 'left');
        }
        foreach ($formats as $column => $format) {
            $this->format("{$column}{$from}:{$column}{$to}", $format);
        }
        for ($row = $from; $fixedHeight && $row <= $to; $row++) {
            $this->s->getRowDimension($row)->setRowHeight(20);
        }
    }

    protected function emptyRow(int $row, string $message): void
    {
        $this->s->mergeCells("A{$row}:{$this->end}{$row}");
        $this->text("A{$row}", $message);
        $this->align("A{$row}", 'center');
    }

    /** @param array<string, string> $sums Toplanacak sütun => biçim; toplam Excel süzgecine uyar */
    protected function tableTotal(int $row, int $from, array $sums): void
    {
        $this->s->setCellValue("A{$row}", 'TOPLAM');
        foreach ($sums as $column => $format) {
            $this->s->setCellValue("{$column}{$row}", "=SUBTOTAL(9,{$column}{$from}:{$column}" . ($row - 1) . ')');
            $this->format("{$column}{$row}", $format);
        }
        $range = "A{$row}:{$this->end}{$row}";
        $this->fill($range, self::SOFT);
        $this->font($range, 11, self::INK, true);
        $style = $this->s->getStyle($range);
        $style->getAlignment()->setVertical('center')->setHorizontal('right');
        $style->getBorders()->getTop()->setBorderStyle('medium')->getColor()->setRGB(self::BLUE);
        $this->align("A{$row}", 'left');
        $this->s->getRowDimension($row)->setRowHeight(24);
    }

    protected function finish(int $head, int $last): void
    {
        $this->s->freezePane('A' . ($head + 1));
        $this->s->setSelectedCell('A' . ($head + 1));
        $this->s->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd($head, $head)->setPrintArea("A1:{$this->end}{$last}")->setHorizontalCentered(true);
        $this->s->getPageMargins()->setTop(0.4)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        // &8'den sonraki boşluk şart: yoksa tarihin ilk rakamları yazı boyutu sayılır
        $this->s->getHeaderFooter()->setOddFooter('&L&8Mehmet Çelebi Turizm · www.mehmetcelebiturizm.com&C&8 ' . now()->format('d.m.Y H:i') . '&R&8Sayfa &P / &N');
    }
}
