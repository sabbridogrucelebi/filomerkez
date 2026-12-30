<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerServiceRoute;
use App\Models\Document;
use App\Models\Expense;
use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use App\Models\FuelStation;
use App\Models\Tender;
use App\Models\TrafficPenalty;
use App\Models\User;
use App\Models\VehicleAccident;
use App\Models\VehicleMaintenance;
use App\Models\VehicleTire;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Bütün bölümlerde tek kutudan arama (web ve mobil ortak).
 * Yazılan her kelime kaydın bir alanında ya da aracının plakasında geçmelidir: "0149 yağ" gibi.
 * Bölüm adı da yazılabilir: "yakıt 42 C 0149" o aracın yakıt kayıtlarını getirir.
 */
class GlobalSearch
{
    private const LIMIT = 5;

    private User $user;
    private ?string $date;

    /** @return array<int, array{title: string, items: array}> */
    public function find(User $user, string $text): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (! $user->company_id || mb_strlen($text) < 2) {
            return [];
        }
        $this->user = $user;
        $this->date = preg_match('/\b(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})\b/', $text, $d) && checkdate((int) $d[2], (int) $d[1], (int) $d[3])
            ? sprintf('%04d-%02d-%02d', $d[3], $d[2], $d[1]) : null;
        // Boşluklu plaka tek kelime sayılır; "42" ve "C" başka alanlara takılmasın
        $text = preg_replace('/\b(\d{2})\s+(\p{L}{1,3})\s+(\d{2,5})\b/u', '$1$2$3', $text);
        $text = preg_replace('/\btrafik\s+(?=sigorta)/iu', '', $text);
        $words = array_slice(explode(' ', $this->date ? trim(str_replace($d[0], '', $text)) : $text), 0, 8);
        $words = array_values(array_filter($words, fn ($w) => $w !== ''));

        $sections = array_filter($this->sections(), fn ($s) => $user->hasPermission($s['can']));
        // "yakıt", "ceza" gibi bölüm adı o bölümde aranan kelime sayılmaz
        $named = [];
        $rest = [];
        foreach ($words as $word) {
            $hits = array_keys(array_filter($sections, fn ($s) => $this->names($s, $word)));
            $hits ? $named = array_merge($named, $hits) : $rest[] = $word;
        }

        $out = [];
        foreach ($sections as $key => $section) {
            $items = $this->run($section, in_array($key, $named, true) ? $rest : $words);
            if ($items->isNotEmpty()) {
                $out[] = ['title' => $section['title'], 'items' => $items->values()->all()];
            }
        }

        return $out;
    }

    private function names(array $section, string $word): bool
    {
        $plain = self::plain($word);

        return mb_strlen($plain) > 2 && collect($section['words'])->contains(fn ($name) => $plain === $name || (mb_strlen($plain) > 3 && Str::startsWith($name, $plain)));
    }

    private function run(array $section, array $words): Collection
    {
        $dates = $section['dates'] ?? [];
        if ($this->date && ! $dates) {
            return collect();
        }
        $query = $section['query']();
        $table = $query->getModel()->getTable();
        $query->where("{$table}.company_id", $this->user->company_id);
        foreach ($words as $word) {
            $like = self::like($word);
            $query->where(function (Builder $q) use ($section, $table, $word, $like) {
                foreach ($section['columns'] as $column) {
                    $q->orWhere("{$table}.{$column}", 'like', $like);
                }
                if ($table === 'vehicles') {
                    $q->orWhere(fn ($v) => $v->plateContains($word));
                }
                if ($table === 'documents') {
                    $q->orWhereHasMorph('documentable', [Vehicle::class], fn ($v) => $v->plateContains($word))
                        ->orWhereHasMorph('documentable', [Driver::class], fn ($d) => $d->where('full_name', 'like', $like));
                }
                foreach ($section['through'] ?? [] as $relation => $columns) {
                    $q->orWhereHas($relation, fn ($r) => $r->where(function ($r) use ($columns, $relation, $like, $word) {
                        foreach ($columns as $column) {
                            $r->orWhere($column, 'like', $like);
                        }
                        if ($relation === 'vehicle') {
                            $r->orWhere(fn ($v) => $v->plateContains($word));
                        }
                    }));
                }
            });
        }
        if ($this->date) {
            $query->where(function ($q) use ($dates, $table) {
                foreach ($dates as $column) {
                    $q->orWhereDate("{$table}.{$column}", $this->date);
                }
            });
        }

        return $query->limit(self::LIMIT)->get()->map($section['item'])->filter();
    }

    /** ı/i/I/İ farkı aramayı bozmasın; % ve _ düz karakter sayılır. */
    private static function like(string $word): string
    {
        // Çekim eki: "sigortası", "lastikleri" kök haliyle aranır
        $word = preg_replace('/(?<=\p{L}{4})(s[ıiuüIİ]|l[ae]r[ıiIİ]?)$/iu', '', $word);

        return '%'.preg_replace('/[ıiIİ]/u', '_', addcslashes($word, '%_\\')).'%';
    }

    public static function plain(string $text): string
    {
        return strtr(mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i'])), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u']);
    }

    private static function day($value): ?string
    {
        return $value ? Carbon::parse($value)->format('d.m.Y') : null;
    }

    private static function money($value): ?string
    {
        return $value ? number_format((float) $value, 2, ',', '.').' ₺' : null;
    }

    /** Satır: icon, title, sub, url, actions[[yazı, adres]], screen (mobil ekran + bilgileri). */
    private static function row(string $icon, ?string $title, array $sub, string $url, array $screen, array $actions = []): array
    {
        return [
            'icon' => $icon, 'title' => $title ?: '–',
            'sub' => implode(' · ', array_filter($sub, fn ($s) => $s !== null && trim((string) $s) !== '')),
            'url' => $url, 'actions' => array_values(array_filter($actions)), 'screen' => $screen,
        ];
    }

    private static function vehicleScreen(string $screen, ?Vehicle $vehicle, array $extra = []): array
    {
        return ['tab' => 'VehiclesTab', 'name' => $screen, 'params' => ['vehicleId' => $vehicle?->id, 'vehicle' => ['id' => $vehicle?->id, 'plate' => $vehicle?->plate]] + $extra];
    }

    private function sections(): array
    {
        $can = fn (string $permission) => $this->user->hasPermission($permission);
        $vehicleTab = fn ($id, string $tab) => route('vehicles.show', ['vehicle' => $id, 'tab' => $tab]);
        $byVehicle = ['vehicle' => ['brand', 'model']];

        return [
            'vehicles' => [
                'title' => 'Araçlar', 'can' => 'vehicles.view', 'words' => ['arac', 'araclar', 'plaka'],
                'columns' => ['brand', 'model', 'vehicle_type', 'model_year', 'chassis_no', 'engine_no', 'license_serial_no', 'license_owner', 'notes'],
                'through' => ['drivers' => ['full_name']], 'dates' => ['inspection_date', 'insurance_end_date', 'kasko_end_date', 'exhaust_date'],
                'query' => fn () => Vehicle::fleet()->with('drivers:id,vehicle_id,full_name,is_active')->orderByDesc('is_active')->orderBy('plate'),
                'item' => fn ($v) => self::row('oncoming-automobile', $v->plate, [trim("{$v->brand} {$v->model}"), $v->drivers->where('is_active', true)->pluck('full_name')->implode(', '), $v->is_active ? null : 'Pasif'],
                    route('vehicles.show', $v), self::vehicleScreen('VehicleDetail', $v), [
                        $can('fuels.create') ? ['Yakıt gir', route('fuels.create', ['vehicle_id' => $v->id])] : null,
                        $can('maintenances.create') ? ['Bakım gir', route('maintenances.create', ['vehicle_id' => $v->id])] : null,
                        $can('penalties.create') ? ['Ceza gir', route('traffic-penalties.create', ['vehicle_id' => $v->id])] : null,
                    ]),
            ],
            'drivers' => [
                'title' => 'Personeller', 'can' => 'drivers.view', 'words' => ['personel', 'personeller', 'sofor', 'soforler', 'kaptan'],
                'columns' => ['full_name', 'phone', 'tc_no', 'email', 'license_class', 'address', 'notes'], 'through' => $byVehicle,
                'dates' => ['start_date', 'leave_date', 'license_expiry_date', 'src_expiry_date', 'psychotechnic_expiry_date'],
                'query' => fn () => Driver::with('vehicle:id,plate')->orderByDesc('is_active')->orderBy('full_name'),
                'item' => fn ($d) => self::row('man-pilot', $d->full_name, [$d->vehicle?->plate ?? 'Araçsız', $d->phone, $d->is_active ? null : 'Pasif'],
                    route('drivers.show', $d), ['tab' => 'MenuTab', 'name' => 'PersonnelDetail', 'params' => ['id' => $d->id]], [
                        $d->phone ? ['Ara', 'tel:'.preg_replace('/[^\d+]/', '', $d->phone)] : null,
                        ['Belgeler', route('drivers.show', ['driver' => $d->id, 'tab' => 'documents'])],
                    ]),
            ],
            'customers' => [
                'title' => 'Müşteriler', 'can' => 'customers.view', 'words' => ['musteri', 'musteriler', 'firma'],
                'columns' => ['company_name', 'company_title', 'authorized_person', 'authorized_phone', 'phone', 'email', 'address', 'notes'], 'dates' => ['contract_start_date', 'contract_end_date'],
                'query' => fn () => Customer::orderByDesc('is_active')->orderBy('company_name'),
                'item' => fn ($c) => self::row('handshake', $c->company_name, [$c->authorized_person, $c->phone ?: $c->authorized_phone, $c->is_active ? null : 'Pasif'],
                    route('customers.show', $c), ['tab' => 'MenuTab', 'name' => 'CustomerDetail', 'params' => ['customerId' => $c->id, 'customerName' => $c->company_name]],
                    [$can('trips.view') ? ['Puantaj', route('trips.index', ['customer_id' => $c->id])] : null]),
            ],
            'routes' => [
                'title' => 'Güzergahlar', 'can' => 'customers.view', 'words' => ['guzergah', 'guzergahlar', 'servis'],
                'columns' => ['route_name', 'service_type', 'vehicle_type'], 'through' => ['customer' => ['company_name']],
                'query' => fn () => CustomerServiceRoute::with('customer:id,company_name')->whereHas('customer')->orderByDesc('is_active')->orderBy('route_name'),
                'item' => fn ($r) => self::row('bus-stop', $r->route_name, [$r->customer->company_name, $r->is_active ? null : 'Pasif'],
                    route('customers.show', ['customer' => $r->customer_id, 'tab' => 'services']), ['tab' => 'MenuTab', 'name' => 'CustomerDetail', 'params' => ['customerId' => $r->customer_id, 'customerName' => $r->customer->company_name]]),
            ],
            'documents' => [
                'title' => 'Belgeler', 'can' => 'documents.view', 'words' => ['belge', 'belgeler', 'evrak', 'evraklar'],
                'columns' => ['document_type', 'document_name', 'issuer_name', 'notes'], 'dates' => ['start_date', 'end_date'],
                'query' => fn () => $this->documents(), 'item' => fn ($d) => $this->documentRow($d),
            ],
            'maintenances' => [
                'title' => 'Bakım / Tamir', 'can' => 'maintenances.view', 'words' => ['bakim', 'bakimlar', 'tamir'],
                'columns' => ['maintenance_type', 'title', 'service_name', 'description', 'km'], 'through' => $byVehicle, 'dates' => ['service_date', 'next_service_date'],
                'query' => fn () => VehicleMaintenance::with('vehicle:id,plate')->whereHas('vehicle')->orderByDesc('service_date')->orderByDesc('id'),
                'item' => fn ($m) => self::row('hammer-and-wrench', $m->vehicle->plate.' · '.($m->title ?: $m->maintenance_type), [self::day($m->service_date), $m->service_name, self::money($m->amount)],
                    route('maintenances.show', $m), self::vehicleScreen('VehicleMaintenances', $m->vehicle)),
            ],
            'fuels' => [
                'title' => 'Yakıt', 'can' => 'fuels.view', 'words' => ['yakit', 'yakitlar', 'mazot'],
                'columns' => ['station_name', 'fuel_type', 'notes', 'km'], 'through' => $byVehicle + ['station' => ['name']], 'dates' => ['date'],
                'query' => fn () => Fuel::with('vehicle:id,plate')->whereHas('vehicle')->orderByDesc('date')->orderByDesc('id'),
                'item' => fn ($f) => self::row('fuel-pump', $f->vehicle->plate.' · '.rtrim(rtrim(number_format((float) $f->liters, 2, ',', '.'), '0'), ',').' litre', [self::day($f->date), $f->station_name, self::money($f->total_cost)],
                    $can('fuels.edit') ? route('fuels.edit', $f) : $vehicleTab($f->vehicle_id, 'fuels'), self::vehicleScreen('VehicleFuels', $f->vehicle)),
            ],
            'penalties' => [
                'title' => 'Trafik Cezaları', 'can' => 'penalties.view', 'words' => ['ceza', 'cezalar', 'cezalari', 'trafik'],
                'columns' => ['penalty_no', 'penalty_article', 'penalty_location', 'driver_name', 'notes'], 'through' => $byVehicle, 'dates' => ['penalty_date', 'payment_date'],
                'query' => fn () => TrafficPenalty::with('vehicle:id,plate')->whereHas('vehicle')->orderByDesc('penalty_date')->orderByDesc('id'),
                'item' => fn ($p) => self::row('police-car-light', $p->vehicle->plate.' · '.($p->penalty_no ?: 'Ceza'), [self::day($p->penalty_date), $p->driver_name, self::money($p->penalty_amount)],
                    $vehicleTab($p->vehicle_id, 'penalties'), self::vehicleScreen('VehiclePenalties', $p->vehicle)),
            ],
            'accidents' => [
                'title' => 'Hasar ve Kaza', 'can' => 'maintenances.view', 'words' => ['hasar', 'hasarlar', 'kaza', 'kazalar'],
                'columns' => ['kind', 'fault', 'status', 'location', 'description'], 'through' => $byVehicle + ['driver' => ['full_name']], 'dates' => ['happened_at'],
                'query' => fn () => VehicleAccident::with('vehicle:id,plate')->whereHas('vehicle')->orderByDesc('happened_at')->orderByDesc('id'),
                'item' => fn ($a) => self::row('automobile', $a->vehicle->plate.' · Hasar', [self::day($a->happened_at), $a->location, Str::limit((string) $a->description, 60)],
                    $vehicleTab($a->vehicle_id, 'accidents'), self::vehicleScreen('VehicleRecords', $a->vehicle, ['type' => 'accidents'])),
            ],
            'tires' => [
                'title' => 'Lastikler', 'can' => 'maintenances.view', 'words' => ['lastik', 'lastikler'],
                'columns' => ['brand', 'size', 'notes'], 'through' => $byVehicle, 'dates' => ['installed_at', 'removed_at'],
                'query' => fn () => VehicleTire::with('vehicle:id,plate')->whereHas('vehicle')->orderByDesc('installed_at')->orderByDesc('id'),
                'item' => fn ($t) => self::row('lastik', $t->vehicle->plate.' · '.($t->brand ?: 'Lastik'), [$t->size, self::day($t->installed_at)],
                    $vehicleTab($t->vehicle_id, 'tires'), self::vehicleScreen('VehicleRecords', $t->vehicle, ['type' => 'tires'])),
            ],
            'stations' => [
                'title' => 'Petrol İstasyonları', 'can' => 'fuels.view', 'words' => ['istasyon', 'istasyonlar', 'petrol'],
                'columns' => ['name', 'legal_name', 'address'],
                'query' => fn () => FuelStation::orderByDesc('is_active')->orderBy('name'),
                'item' => fn ($s) => self::row('oil-drum-3d', $s->name, [$s->legal_name, $s->is_active ? null : 'Pasif'],
                    route('fuel-stations.statement', $s), ['tab' => 'VehiclesTab', 'name' => 'StationStatement', 'params' => ['stationId' => $s->id, 'stationName' => $s->name]]),
            ],
            'expenses' => [
                'title' => 'Giderler', 'can' => 'expenses.view', 'words' => ['gider', 'giderler', 'masraf', 'muhasebe'],
                'columns' => ['type', 'description'], 'through' => $byVehicle, 'dates' => ['date'],
                'query' => fn () => Expense::with('vehicle:id,plate')->orderByDesc('date')->orderByDesc('id'),
                'item' => fn ($e) => self::row('receipt', $e->type ?: 'Gider', [$e->vehicle?->plate, self::day($e->date), self::money($e->amount), Str::limit((string) $e->description, 50)],
                    route('expenses.index', array_filter(['type' => $e->type, 'date_start' => $e->date ? Carbon::parse($e->date)->format('Y-m-d') : null, 'date_end' => $e->date ? Carbon::parse($e->date)->format('Y-m-d') : null])),
                    ['tab' => 'MenuTab', 'name' => 'Expenses', 'params' => (object) []]),
            ],
            'tenders' => [
                'title' => 'İhaleler', 'can' => 'tenders.view', 'words' => ['ihale', 'ihaleler'],
                'columns' => ['institution_name', 'vehicle_details'],
                'query' => fn () => Tender::latest('id'),
                'item' => fn ($t) => self::row('open-book', $t->institution_name, [Str::limit((string) $t->vehicle_details, 60)],
                    route('tenders.show', $t), ['tab' => 'MenuTab', 'name' => 'TenderForm', 'params' => ['tenderId' => $t->id]]),
            ],
            'users' => [
                'title' => 'Kullanıcılar', 'can' => 'company_users.view', 'words' => ['kullanici', 'kullanicilar'],
                'columns' => ['name', 'username', 'email'],
                'query' => fn () => User::where('is_super_admin', false)->orderBy('name'),
                'item' => fn ($u) => self::row('busts-in-silhouette', $u->name, [$u->email, $u->is_active ? null : 'Pasif'],
                    route('company-users.index'), ['tab' => 'MenuTab', 'name' => 'CompanyUsers', 'params' => (object) []]),
            ],
        ];
    }

    /** Belge araca, personele ya da şirkete aittir; sahibi görme yetkisi olmayan çıkmaz. */
    private function documents(): Builder
    {
        $owners = array_keys(array_filter([
            Vehicle::class => $this->user->hasPermission('vehicles.view'),
            Driver::class => $this->user->hasPermission('drivers.view'),
            \App\Models\Company::class => $this->user->hasPermission('company_documents.view'),
        ]));

        return Document::with('documentable')->whereNull('archived_at')->whereIn('documentable_type', $owners)
            ->orderByRaw('end_date IS NULL')->orderByDesc('end_date')->orderByDesc('id');
    }

    private function documentRow(Document $document): ?array
    {
        $owner = $document->documentable;
        $name = $document->document_type ?: $document->document_name;
        $sub = [$document->document_name !== $name ? $document->document_name : null, $document->issuer_name, $document->end_date ? 'Bitiş '.self::day($document->end_date) : null];

        return match (true) {
            $owner instanceof Vehicle => self::row('file-folder', "{$owner->plate} · {$name}", $sub, route('vehicles.show', ['vehicle' => $owner->id, 'tab' => 'documents']), self::vehicleScreen('VehicleDocuments', $owner)),
            $owner instanceof Driver => self::row('file-folder', "{$owner->full_name} · {$name}", $sub, route('drivers.show', ['driver' => $owner->id, 'tab' => 'documents']), ['tab' => 'MenuTab', 'name' => 'PersonnelDetail', 'params' => ['id' => $owner->id]]),
            $owner instanceof \App\Models\Company => self::row('file-cabinet', $document->document_name ?: $name, [$document->document_type, $sub[2]], route('company-documents.index', ['search' => $document->document_name]), ['tab' => 'MenuTab', 'name' => 'CompanyDocuments', 'params' => (object) []]),
            default => null,
        };
    }
}
