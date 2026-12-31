<?php

namespace App\Exports;

use App\Exports\Concerns\CompanySheet;
use App\Models\Fleet\Vehicle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Kurumsal şablonlu araç bakım raporu */
class VehicleCareExport implements WithEvents, WithTitle
{
    use CompanySheet;

    public function __construct(private Vehicle $vehicle, private array $report)
    {
    }

    public function title(): string
    {
        return 'Bakım Raporu';
    }

    protected function build(): void
    {
        [$s, $r] = [$this->s, $this->report];
        $money = '#,##0.00" ₺"';
        $this->start("{$this->vehicle->plate} Bakım Raporu", ['A' => 13, 'B' => 34, 'C' => 18, 'D' => 13, 'E' => 24, 'F' => 20, 'G' => 38, 'H' => 17]);
        $this->band('BAKIM RAPORU', $this->vehicle->plate, implode(' · ', array_filter([trim("{$this->vehicle->brand} {$this->vehicle->model}"), $this->vehicle->model_year ? "{$this->vehicle->model_year} model" : null, $r['period']])));
        $rest = fn (array $c) => $c['remaining'] === null ? '–' : number_format(abs($c['remaining']), 0, ',', '.') . ($c['remaining'] < 0 ? ' km geçti' : ' km kaldı');
        $this->boxes([
            ['A', 'B', 'YAĞ DEĞİŞİMİ', $rest($r['status']['oil']), '@', $r['status']['oil']['tone'] === 'is-bad'],
            ['C', 'D', 'ALT YAĞLAMA', $rest($r['status']['lube']), '@', $r['status']['lube']['tone'] === 'is-bad'],
            ['E', 'F', 'GÜNCEL KM', $r['current_km'] ?: '–', '#,##0" km"'],
            ['G', 'G', 'TOPLAM TUTAR', $r['cost'], $money],
            ['H', 'H', 'BAKIM SAYISI', $r['count'], '0'],
        ], 'Sonraki bakım, her türün en son yapılan kaydında yazar. Zamanı geçenler kırmızıdır.');

        $head = 9;
        $left = ['A', 'B', 'C', 'E', 'F', 'G'];
        $this->tableHead($head, ['Tarih', 'Yapılan işlem', 'Tür', 'Km', 'Servis', 'Sonraki bakım', 'Açıklama', 'Tutar'], $left);
        $last = max($head + 1, $head + $r['count']);
        $this->tableBody($head + 1, $last, $left, ['A' => 'dd.mm.yyyy', 'D' => '#,##0', 'H' => $money], false);
        $s->getStyle('B' . ($head + 1) . ":G{$last}")->getAlignment()->setWrapText(true);
        // Km sağa, servis sola yaslı: aralarında boşluk kalsın
        $s->getStyle("E{$head}:E{$last}")->getAlignment()->setIndent(1);
        $s->getStyle('H' . ($head + 1) . ":H{$last}")->getFont()->setBold(true);
        foreach ($r['rows'] as $i => $care) {
            $row = $head + 1 + $i;
            if ($i % 2) {
                $this->fill("A{$row}:H{$row}", 'F6F9FD');
            }
            if ($care->service_date) {
                $s->setCellValue("A{$row}", Date::PHPToExcel($care->service_date->format('Y-m-d')));
            }
            $next = implode(' / ', array_filter([$care->next_km ? number_format($care->next_km, 0, ',', '.') . ' km' : null, $care->next_date?->format('d.m.Y')]));
            foreach (['B' => $care->title ?: $care->kind_name, 'C' => $care->kind_name, 'E' => $care->service_name, 'F' => $next, 'G' => $care->description] as $column => $value) {
                $this->text("{$column}{$row}", $value);
            }
            $s->setCellValue("D{$row}", $care->km ?: null);
            $s->setCellValue("H{$row}", (float) $care->amount);
            // Uzun metin sığsın: satır yüksekliği en uzun hücreye göre
            $lines = max(1, ceil(mb_strlen((string) $care->title) / 32), ceil(mb_strlen((string) $care->description) / 36), ceil(mb_strlen((string) $care->service_name) / 22), substr_count((string) $care->description, "\n") + 1);
            $s->getRowDimension($row)->setRowHeight(min(400, 6 + 15 * $lines));
            if ($care->is_late) {
                $this->red("F{$row}");
            }
        }
        $r['count'] ? $s->setAutoFilter("A{$head}:H{$last}") : $this->emptyRow($last, 'Bu süzgece uyan bakım kaydı yok.');
        $this->tableTotal($last + 1, $head + 1, ['H' => $money]);
        $this->finish($head, $last + 1);
    }
}
