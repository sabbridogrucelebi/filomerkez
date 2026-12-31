<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use App\Models\TrafficPenalty;
use App\Models\Trip;
use App\Models\User;
use App\Models\VehicleAccident;
use App\Models\VehicleTire;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Araç sayfasının Lastik, Hasar, Cezalar, Kazanç ve Seferler sekmeleri.
 * Sekme, Excel ve PDF aynı sonucu kullanır; "sheet" raporun tablo tanımıdır (bkz. VehicleSheetExport).
 * Süzgeçler: durum, bas, son, ara; seferlerde reports_month.
 */
class VehicleSections
{
    /** Bu kadar km kalınca lastik "yaklaştı" sayılır */
    public const TIRE_WARN_KM = 5000;

    public static function tires(Vehicle $vehicle, array $query, User $user): array
    {
        $km = $vehicle->latestKm();
        $all = VehicleTire::where('vehicle_id', $vehicle->id)->orderByRaw('removed_at is not null')->orderByDesc('installed_at')->orderByDesc('id')->get()->each(function ($t) use ($km) {
            $t->rest = $t->remainingKm($km);
            $t->tone = $t->removed_at ? '' : ($t->rest === null ? 'is-ok' : ($t->rest <= 0 ? 'is-bad' : ($t->rest < self::TIRE_WARN_KM ? 'is-warn' : 'is-ok')));
            $t->state = $t->removed_at ? 'Söküldü' : ($t->rest === null ? 'Takılı' : self::n(abs($t->rest)).($t->rest <= 0 ? ' km geçti' : ' km kaldı'));
        });
        $f = self::filters($query);
        $rows = self::filter($all, $f, 'installed_at', fn ($t) => $t->removed_at ? 'sokulen' : 'takili', fn ($t) => "{$t->season} {$t->position} {$t->brand} {$t->size} {$t->notes} {$t->installed_km}");
        $mounted = $all->whereNull('removed_at');
        $on = fn (string $side) => $mounted->first(fn ($t) => in_array($t->position, [$side, 'Hepsi'], true));

        return self::result($f, ['takili' => 'Takılı olanlar', 'sokulen' => 'Sökülenler'], $rows) + [
            'axles' => ['Ön' => $on('Ön'), 'Arka' => $on('Arka')],
            'spare' => $mounted->firstWhere('position', 'Yedek'),
            'states' => ['takili' => ['Takılı', $mounted->count()], 'sokulen' => ['Söküldü', $all->count() - $mounted->count()]],
            'all_count' => $all->count(),
            'all_time' => (float) $all->sum('price'),
            'this_year' => (float) $all->filter(fn ($t) => $t->installed_at->year === now()->year)->sum('price'),
            'current_km' => $km,
            'sheet' => [
                'kind' => 'LASTİK RAPORU', 'unit' => 'kayıt', 'note' => 'Kalan km, takıldığı km ile beklenen ömre göre hesaplanır.',
                'boxes' => [['Ön lastikler', $on('Ön')->state ?? '–', 'text', ($on('Ön')->tone ?? '') === 'is-bad'], ['Arka lastikler', $on('Arka')->state ?? '–', 'text', ($on('Arka')->tone ?? '') === 'is-bad'], ['Güncel km', $km ?: null, 'km'], ['Toplam tutar', (float) $rows->sum('price'), 'money']],
                'tables' => [[
                    'title' => 'Lastik kayıtları', 'empty' => 'Bu süzgece uyan lastik kaydı yok.',
                    'columns' => [['Lastik', 30, 'text'], ['Marka ve ebat', 28, 'text'], ['Takıldı', 13, 'date'], ['Takıldığı km', 14, 'int'], ['Söküldü', 13, 'date'], ['Durum', 20, 'text'], ['Tutar', 16, 'money', true]],
                    'rows' => $rows->map(fn ($t) => ["{$t->season} · {$t->position} · {$t->quantity} adet", trim("{$t->brand} {$t->size}"), $t->installed_at, $t->installed_km, $t->removed_at, $t->state, (float) $t->price])->all(),
                    'bad' => $rows->filter(fn ($t) => $t->tone === 'is-bad')->keys()->map(fn ($i) => "{$i}:5")->all(),
                ]],
            ],
        ];
    }

    public static function accidents(Vehicle $vehicle, array $query, User $user): array
    {
        $all = VehicleAccident::with('driver:id,full_name')->where('vehicle_id', $vehicle->id)->orderByDesc('happened_at')->orderByDesc('id')->get()
            ->each(fn ($a) => $a->own = max(0, $a->cost - $a->insurance_paid));
        $f = self::filters($query);
        $key = fn ($a) => Str::slug($a->status);
        $rows = self::filter($all, $f, 'happened_at', $key, fn ($a) => "{$a->kind} {$a->status} {$a->fault} {$a->location} {$a->description} {$a->driver?->full_name}");
        $names = collect(VehicleAccident::STATUSES)->mapWithKeys(fn ($s) => [Str::slug($s) => $s]);

        return self::result($f, $names->all(), $rows) + [
            'states' => $names->map(fn ($name, $slug) => [$name, $all->filter(fn ($a) => $key($a) === $slug)->count()])->all(),
            'all_count' => $all->count(),
            'open' => $all->where('status', '!=', 'Kapandı')->count(),
            'cost' => (float) $all->sum('cost'),
            'insurance' => (float) $all->sum(fn ($a) => min($a->cost, $a->insurance_paid)),
            'own' => (float) $all->sum('own'),
            'latest' => $all->first(),
            'ours' => $all->where('fault', 'Bizde')->count(),
            'sheet' => [
                'kind' => 'HASAR RAPORU', 'unit' => 'kayıt', 'note' => 'Firmaya kalan, masraftan sigortanın ödediği düşülünce bulunur.',
                'boxes' => [['Hasar sayısı', $rows->count(), 'int'], ['Toplam masraf', (float) $rows->sum('cost'), 'money'], ['Sigortanın ödediği', (float) $rows->sum('insurance_paid'), 'money'], ['Firmaya kalan', (float) $rows->sum('own'), 'money']],
                'tables' => [[
                    'title' => 'Hasar kayıtları', 'empty' => 'Bu süzgece uyan hasar kaydı yok.',
                    'columns' => [['Tarih', 13, 'date'], ['Tür ve açıklama', 42, 'text'], ['Şoför', 22, 'text'], ['Kusur', 15, 'text'], ['Durum', 12, 'text'], ['Masraf', 16, 'money', true], ['Sigorta', 16, 'money', true], ['Firmaya kalan', 16, 'money', true]],
                    'rows' => $rows->map(fn ($a) => [$a->happened_at, implode(' · ', array_filter([$a->kind, $a->location, $a->description])), $a->driver?->full_name, $a->fault, $a->status, (float) $a->cost, (float) $a->insurance_paid, $a->own])->all(),
                    'bad' => $rows->filter(fn ($a) => $a->status === 'Açık')->keys()->map(fn ($i) => "{$i}:4")->all(),
                ]],
            ],
        ];
    }

    public static function penalties(Vehicle $vehicle, array $query, User $user): array
    {
        $all = TrafficPenalty::where('vehicle_id', $vehicle->id)->latest('penalty_date')->latest('id')->get()->each(function ($p) {
            $p->paid = $p->payment_status === 'paid';
            $p->pay = (float) ($p->paid ? $p->paid_amount : $p->calculated_payable_amount);
            $p->days = $p->paid ? 0 : (int) $p->remaining_days_for_discount;
        });
        $f = self::filters($query);
        $rows = self::filter($all, $f, 'penalty_date', fn ($p) => $p->paid ? 'odenen' : 'odenmeyen', fn ($p) => "{$p->penalty_no} {$p->penalty_article} {$p->penalty_location} {$p->driver_name} {$p->notes}");
        $unpaid = $all->where('paid', false);

        return self::result($f, ['odenmeyen' => 'Ödenmeyenler', 'odenen' => 'Ödenenler'], $rows) + [
            'states' => ['odenmeyen' => ['Ödenmedi', $unpaid->count()], 'odenen' => ['Ödendi', $all->count() - $unpaid->count()]],
            'all_count' => $all->count(),
            'unpaid_count' => $unpaid->count(),
            'pay_now' => (float) $unpaid->sum('pay'),
            'pay_late' => (float) $unpaid->sum('penalty_amount'),
            'deadlines' => $unpaid->where('days', '>', 0)->sortBy('days')->take(3)->values(),
            'paid_total' => (float) $all->where('paid', true)->sum('pay'),
            'this_year' => $all->filter(fn ($p) => $p->penalty_date?->year === now()->year)->count(),
            'sheet' => [
                'kind' => 'CEZA RAPORU', 'unit' => 'ceza', 'note' => 'İndirimli ödeme, ceza tarihinden başlayarak bir ay geçerlidir. Ödenmeyen cezada bugün ödenecek tutar yazar.',
                'boxes' => [['Ceza sayısı', $rows->count(), 'int'], ['Ödenmeyen', $rows->where('paid', false)->count(), 'int', $rows->where('paid', false)->isNotEmpty()], ['Bugün ödenecek', (float) $rows->where('paid', false)->sum('pay'), 'money'], ['Ödenen', (float) $rows->where('paid', true)->sum('pay'), 'money']],
                'tables' => [[
                    'title' => 'Trafik cezaları', 'empty' => 'Bu süzgece uyan ceza yok.',
                    'columns' => [['Tarih', 13, 'date'], ['Madde ve yer', 38, 'text'], ['Ceza no', 18, 'text'], ['Şoför', 22, 'text'], ['Ceza tutarı', 16, 'money', true], ['Son indirim', 13, 'date'], ['Durum', 13, 'text'], ['Ödenecek / ödenen', 18, 'money', true]],
                    'rows' => $rows->map(fn ($p) => [$p->penalty_date, implode(' · ', array_filter([$p->penalty_article, $p->penalty_location])), $p->penalty_no, $p->driver_name, (float) $p->penalty_amount, $p->discount_deadline, $p->paid ? 'Ödendi' : 'Ödenmedi', $p->pay])->all(),
                    'bad' => $rows->where('paid', false)->keys()->map(fn ($i) => "{$i}:6")->all(),
                ]],
            ],
        ];
    }

    public static function economy(Vehicle $vehicle, array $query, User $user): array
    {
        $months = app(VehicleEconomy::class)->monthly($vehicle->company_id, [$vehicle->id], now()->startOfMonth()->subMonths(11), now())[$vehicle->id];
        $total = VehicleEconomy::sum($months);
        $rows = array_filter(array_reverse($months, true), fn ($row) => $row['income'] || $row['cost'] || $row['km']);
        $costs = collect(VehicleEconomy::COSTS)->map(fn ($label, $key) => [$label, $total[$key]])->filter(fn ($c) => $c[1] > 0)->sortByDesc(1);
        $period = VehicleFuels::monthName(array_key_first($months)).' – '.VehicleFuels::monthName(array_key_last($months));

        return [
            'filtered' => false, 'period' => $period, 'export' => [], 'count' => count($rows), 'months' => $months, 'rows' => $rows, 'total' => $total, 'costs' => $costs,
            'sheet' => [
                'kind' => 'KAZANÇ RAPORU', 'unit' => 'ay', 'note' => 'Şoför maaşı, şoförün ay içinde bu araçta zimmetli olduğu gün kadar eklenir. Km, yakıt ve bakım kayıtlarındaki sayaçtan hesaplanır.',
                'boxes' => [['Sefer geliri', $total['income'], 'money'], ['Toplam gider', $total['cost'], 'money'], [$total['net'] < 0 ? 'Zarar' : 'Kâr', $total['net'], 'money', $total['net'] < 0], ['Km başına gider', $total['per_km'], 'money']],
                'tables' => [
                    [
                        'title' => 'Ay ay kazanç', 'empty' => 'Son 12 ayda kayıt yok.',
                        'columns' => [['Ay', 24, 'text'], ['Sefer geliri', 20, 'money', true], ['Gider', 20, 'money', true], ['Kazanç', 20, 'money', true], ['Yapılan yol', 18, 'km', true], ['Km başına gider', 20, 'money']],
                        'rows' => collect($rows)->map(fn ($row, $month) => [VehicleFuels::monthName($month), $row['income'], $row['cost'], $row['net'], $row['km'], $row['per_km']])->values()->all(),
                        'bad' => collect($rows)->values()->filter(fn ($row) => $row['net'] < 0)->keys()->map(fn ($i) => "{$i}:3")->all(),
                    ],
                    [
                        'title' => 'Gider nereye gitti', 'empty' => 'Gider yok.', 'columns' => [['Gider', 24, 'text'], ['Tutar', 20, 'money', true], ['Payı', 20, 'percent']],
                        'rows' => $costs->map(fn ($c) => [$c[0], $c[1], $total['cost'] > 0 ? $c[1] / $total['cost'] : 0])->values()->all(), 'bad' => [],
                    ],
                ],
            ],
        ];
    }

    public static function reports(Vehicle $vehicle, array $query, User $user): array
    {
        $month = is_string($query['reports_month'] ?? null) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $query['reports_month']) ? $query['reports_month'] : now()->format('Y-m');
        $start = Carbon::parse("{$month}-01");
        $money = $user->hasPermission('financials.view');
        $trips = Trip::with('serviceRoute.customer')->whereBetween('trip_date', [$start->copy(), $start->copy()->endOfMonth()])
            ->where(fn ($q) => $q->where('vehicle_id', $vehicle->id)->orWhere('morning_vehicle_id', $vehicle->id)->orWhere('evening_vehicle_id', $vehicle->id))->orderBy('trip_date')->get();

        $rows = $trips->filter(fn ($t) => $t->serviceRoute)->map(function ($trip) use ($vehicle) {
            $route = $trip->serviceRoute;
            // Sabah/akşam için ayrı araç seçilmemişse güzergâhın türüne bakılır
            $did = fn (string $part) => $trip->{"{$part}_vehicle_id"} ? (int) $trip->{"{$part}_vehicle_id"} === $vehicle->id : (int) $trip->vehicle_id === $vehicle->id && in_array($route->service_type, [$part, 'both'], true);

            return ['date' => Carbon::parse($trip->trip_date), 'customer' => $route->customer?->company_name ?? 'Diğer seferler', 'route' => $route->route_name, 'morning' => (int) $did('morning'), 'evening' => (int) $did('evening'),
                'income' => (int) $trip->vehicle_id === $vehicle->id ? (float) $trip->trip_price : 0.0];
        })->values();
        $sum = fn (Collection $r) => ['morning' => $r->sum('morning'), 'evening' => $r->sum('evening'), 'income' => $r->sum('income'), 'days' => $r->filter(fn ($t) => $t['morning'] || $t['evening'])->unique(fn ($t) => $t['date']->format('Y-m-d'))->count()];
        $customers = $rows->groupBy('customer')->map($sum)->sortByDesc(fn ($c) => $c['morning'] + $c['evening']);
        $total = $sum($rows);
        $hide = fn (array $row) => $money ? $row : array_slice($row, 0, -1);
        $ran = $rows->filter(fn ($t) => $t['morning'] || $t['evening'] || $t['income'])->values();

        return [
            'filtered' => false, 'period' => VehicleFuels::monthName($month), 'export' => ['reports_month' => $month], 'count' => $total['morning'] + $total['evening'],
            'start' => $start, 'total' => $total, 'customers' => $customers, 'days' => $rows->groupBy(fn ($t) => $t['date']->day)->map($sum),
            'sheet' => [
                'kind' => 'SEFER RAPORU', 'unit' => 'sefer', 'note' => 'Sabah ve akşam seferleri puantajdan gelir.',
                'boxes' => [['Sabah seferi', $total['morning'], 'int'], ['Akşam seferi', $total['evening'], 'int'], ['Çalışılan gün', $total['days'], 'int'], $money ? ['Gelir', $total['income'], 'money'] : ['Toplam sefer', $total['morning'] + $total['evening'], 'int']],
                'tables' => [
                    [
                        'title' => 'Müşteriye göre', 'empty' => 'Bu ay sefer yok.', 'columns' => $hide([['Müşteri', 52, 'text'], ['Çalışılan gün', 16, 'int'], ['Sabah', 14, 'int', true], ['Akşam', 14, 'int', true], ['Gelir', 20, 'money', true]]),
                        'rows' => $customers->map(fn ($c, $name) => $hide([$name, $c['days'], $c['morning'], $c['evening'], $c['income']]))->values()->all(), 'bad' => [],
                    ],
                    [
                        'title' => 'Gün gün seferler', 'empty' => 'Bu ay sefer yok.', 'columns' => $hide([['Müşteri ve güzergâh', 52, 'text'], ['Tarih', 16, 'date'], ['Sabah', 14, 'int', true], ['Akşam', 14, 'int', true], ['Gelir', 20, 'money', true]]),
                        'rows' => $ran->map(fn ($t) => $hide([implode(' · ', array_filter([$t['customer'], $t['route']])), $t['date'], $t['morning'] ?: null, $t['evening'] ?: null, $t['income']]))->all(), 'bad' => [],
                    ],
                ],
            ],
        ];
    }

    // ---- Ortak ----

    private static function filters(array $query): array
    {
        $text = fn (string $key) => is_scalar($query[$key] ?? null) ? trim((string) $query[$key]) : '';
        $date = fn (string $key) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text($key), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $text($key) : '';

        return ['durum' => $text('durum'), 'bas' => $date('bas'), 'son' => $date('son'), 'ara' => $text('ara')];
    }

    private static function filter(Collection $all, array $f, string $date, callable $state, callable $words): Collection
    {
        $lower = fn ($value) => mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], (string) $value));

        return $all->filter(function ($row) use ($f, $date, $state, $words, $lower) {
            $day = $row->{$date}?->format('Y-m-d') ?? '';

            return ($f['durum'] === '' || $state($row) === $f['durum']) && ($f['bas'] === '' || $day >= $f['bas']) && ($f['son'] === '' || ($day !== '' && $day <= $f['son']))
                && ($f['ara'] === '' || str_contains($lower($words($row).' '.$row->{$date}?->format('d.m.Y')), $lower($f['ara'])));
        })->values();
    }

    private static function result(array $f, array $states, Collection $rows): array
    {
        $day = fn (string $date) => Carbon::parse($date)->format('d.m.Y');
        $export = array_filter($f, fn ($v) => $v !== '');

        return [
            'filters' => $f, 'filtered' => (bool) array_diff_key($export, ['durum' => 1]), 'export' => $export, 'rows' => $rows, 'count' => $rows->count(),
            'period' => implode(' · ', array_filter([
                $f['bas'] && $f['son'] ? "{$day($f['bas'])} – {$day($f['son'])}" : ($f['bas'] ? "{$day($f['bas'])} sonrası" : ($f['son'] ? "{$day($f['son'])} öncesi" : 'Tüm kayıtlar')),
                $states[$f['durum']] ?? null, $f['ara'] !== '' ? "“{$f['ara']}”" : null,
            ])),
        ];
    }

    private static function n($value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}
