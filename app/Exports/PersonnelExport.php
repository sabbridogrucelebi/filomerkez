<?php

namespace App\Exports;

use App\Models\Fleet\Driver;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithPreCalculateFormulas;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class PersonnelExport extends DefaultValueBinder implements FromQuery, WithColumnWidths, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithPreCalculateFormulas, WithTitle
{
    public function __construct(private readonly int $companyId) {}

    public function query(): Builder
    {
        return Driver::query()
            ->select('full_name', 'phone', 'birth_date')
            ->where('company_id', $this->companyId)
            ->where('approval_status', '!=', 'pending')
            ->orderBy('full_name')->orderBy('id');
    }

    public function title(): string
    {
        return 'Personeller';
    }

    public function headings(): array
    {
        return [
            ['Mehmet Çelebi Turizm | Personel Listesi'],
            ['Ad Soyad', 'Telefon', 'Doğum Tarihi', 'Güncel Yaş'],
        ];
    }

    public function map($driver): array
    {
        $birthDate = $driver->birth_date;

        return [
            $driver->full_name,
            $driver->phone,
            $birthDate && $birthDate->year >= 1900 ? Date::dateTimeToExcel($birthDate) : null,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnWidths(): array
    {
        return ['A' => 38, 'B' => 24, 'C' => 21, 'D' => 17];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $last = $sheet->getHighestDataRow();
            $sheet->setShowGridlines(false);
            $sheet->getDefaultRowDimension()->setRowHeight(21);
            $sheet->mergeCells('A1:D1');
            $sheet->getRowDimension(1)->setRowHeight(32);
            $sheet->getRowDimension(2)->setRowHeight(25);
            $sheet->getStyle('A1:D2')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334E68']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle('A1')->getFont()->setSize(16);
            $sheet->getStyle('A1:D1')->getFill()->getStartColor()->setRGB('172B4D');
            if ($last >= 3) {
                $sheet->getStyle("A3:D{$last}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle("A3:B{$last}")->getAlignment()->setIndent(1)->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C3:D{$last}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C3:C{$last}")->getNumberFormat()->setFormatCode('dd.mm.yyyy');
            }
            for ($row = 3; $row <= $last; $row++) {
                $date = "C{$row}";
                $sheet->setCellValueExplicit("D{$row}", "=IF(OR({$date}=\"\",{$date}>TODAY()),\"\",DATEDIF({$date},TODAY(),\"Y\"))", DataType::TYPE_FORMULA);
                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EFF4F8');
                }
            }
            $sheet->freezePane('A3');
            $sheet->setAutoFilter("A2:D{$last}");
            $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)
                ->setRowsToRepeatAtTopByStartAndEnd(1, 2);
        }];
    }
}
