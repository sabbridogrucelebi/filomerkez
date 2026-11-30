<?php

namespace App\Console\Commands;

use App\Models\TelegramAlertBot;
use App\Models\TelegramAlertDelivery;
use App\Models\TelegramKaskoNotificationSetting;
use App\Services\TelegramAlertSchedule;
use App\Services\TelegramScheduledCheck;
use App\Services\TelegramSendCooldown;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class TelegramDiagnostic extends Command
{
    protected $signature = 'telegram:diagnostic';
    protected $description = 'Telegram bildirim sisteminin tüm bileşenlerini kontrol eder.';

    public function handle(): int
    {
        $this->info('═══════════════════════════════════════');
        $this->info('  TELEGRAM BİLDİRİM SİSTEMİ TEŞHİS');
        $this->info('═══════════════════════════════════════');
        $this->newLine();

        // 1. Tablo kontrolü
        $this->info('1️⃣  VERİTABANI TABLO KONTROLÜ');
        $tables = ['telegram_alert_bots', 'telegram_alert_deliveries', 'telegram_kasko_notification_settings', 'telegram_kasko_notification_logs'];
        foreach ($tables as $table) {
            $exists = Schema::hasTable($table);
            $this->line(($exists ? '  ✅' : '  ❌') . " {$table}" . ($exists ? '' : ' — TABLO YOK!'));
        }
        $this->newLine();

        // 2. Scheduler heartbeat
        $this->info('2️⃣  ZAMANLAYICI HEARTBEAT');
        $lastTick = Cache::get('telegram:scheduler:last-tick');
        if (!$lastTick) {
            $this->error('  ❌ Zamanlayıcıdan hiç çalışma kaydı yok! Cron çalışmıyor olabilir.');
        } else {
            $ago = now()->timestamp - $lastTick;
            $time = \Carbon\Carbon::createFromTimestamp($lastTick, TelegramAlertSchedule::TIMEZONE)->format('d.m.Y H:i:s');
            if ($ago > 300) {
                $this->warn("  ⚠️  Son çalışma: {$time} ({$ago} saniye önce — 5 dakikadan fazla!)");
            } else {
                $this->line("  ✅ Son çalışma: {$time} ({$ago} saniye önce)");
            }
        }
        $this->newLine();

        // 3. Zaman kontrolü
        $this->info('3️⃣  ZAMAN KONTROLÜ');
        $now = now(TelegramAlertSchedule::TIMEZONE);
        $this->line("  Şu an: {$now->format('d.m.Y H:i:s')} (" . TelegramAlertSchedule::TIMEZONE . ")");
        $this->line("  Planlanan başlangıç: " . TelegramAlertSchedule::TIME);
        $meetsTime = $now->format('H:i') >= TelegramAlertSchedule::TIME;
        $this->line(($meetsTime ? '  ✅' : '  ❌') . ' Zaman koşulu: ' . ($meetsTime ? 'GEÇTİ' : 'HENÜZ GELMEDİ — bildirimler çalışmaz'));
        $this->newLine();

        // 4. Fleet Alert Bot'ları
        $this->info('4️⃣  FLEET ALERT BOTLARI (telegram_alert_bots)');
        if (!Schema::hasTable('telegram_alert_bots')) {
            $this->error('  ❌ Tablo mevcut değil!');
        } else {
            $bots = TelegramAlertBot::withoutGlobalScopes()->get();
            if ($bots->isEmpty()) {
                $this->warn('  ⚠️  Hiç bot kaydı yok.');
            } else {
                foreach ($bots as $bot) {
                    $channel = $bot->channel;
                    $enabled = $bot->is_enabled ? '✅ ETKİN' : '❌ DEVRE DIŞI';
                    $hasCreds = $bot->hasCredentials() ? '✅ Var' : '❌ EKSİK';
                    $cooldown = TelegramSendCooldown::remaining($bot->bot_token);
                    $cooldownStr = $cooldown > 0 ? "⚠️ {$cooldown}sn bekle" : '✅ Yok';

                    $this->line("  ─── Şirket #{$bot->company_id} · {$channel} ───");
                    $this->line("    Durum: {$enabled}");
                    $this->line("    Kimlik bilgileri: {$hasCreds}");
                    $this->line("    Cooldown: {$cooldownStr}");
                    $this->line("    Hatırlatma günleri: " . json_encode($bot->reminder_days ?? TelegramAlertSchedule::DEFAULT_DAYS));

                    // Cache durumu
                    $status = TelegramScheduledCheck::status($bot->company_id, $channel);
                    if ($status) {
                        $state = $status['state'] ?? '?';
                        $day = $status['day'] ?? '?';
                        $summary = $status['summary'] ?? '-';
                        $checkedAt = $status['checked_at'] ?? '-';
                        $sent = $status['sent'] ?? 0;
                        $stateIcon = match ($state) {
                            'done' => '🟢',
                            'retry' => '🟡',
                            'review' => '🔴',
                            default => '⚪',
                        };
                        $this->line("    Bugünkü durum: {$stateIcon} {$state} (gün: {$day}, kontrol: {$checkedAt})");
                        $this->line("    Gönderilen: {$sent} mesaj");
                        $this->line("    Özet: {$summary}");

                        $isToday = $day === $now->toDateString();
                        $sameVersion = ($status['version'] ?? null) === $bot->updated_at?->timestamp;
                        if ($isToday && in_array($state, ['done', 'review']) && $sameVersion) {
                            $this->warn("    ⚠️  BUGÜN ZATEN TAMAMLANDI — scheduled modda tekrar çalışmaz!");
                            $this->line("       Bot ayarlarını değiştirirsen (updated_at değişir) yeniden çalışır.");
                        }
                    } else {
                        $this->line("    Bugünkü durum: ⚪ Henüz çalışmadı");
                    }
                    $this->newLine();
                }
            }

            // Delivery kayıtları
            $this->info('5️⃣  TESLİMAT KAYITLARI (TelegramAlertDelivery)');
            if (Schema::hasTable('telegram_alert_deliveries')) {
                $totalDeliveries = TelegramAlertDelivery::withoutGlobalScopes()->count();
                $this->line("  Toplam teslimat kaydı: {$totalDeliveries}");
                if ($totalDeliveries > 0) {
                    $recentDeliveries = TelegramAlertDelivery::withoutGlobalScopes()
                        ->latest()->take(10)->get(['company_id', 'bot_id', 'vehicle_id', 'event_key', 'created_at']);
                    $this->line("  Son 10 teslimat:");
                    foreach ($recentDeliveries as $d) {
                        $this->line("    #{$d->vehicle_id} → {$d->event_key} ({$d->created_at})");
                    }
                }
            }
        }
        $this->newLine();

        // 6. Kasko bildirimleri
        $this->info('6️⃣  KASKO BİLDİRİM AYARLARI');
        if (!Schema::hasTable('telegram_kasko_notification_settings')) {
            $this->warn('  ⚠️  Tablo mevcut değil.');
        } else {
            $kaskoSettings = TelegramKaskoNotificationSetting::withoutGlobalScopes()->get();
            if ($kaskoSettings->isEmpty()) {
                $this->warn('  ⚠️  Hiç kasko bildirim ayarı yok.');
            } else {
                foreach ($kaskoSettings as $setting) {
                    $enabled = $setting->is_enabled ? '✅ ETKİN' : '❌ DEVRE DIŞI';
                    $hasCreds = $setting->hasCredentials() ? '✅ Var' : '❌ EKSİK';
                    $cooldown = TelegramSendCooldown::remaining($setting->bot_token);
                    $cooldownStr = $cooldown > 0 ? "⚠️ {$cooldown}sn bekle" : '✅ Yok';

                    $this->line("  Şirket #{$setting->company_id}: {$enabled} | Kimlik: {$hasCreds} | Cooldown: {$cooldownStr}");

                    $status = TelegramScheduledCheck::status($setting->company_id, 'kasko');
                    if ($status) {
                        $state = $status['state'] ?? '?';
                        $kaskoSummary = $status['summary'] ?? '-';
                        $kaskoCheckedAt = $status['checked_at'] ?? '-';
                        $this->line("    Cache durumu: {$state} · {$kaskoSummary} · Kontrol: {$kaskoCheckedAt}");
                    }
                }
            }
        }
        $this->newLine();

        // 7. Özet & Tavsiye
        $this->info('═══════════════════════════════════════');
        $this->info('  TAVSİYELER');
        $this->info('═══════════════════════════════════════');
        $this->line('  • "BUGÜN ZATEN TAMAMLANDI" görüyorsan → scheduled mod tekrar göndermez.');
        $this->line('  • Manuel test için: php artisan telegram:fleet-alerts (--scheduled OLMADAN)');
        $this->line('  • Teslimat kayıtlarını temizlemek istersen:');
        $this->line('    php artisan tinker --execute="App\Models\TelegramAlertDelivery::truncate();"');
        $this->line('  • Cache sıfırlamak için: php artisan cache:clear');
        $this->newLine();

        return self::SUCCESS;
    }
}
