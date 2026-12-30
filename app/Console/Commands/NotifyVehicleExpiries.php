<?php

namespace App\Console\Commands;

use App\Jobs\SendFcmpushNotification;
use App\Models\Company;
use App\Models\User;
use App\Services\VehicleAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyVehicleExpiries extends Command
{
    protected $signature = 'vehicles:notify-expiries';

    protected $description = 'Muayene, sigorta ve kasko bitimine 30, 15 ve 3 gün kala telefona bildirim gönderir';

    public function handle(): int
    {
        foreach (Company::where('is_active', true)->pluck('id') as $companyId) {
            if (Company::isClosedId($companyId)) {
                continue;
            }
            $users = User::where('company_id', $companyId)->where('is_active', true)->whereNotNull('expo_push_token')->get()->filter(fn ($user) => $user->hasPermission('vehicles.view'));
            if ($users->isEmpty()) {
                continue; // alıcı yokken "gönderildi" diye işaretlenmesin
            }

            $new = VehicleAlerts::deadlines($companyId)->filter(function ($row) {
                if ($row['days'] < 0) {
                    return false;
                }
                // İçinde bulunulan en yakın eşik; görev bir gün çalışmazsa ertesi gün telafi eder
                $step = collect(VehicleAlerts::NOTICE_DAYS)->first(fn ($days) => $row['days'] <= $days);

                return $step && DB::table('vehicle_expiry_notices')->insertOrIgnore([
                    'vehicle_id' => $row['vehicle']->id, 'kind' => $row['kind'], 'end_date' => $row['date']->toDateString(), 'days' => $step, 'created_at' => now(),
                ]);
            })->values();
            if ($new->isEmpty()) {
                continue;
            }

            $line = fn ($row) => "{$row['vehicle']->plate} {$row['label']}: ".($row['days'] === 0 ? 'bugün bitiyor' : "{$row['days']} gün kaldı");
            $title = $new->count() === 1 ? $new[0]['label'].' bitiyor' : $new->count().' aracın süresi yaklaşıyor';
            $body = $new->take(4)->map($line)->implode("\n").($new->count() > 4 ? "\nve ".($new->count() - 4).' süre daha' : '');
            $users->each(fn ($user) => SendFcmpushNotification::dispatchSync($user->id, $title, $body, ['type' => 'vehicle_expiry']));
            $this->info("{$new->count()} süre, {$users->count()} kişiye bildirildi.");
        }

        return self::SUCCESS;
    }
}
