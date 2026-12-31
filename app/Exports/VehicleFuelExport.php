<?php

namespace App\Exports;

use App\Exports\Concerns\CompanySheet;
use App\Models\Fleet\Vehicle;
use App\Services\VehicleFuels;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Kurumsal şablonlu araç yakıt raporu. Sayılar ve tarihler gerçek Excel değeridir, toplam satırı süzgece uyar. */
class VehicleFuelExport implements WithEvents, WithTitle
{
    use CompanySheet;

    public function __construct(private Vehicle $vehicle, private array $report)
    {
    }

    public function title(): string
    {
        return 'Yakıt Raporu';
    }

    protected function build(): void
    {
        [$s, $r] = [$this->s, $this->report];
        $money = '#,##0.00" ₺"';
        $this->start("{$this->vehicle->plate} Yakıt Raporu", ['A' => 14, 'B' => 36, 'C' => 12, 'D' => 12, 'E' => 12, 'F' => 14, 'G' => 14, 'H' => 14, 'I' => 17]);
        $this->band('YAKIT RAPORU', $this->vehicle->plate, implode(' · ', array_filter([trim("{$this->vehicle->brand} {$this->vehicle->model}"), $this->vehicle->model_year ? "{$this->vehicle->model_year} model" : null, $r['period']])));
        $this->boxes([
            ['A', 'B', 'TOPLAM GİDER', $r['cost'], $money],
            ['C', 'D', 'ALINAN YAKIT', $r['liters'], '#,##0.00" L"'],
            ['E', 'F', 'YAPILAN YOL', $r['distance'], '#,##0" km"'],
            ['G', 'H', '1 LİTREYLE GİDİLEN', $r['average'] ? round($r['average'], 2) : '–', '0.00" km"', VehicleFuels::isLow($r['average'], $r['limit'])],
            ['I', 'I', 'ALIM SAYISI', $r['count'], '0'],
        ], $r['limit'] ? 'Bu araç için sınır: 1 litreyle en az ' . number_format($r['limit'], 2, ',', '.') . ' km. Altında kalan alımlar kırmızı yazılır.' : 'Bu araç için tüketim sınırı girilmemiş.');

        $head = 9;
        $this->tableHead($head, ['Tarih', 'İstasyon', 'Yakıt', 'Litre', 'Litre fiyatı', 'Km', 'Yapılan yol', 'Km / litre', 'Tutar'], ['A', 'B', 'C']);
        $last = max($head + 1, $head + $r['rows']->count());
        $this->tableBody($head + 1, $last, ['A', 'B', 'C'], ['A' => 'dd.mm.yyyy', 'D' => '#,##0.00', 'E' => $money, 'F' => '#,##0', 'G' => '#,##0', 'H' => '0.00', 'I' => $money]);
        $s->getStyle('I' . ($head + 1) . ":I{$last}")->getFont()->setBold(true);
        foreach ($r['rows'] as $i => $fuel) {
            $row = $head + 1 + $i;
            if ($i % 2) {
                $this->fill("A{$row}:I{$row}", 'F6F9FD');
            }
            if ($fuel->date) {
                $s->setCellValue("A{$row}", Date::PHPToExcel($fuel->date->format('Y-m-d')));
            }
            $this->text("B{$row}", $fuel->place ?: '–');
            $this->text("C{$row}", $fuel->fuel_type ?: 'Dizel');
            $s->fromArray([[(float) $fuel->liters, (float) $fuel->price_per_liter, $fuel->km ? (int) $fuel->km : null, $fuel->km_difference, $fuel->km_per_liter ? round($fuel->km_per_liter, 2) : null, (float) $fuel->total_cost]], null, "D{$row}", true);
            if ($fuel->is_low) {
                $this->red("H{$row}");
            }
        }
        $r['count'] ? $s->setAutoFilter("A{$head}:I{$last}") : $this->emptyRow($last, 'Bu döneme ait yakıt alımı yok.');

        $end = $last + 1;
        $this->tableTotal($end, $head + 1, ['D' => '#,##0.00', 'G' => '#,##0', 'I' => $money]);
        $s->setCellValue("H{$end}", $r['average'] ? round($r['average'], 2) : null);
        $this->format("H{$end}", '0.00');

        // Aylara göre (birden çok ay varsa)
        if ($r['shown_months']->count() > 1) {
            $title = $end + 2;
            $s->setCellValue("A{$title}", 'Aylara göre');
            $this->font("A{$title}", 13, self::NAVY, true);
            $s->getRowDimension($title)->setRowHeight(24);
            $this->tableHead($title + 1, ['Ay', '', 'Alım', 'Litre', '', '', 'Yapılan yol', 'Km / litre', 'Tutar'], ['A']);
            $end = $title + 1 + $r['shown_months']->count();
            $this->tableBody($title + 2, $end, ['A'], ['C' => '0', 'D' => '#,##0.00', 'G' => '#,##0', 'H' => '0.00', 'I' => $money]);
            $row = $title + 1;
            foreach ($r['shown_months'] as $month => $sum) {
                $row++;
                $s->setCellValue("A{$row}", VehicleFuels::monthName($month));
                $s->fromArray([[$sum['count'], $sum['liters'], null, null, $sum['distance'] ?: null, $sum['average'] ? round($sum['average'], 2) : null, $sum['cost']]], null, "C{$row}", true);
                if (VehicleFuels::isLow($sum['average'], $r['limit'])) {
                    $this->red("H{$row}");
                }
            }
        }
        $this->finish($head, $end);
    }
}
