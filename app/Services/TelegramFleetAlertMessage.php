<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Models\TelegramAlertBot;
use App\Models\TelegramKaskoNotificationSetting;
use Carbon\Carbon;

final class TelegramFleetAlertMessage
{
    public const MAX_TEMPLATE_LENGTH = 3000;
    private const OLD_IMM_LEAD = 'Aracınızın ihtiyari mali mesuliyet poliçesinin bitişi yaklaşıyor.';
    private const IMM_LEAD = 'Aşağıda aracınızın ihtiyari mali mesuliyet poliçesinin güncel durumu yer alıyor.';

    private const VEHICLE_FIELDS = ['company_name', 'plate', 'brand_model', 'model_year', 'license_serial_no', 'chassis_no', 'license_owner', 'owner_tax_or_tc_no'];

    public static function fields(string $kind): array
    {
        $fields = array_merge(self::VEHICLE_FIELDS, match ($kind) {
            'date' => ['end_date', 'days_left', 'expiry_status'],
            'maintenance' => ['maintenance_type', 'maintenance_status', 'current_km', 'next_service_date'],
            'fuel' => ['fuel_date', 'distance_km', 'liters', 'measured_km_per_liter', 'minimum_km_per_liter'],
        });

        if ($kind === 'date') {
            $fields[] = 'policy_start_line';
        }

        return $fields;
    }

    public static function dateEvent(Carbon $end, int $days, ?Document $policy = null): array
    {
        return [
            'end_date' => $end->format('d.m.Y'),
            'start_date' => $policy?->start_date?->format('d.m.Y'),
            'days_left' => abs($days),
            'expired' => $days < 0,
            'expiry_status' => match (true) {
                $days < 0 => abs($days) . ' gün önce sona erdi',
                $days === 0 => 'Bugün sona eriyor',
                default => "{$days} gün kaldı",
            },
        ];
    }

    public static function defaultTemplate(string $channel): string
    {
        [$heading, $lead, $action] = match ($channel) {
            'imm' => ['☂️ İMM POLİÇESİ YENİLEME UYARISI', self::OLD_IMM_LEAD, 'Teminatın sürmesi için yeni poliçeyi düzenletip sisteme yükleyin.'],
            'insurance' => ['🛡️ TRAFİK SİGORTASI YENİLEME UYARISI', 'Aracınızın zorunlu trafik sigortasının bitişi yaklaşıyor.', 'Poliçenizi zamanında yenileyip sisteme yükleyin.'],
            'inspection' => ['🔍 ARAÇ MUAYENESİ HATIRLATMASI', 'Aracınızın muayene geçerlilik süresi sona ermek üzere.', 'Muayene randevusunu planlayıp yeni belgeyi sisteme yükleyin.'],
            'exhaust' => ['💨 EGZOZ EMİSYON ÖLÇÜMÜ HATIRLATMASI', 'Aracınızın egzoz emisyon ölçümünün geçerlilik süresi sona ermek üzere.', 'Yeni ölçümü planlayıp sonuç belgesini sisteme yükleyin.'],
            'maintenance' => ['🛠️ ARAÇ BAKIM UYARISI', 'Aşağıdaki araç için bakım planını kontrol edin.', 'Servis randevusunu planlayıp tamamlanan bakımı sisteme kaydedin.'],
            'fuel' => ['⛽ YÜKSEK YAKIT TÜKETİMİ UYARISI', 'Son yakıt alımında ölçülen verim, aracın kayıtlı alt sınırının altında kaldı.', 'Yakıt ve kilometre kayıtlarını kontrol edin. Ölçüm doğrulanırsa tüketimi inceleyin.'],
        };

        $details = match (TelegramAlertBot::CHANNELS[$channel]['kind']) {
            'date' => "📅 <b>Geçerlilik sonu:</b> {{end_date}}\n⏳ <b>{{expiry_status}}</b>",
            'maintenance' => "🔧 <b>Bakım türü:</b> {{maintenance_type}}\n📍 <b>Güncel km:</b> {{current_km}}\n🗓️ <b>Planlanan tarih:</b> {{next_service_date}}\n⚠️ <b>{{maintenance_status}}</b>",
            'fuel' => "📅 <b>Yakıt alımı:</b> {{fuel_date}}\n🛣️ <b>Mesafe:</b> {{distance_km}} km · <b>Alım:</b> {{liters}} L\n📉 <b>Ölçülen:</b> {{measured_km_per_liter}} km/L\n🎯 <b>Araç alt sınırı:</b> {{minimum_km_per_liter}} km/L",
        };
        if (TelegramAlertBot::CHANNELS[$channel]['kind'] === 'date') {
            $details = "{{policy_start_line}}\n" . $details;
        }

        return <<<TEXT
<b>{$heading}</b>

Sayın <b>{{company_name}}</b> yetkilisi,
{$lead}

🚘 <b>Plaka:</b> {{plate}}
🏷️ <b>Marka / Model:</b> {{brand_model}} · {{model_year}}
🔢 <b>Seri No:</b> {{license_serial_no}}
🧾 <b>Şase No:</b> {{chassis_no}}
👤 <b>Ruhsat sahibi:</b> {{license_owner}}
🏢 <b>Vergi / T.C. No:</b> {{owner_tax_or_tc_no}}

{$details}

📌 {$action}
<i>Mehmet Çelebi Turizm | Filo Takip</i>
TEXT;
    }

    public function render(TelegramAlertBot $bot, Vehicle $vehicle, array $event): string
    {
        $data = [
            'company_name' => $bot->company?->name ?: 'Mehmet Çelebi Turizm',
            'plate' => $vehicle->plate,
            'brand_model' => trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')),
            'model_year' => $vehicle->model_year,
            'license_serial_no' => $vehicle->license_serial_no,
            'chassis_no' => $vehicle->chassis_no,
            'license_owner' => $vehicle->license_owner,
            'owner_tax_or_tc_no' => $vehicle->owner_tax_or_tc_no,
        ] + $event;

        $values = [];
        foreach (self::fields(TelegramAlertBot::CHANNELS[$bot->channel]['kind']) as $field) {
            $value = $data[$field] ?? null;
            $values['{{' . $field . '}}'] = filled($value) ? e($value) : '—';
        }

        $template = TelegramKaskoNotificationSetting::withCurrentBrand($bot->message_template ?: self::defaultTemplate($bot->channel));
        if ($bot->channel === 'imm') {
            $template = ($event['expired'] ?? false) ? str_replace(self::OLD_IMM_LEAD, self::IMM_LEAD, $template)
                : str_replace(self::IMM_LEAD, self::OLD_IMM_LEAD, $template);
        }
        if (TelegramAlertBot::CHANNELS[$bot->channel]['kind'] === 'date') {
            $label = in_array($bot->channel, ['inspection', 'exhaust'], true) ? 'Belge başlangıcı' : 'Poliçe başlangıcı';
            $template = TelegramPolicyAlerts::withOptionalStart($template, $event['start_date'] ?? null, '{{end_date}}', $label);
        }

        return strtr($template, $values);
    }
}
