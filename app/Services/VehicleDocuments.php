<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Fleet\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Araç belgelerinin web ve mobilde ortak kuralları.
 * Süresi dolan belge, yerine yenisi yüklenene kadar güncel listede (uyarısıyla) kalır;
 * yenisi yüklenince arşive geçer. Arşivden hiçbir belge ya da dosya kendiliğinden silinmez.
 */
class VehicleDocuments
{
    /** Tür => [hazır belge adı, düzenleyen kurum, bitiş tarihi zorunlu mu, simge]; sıra önem sırasıdır. */
    public const TYPES = [
        'Ruhsat' => ['RUHSAT BELGESİ', '', false, 'file-folder'],
        'Sigorta' => ['SİGORTA POLİÇESİ', '', true, 'shield'],
        'Muayene' => ['MUAYENE RAPORU', 'TÜVTÜRK', true, 'magnifying-glass-tilted-right'],
        'Egzoz' => ['EGZOZ MUAYENE RAPORU', 'ÇEV.ŞEH.BAKANLIĞI', true, 'factory'],
        'Koltuk Sigortası' => ['KOLTUK SİGORTASI', '', true, 'seat'],
        'Güzergah Belgesi' => ['GÜZERGAH BELGESİ', '', false, 'file-folder'],
        'Kasko' => ['KASKO POLİÇESİ', '', true, 'briefcase'],
        'İMM Poliçesi' => ['İMM POLİÇESİ', '', true, 'page-with-curl'],
        'Vergi / Harç' => ['', '', false, 'file-folder'],
        'Diğer' => ['', '', false, 'file-folder'],
    ];

    private const ALIASES = ['Muayene Raporu' => 'Muayene', 'Sigorta Poliçesi' => 'Sigorta', 'İMM POLİÇESİ' => 'İMM Poliçesi'];

    public static function type(?string $type): string
    {
        return self::ALIASES[$type] ?? (string) $type;
    }

    /** @return array<string, mixed> */
    public static function rules(?string $type): array
    {
        $tracked = self::TYPES[self::type($type)][2] ?? false;

        return [
            'document_type' => ['required', 'string', 'max:100'],
            'document_name' => ['required', 'string', 'max:255'],
            'issuer_name' => ['nullable', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => [Rule::requiredIf($tracked), 'nullable', 'date', 'after_or_equal:start_date'],
            'replaces_id' => ['nullable', 'integer'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public const MESSAGES = [
        'document_type.required' => 'Belge türünü seçin.',
        'document_name.required' => 'Belge adı zorunludur.',
        'end_date.required' => 'Bu belge türünde bitiş tarihi zorunludur.',
        'end_date.after_or_equal' => 'Bitiş, başlangıçtan önce olamaz.',
        'file.mimes' => 'PDF, fotoğraf, Word veya Excel dosyası seçin.',
        'file.max' => 'Dosya 20 MB’tan büyük olamaz.',
        'file.uploaded' => 'Dosya yüklenemedi; boyutu çok büyük olabilir.',
    ];

    /** @return array{0: Collection, 1: Collection} güncel ve arşiv belgeler */
    public static function split(Collection $documents): array
    {
        [$archived, $active] = $documents->partition(fn (Document $doc) => $doc->archived_at
            || ($doc->isExpired() && $documents->contains(fn (Document $other) => self::follows($other, $doc))));
        $order = array_flip(array_keys(self::TYPES));
        $rank = fn (Document $doc) => $order[self::type($doc->document_type)] ?? 99;

        return [
            $active->sortBy([fn ($a, $b) => [$rank($a), $a->end_date?->timestamp ?? PHP_INT_MAX, -$a->id] <=> [$rank($b), $b->end_date?->timestamp ?? PHP_INT_MAX, -$b->id]])->values(),
            $archived->sortBy([fn ($a, $b) => [-self::year($a), $rank($a), -($a->end_date?->timestamp ?? 0)] <=> [-self::year($b), $rank($b), -($b->end_date?->timestamp ?? 0)]])->values(),
        ];
    }

    public static function year(Document $doc): int
    {
        return (int) ($doc->end_date ?? $doc->archived_at ?? $doc->created_at ?? now())->format('Y');
    }

    public static function store(Vehicle $vehicle, array $data, ?UploadedFile $file): Document
    {
        $replaces = $data['replaces_id'] ?? null;
        if ($replaces && !$vehicle->documents()->whereKey($replaces)->exists()) {
            throw ValidationException::withMessages(['replaces_id' => 'Yenilenmek istenen belge bu araca ait değil.']);
        }

        return DB::transaction(function () use ($vehicle, $data, $file, $replaces) {
            $doc = $vehicle->documents()->create(self::fields($data, $file) + ['company_id' => $vehicle->company_id]);
            $vehicle->documents()->whereNull('archived_at')->whereKeyNot($doc->id)->get()
                ->filter(fn (Document $old) => $old->isExpired() && ((int) $replaces === $old->id || self::follows($doc, $old)))
                ->each(fn (Document $old) => $old->update(['archived_at' => now()]));

            return $doc;
        });
    }

    /** Yeni dosya seçilirse eskisi diskte kalır; yüklenmiş dosya silinmez. */
    public static function update(Document $doc, array $data, ?UploadedFile $file): void
    {
        $doc->update(self::fields($data, $file));
    }

    public static function hasFile(Document $doc): bool
    {
        return $doc->file_path && Storage::disk('public')->exists($doc->file_path);
    }

    /** pdf | image | other */
    public static function kind(Document $doc): string
    {
        return match (strtolower(pathinfo((string) $doc->file_path, PATHINFO_EXTENSION))) {
            'pdf' => 'pdf',
            'jpg', 'jpeg', 'png', 'webp' => 'image',
            default => 'other',
        };
    }

    /** "42 C 0015 - MUAYENE RAPORU.pdf" */
    public static function fileName(Vehicle $vehicle, Document $doc): string
    {
        $base = preg_replace('/[\\\\\/:*?"<>|%\x00-\x1F]+/u', ' ', "{$vehicle->plate} - ".($doc->document_name ?: $doc->document_type));

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $base)), 150, '').'.'.strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION));
    }

    private static function fields(array $data, ?UploadedFile $file): array
    {
        $fields = [
            'document_type' => $data['document_type'],
            'document_name' => mb_strtoupper(strtr(trim($data['document_name']), ['i' => 'İ', 'ı' => 'I']), 'UTF-8'),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
        if (array_key_exists('issuer_name', $data)) {
            $fields['issuer_name'] = $data['issuer_name'];
        }
        if ($file) {
            $fields['file_path'] = $file->store('vehicle-documents', 'public')
                ?: throw ValidationException::withMessages(['file' => 'Dosya kaydedilemedi, tekrar deneyin.']);
        }

        return $fields;
    }

    /** $new, $old belgesinin yerine geçen aynı türden daha ileri tarihli belge mi? */
    private static function follows(Document $new, Document $old): bool
    {
        if ($new->id === $old->id || $new->archived_at || self::type($new->document_type) !== self::type($old->document_type)) {
            return false;
        }
        // Farklı evraklar birbirini arşivlemesin
        if (in_array(self::type($old->document_type), ['Diğer', 'Vergi / Harç'], true) && $new->document_name !== $old->document_name) {
            return false;
        }

        return !$new->end_date || !$old->end_date || $new->end_date->gt($old->end_date) || ($new->end_date->eq($old->end_date) && $new->id > $old->id);
    }
}
