<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Models\InsurerAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class InsurerPortfolio
{
    private const TYPES = [
        'Ruhsat' => ['ruhsat', 'arac ruhsati'],
        'Trafik sigortası' => ['sigorta', 'sigorta policesi', 'trafik sigortasi', 'trafik sigortasi policesi', 'zorunlu trafik sigortasi'],
        'Kasko' => ['kasko', 'kasko policesi'],
        'İMM poliçesi' => ['imm', 'imm policesi'],
    ];

    private function category(Document $document): ?string
    {
        $type = Str::lower(trim(Str::ascii($document->document_type ?? '', 'tr')));
        foreach (self::TYPES as $label => $aliases) {
            if (in_array($type, $aliases, true)) {
                return $label;
            }
        }
        return null;
    }

    public function dashboard(InsurerAccount $user): array
    {
        $today = Carbon::today('Europe/Istanbul');
        $vehicles = $user->vehicles()->orderBy('plate')
            ->with(['documents' => fn ($query) => $query->where('company_id', $user->company_id)->orderByDesc('id')])
            ->get([
                'id', 'plate', 'brand', 'model', 'model_year',
                'chassis_no', 'license_serial_no', 'license_owner', 'owner_tax_or_tc_no',
                'is_active', 'insurance_end_date', 'kasko_end_date',
            ]);
        $fleet = [];
        $alerts = [];
        $stats = ['total' => 0, 'expired' => 0, 'week' => 0, 'month' => 0, 'healthy' => 0, 'missing' => 0];

        foreach ($vehicles as $vehicle) {
            $groups = $vehicle->documents->groupBy(fn ($doc) => $this->category($doc));
            $cards = [];
            $worstBucket = null;
            $hasMissing = false;

            foreach (array_keys(self::TYPES) as $label) {
                $card = $this->card($vehicle, $label, $groups->get($label, collect()), $today);
                $cards[] = $card;
                if ($card['bucket']) {
                    $alerts[] = ['vehicle_id' => $vehicle->id, 'plate' => $vehicle->plate, 'label' => $label,
                        'days' => $card['days'], 'bucket' => $card['bucket'], 'status' => $card['status'],
                        'end' => $card['end']];
                    $rank = match ($card['bucket']) { 'expired' => 1, 'today', 'week' => 2, 'month' => 3, default => 4 };
                    $worstRank = match ($worstBucket) { 'expired' => 1, 'today', 'week' => 2, 'month' => 3, default => 9 };
                    if ($rank < $worstRank) {
                        $worstBucket = $card['bucket'] === 'today' ? 'week' : $card['bucket'];
                    }
                }
                if (empty($card['files']) || !collect($card['files'])->contains('has_file', true)) {
                    $hasMissing = true;
                }
            }

            $stats['total']++;
            if ($worstBucket === 'expired') {
                $stats['expired']++;
            } elseif ($worstBucket === 'week') {
                $stats['week']++;
            } elseif ($worstBucket === 'month') {
                $stats['month']++;
            } else {
                $stats['healthy']++;
            }
            if ($hasMissing) {
                $stats['missing']++;
            }

            $fleet[] = [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate,
                'brand_model' => trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')) ?: '-',
                'model_year' => $vehicle->model_year,
                'chassis_no' => $vehicle->chassis_no,
                'license_serial_no' => $vehicle->license_serial_no,
                'license_owner' => $vehicle->license_owner,
                'owner_tax_or_tc_no' => $vehicle->owner_tax_or_tc_no,
                'active' => (bool) $vehicle->is_active,
                'worst_bucket' => $worstBucket ?? 'healthy',
                'has_missing' => $hasMissing,
                'cards' => $cards,
            ];
        }
        usort($alerts, fn ($a, $b) => [$a['days'], $a['plate']] <=> [$b['days'], $b['plate']]);

        return [
            'insurer' => $user,
            'companyName' => $user->company?->name ?? 'Mehmet Çelebi Turizm',
            'vehicles' => $fleet,
            'alerts' => $alerts,
            'stats' => $stats,
            'todayLabel' => $today->format('d.m.Y'),
        ];
    }

    private function card(Vehicle $vehicle, string $label, Collection $docs, Carbon $today): array
    {
        $date = $today->toDateString();
        $started = $docs->filter(fn ($doc) => !$doc->start_date || $doc->start_date->toDateString() <= $date);
        $future = $docs->filter(fn ($doc) => $doc->start_date && $doc->start_date->toDateString() > $date)
            ->sortBy('start_date')->first();
        // Uploading next year's policy can automatically archive the current year's file.
        $current = $started->first(fn ($doc) => !$doc->archived_at)
            ?? $started->first(fn ($doc) => $doc->end_date && $doc->end_date->toDateString() >= $date)
            ?? $started->sortByDesc('end_date')->first();
        $end = $current?->end_date;
        if (!$current && !$future) {
            $end = match ($label) {
                'Trafik sigortası' => $vehicle->insurance_end_date,
                'Kasko' => $vehicle->kasko_end_date,
                default => null,
            };
        }
        $days = $end ? (int) $today->diffInDays(Carbon::parse($end->toDateString(), $today->timezone), false) : null;
        $bucket = null;
        if ($label === 'Ruhsat') {
            $status = $docs->contains(fn ($doc) => (bool) $doc->file_path) ? 'Ruhsat yüklü' : 'Ruhsat dosyası eksik';
        } elseif ($days === null) {
            $status = $current ? 'Bitiş tarihi girilmemiş' : ($future ? 'Gelecek dönem' : 'Belge eksik');
        } else {
            [$status, $bucket] = match (true) {
                $days < 0 => [abs($days).' gün geçti', 'expired'],
                $days === 0 => ['Bugün bitiyor', 'today'],
                $days <= 7 => ["$days gün kaldı", 'week'],
                $days <= 30 => ["$days gün kaldı", 'month'],
                default => ["$days gün kaldı", null],
            };
        }
        $renewal = null;
        if ($future && $end && $label !== 'Ruhsat') {
            $gap = (int) $end->diffInDays($future->start_date, false) - 1;
            $renewal = $gap > 0 ? "Dönemler arasında $gap gün boşluk var" : 'Yenileme hazır';
            if ($gap <= 0) {
                $bucket = null;
            }
        }
        $files = $docs->map(fn ($doc) => [
            'id' => $doc->id, 'name' => $doc->document_name ?: $label, 'has_file' => (bool) $doc->file_path,
            'start' => $doc->start_date?->format('d.m.Y'), 'end' => $doc->end_date?->format('d.m.Y'),
            'period' => $doc->is($current) ? 'Güncel kayıt' : ($doc->start_date && $doc->start_date->toDateString() > $date ? 'Gelecek dönem' : 'Önceki kayıt'),
        ])->values()->all();

        return compact('label', 'days', 'bucket', 'status', 'renewal', 'files') + ['end' => $end?->format('d.m.Y')];
    }

    public function file(InsurerAccount $user, int $vehicleId, int $documentId, bool $download)
    {
        $vehicle = $user->vehicles()->findOrFail($vehicleId);
        $doc = $vehicle->documents()->where('company_id', $user->company_id)->findOrFail($documentId);
        abort_unless($this->category($doc) && $doc->file_path, 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($doc->file_path), 404);
        $mime = $disk->mimeType($doc->file_path);
        $extension = match ($mime) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
            default => null,
        };
        abort_unless($extension, 415, 'PDF veya fotoğraf biçimi gerekli.');
        $filename = Str::slug($vehicle->plate.'-'.$doc->document_name).'.'.$extension;
        $response = response()->file($disk->path($doc->file_path), [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
        return $response->setContentDisposition($download ? 'attachment' : 'inline', $filename);
    }
}
