<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Fleet\Vehicle;
use App\Models\FuelStation;
use App\Models\FuelStationPayment;
use App\Models\TrashItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Geri dönüşüm kutusu. config/trash.php'deki her kayıt silinmeden hemen önce buraya kopyalanır;
 * kopya alınamazsa silme de yapılmaz. Dosyalar diskte kalır.
 */
class Trash
{
    /** Eloquent "deleting" olayı (AppServiceProvider bağlar). */
    public static function keep(Model $model): void
    {
        if (! isset(config('trash.types')[$model::class]) || ! $model->exists) {
            return;
        }
        $soft = method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting();
        $row = (array) DB::table($model->getTable())->where('id', $model->getKey())->first();
        if (! $row) {
            return;
        }

        TrashItem::where('model_type', $model::class)->where('model_id', $model->getKey())->delete();
        TrashItem::create([
            'company_id' => $row['company_id'] ?? auth()->user()?->company_id,
            'model_type' => $model::class,
            'model_id' => $model->getKey(),
            'title' => self::title($model),
            'is_soft' => $soft,
            'data' => $row,
            'related' => $soft ? null : self::dependents($model->getTable(), [$model->getKey()]),
            'deleted_by' => auth()->id(),
        ]);
    }

    public static function title(Model $model): string
    {
        $row = $model->getAttributes();
        $day = fn ($key) => empty($row[$key]) ? null : Carbon::parse($row[$key])->format('d.m.Y');
        $owner = null;
        foreach (config('trash.references') as $column => [$table, $name]) {
            $owner ??= empty($row[$column]) ? null : DB::table($table)->where('id', $row[$column])->value($name);
        }
        if (! empty($row['documentable_type'])) {
            $owner = self::morphOwner($row)[1] ?? null;
        }
        if (! empty($row['service_route_id']) && isset($row['trip_date'])) {
            $owner = DB::table('customer_service_routes')->where('id', $row['service_route_id'])->value('route_name') ?? $owner;
        }
        $own = collect(['plate', 'full_name', 'company_name', 'document_name', 'name', 'title', 'route_name', 'institution_name', 'stop_name', 'penalty_article', 'maintenance_type', 'period_month', 'season', 'kind', 'type'])
            ->map(fn ($key) => $row[$key] ?? null)->first(fn ($value) => filled($value));
        $date = collect(['date', 'trip_date', 'penalty_date', 'service_date', 'payment_date', 'happened_at', 'installed_at'])->map($day)->first(fn ($value) => $value);

        return mb_substr(collect([$owner, $own, $date])->filter()->unique()->implode(' · ') ?: '#'.$model->getKey(), 0, 190);
    }

    /** Kullanıcının görebileceği kutu: yalnız yetkili olduğu modüller. */
    public static function visible(User $user): Builder
    {
        $types = collect(config('trash.types'))->filter(fn ($type) => $user->hasPermission($type['permission']))->keys();

        return TrashItem::where('company_id', $user->company_id)->whereIn('model_type', $types);
    }

    /** Önizleme: bu kayıt neydi? */
    public static function describe(TrashItem $item): array
    {
        $row = $item->data;
        $lines = [];
        foreach (config('trash.fields') as $column => $label) {
            $value = $row[$column] ?? null;
            if (! filled($value) || isset($lines[$label])) {
                continue;
            }
            if ($reference = config("trash.references.{$column}")) {
                $value = DB::table($reference[0])->where('id', $value)->value($reference[1]);
            } elseif ($column === 'service_route_id') {
                $value = DB::table('customer_service_routes')->where('id', $value)->value('route_name');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $value)) {
                $value = Carbon::parse($value)->format('d.m.Y');
            } elseif (in_array($label, ['Tutar', 'Net maaş', 'Masraf'], true)) {
                $value = number_format((float) $value, 2, ',', '.').' ₺';
            } elseif ($label === 'Km') {
                $value = number_format((float) $value, 0, ',', '.');
            }
            if (filled($value)) {
                $lines[$label] = (string) $value;
            }
        }
        if (! empty($row['documentable_type']) && $owner = self::morphOwner($row)) {
            $lines = [$owner[0] => $owner[1] ?? 'Silinmiş'] + $lines;
        }

        $files = collect(config('trash.files'))->map(fn ($column) => $row[$column] ?? null)->filter()
            ->map(fn ($path) => ['url' => asset('storage/'.$path), 'is_image' => (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $path), 'exists' => Storage::disk('public')->exists($path)])->values();

        $counts = $item->is_soft
            ? self::children((new $item->model_type)->getTable())
                ->mapWithKeys(fn ($link) => [$link['table'] => DB::table($link['table'])->where($link['column'], $item->model_id)->count()])
            : collect($item->related)->where('kind', 'rows')->groupBy('table')->map(fn ($group) => $group->sum(fn ($part) => count($part['rows'])));

        return [
            'lines' => $lines,
            'files' => $files->all(),
            'with' => $counts->filter(fn ($count, $table) => $count && config("trash.tables.{$table}"))
                ->map(fn ($count, $table) => $count.' '.config("trash.tables.{$table}"))->values()->all(),
            'note' => $item->model_type === Vehicle::class ? 'Araç geri gelince şoförünü yeniden atamanız gerekir.' : null,
        ];
    }

    public static function restore(TrashItem $item): void
    {
        $table = (new $item->model_type)->getTable();
        $row = $item->data;
        self::checkOwner($item, $row);

        if ($item->model_type === Vehicle::class && Vehicle::wherePlateIs($row['plate'])->whereKeyNot($item->model_id)->exists()) {
            throw new RuntimeException($row['plate'].' plakasıyla yeni bir araç kayıtlı. Önce onun plakasını düzeltin ya da silin.');
        }

        try {
            DB::transaction(function () use ($item, $table, $row) {
                if ($item->is_soft) {
                    if (! DB::table($table)->where('id', $item->model_id)->update(['deleted_at' => null, 'updated_at' => now()])) {
                        throw new RuntimeException('Bu kayıt veritabanında bulunamadı.');
                    }
                } elseif (! DB::table($table)->where('id', $item->model_id)->exists()) {
                    DB::table($table)->insert(self::fit($table, $row));
                    self::putBack($item->related ?? []);
                }
                self::afterRestore($item);
                $item->delete();
            });
        } catch (UniqueConstraintViolationException) {
            throw new RuntimeException('Aynı bilgilerle yeni bir kayıt eklenmiş. Önce onu silin veya değiştirin.');
        }

        ActivityLog::create([
            'company_id' => $item->company_id, 'user_id' => auth()->id(), 'module' => 'trash', 'action' => 'restored',
            'subject_type' => $item->model_type, 'subject_id' => $item->model_id, 'title' => $item->type()['label'].' Geri Getirildi',
            'description' => "{$item->title} geri dönüşüm kutusundan geri getirildi.", 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(),
        ]);
    }

    /** Bağlı olduğu araç, personel vb. de silinmişse önce o geri gelmeli. */
    private static function checkOwner(TrashItem $item, array $row): void
    {
        $column = $item->type()['owner'] ?? null;
        if (! $column || empty($row[$column])) {
            return;
        }
        if ($column === 'documentable_id') {
            if (! class_exists($row['documentable_type'])) {
                return;
            }
            [$table, $label] = [(new $row['documentable_type'])->getTable(), config("trash.types.{$row['documentable_type']}.label", 'Bağlı kayıt')];
        } elseif ($column === 'service_route_id') {
            [$table, $label] = [$item->model_type === \App\Models\Trip::class ? 'customer_service_routes' : 'service_routes', 'Hat'];
        } else {
            [$table, , $label] = config("trash.references.{$column}");
        }
        $owner = DB::table($table)->where('id', $row[$column])->first();
        if (! $owner || ! empty($owner->deleted_at)) {
            throw new RuntimeException("Bu kaydın bağlı olduğu {$label} de silinmiş. Önce kutudan onu geri getirin.");
        }
    }

    private static function afterRestore(TrashItem $item): void
    {
        if ($item->model_type === \App\Models\Fleet\VehicleImage::class && ! empty($item->data['is_featured'])) {
            DB::table('vehicle_images')->where('vehicle_id', $item->data['vehicle_id'])->where('id', '!=', $item->model_id)->update(['is_featured' => false]);
        }
        if ($item->model_type === FuelStationPayment::class && $station = FuelStation::find($item->data['fuel_station_id'])) {
            app(\App\Http\Controllers\FuelStationController::class)->recalculateStationFuels($station);
        }
    }

    /** @return array{0: string, 1: ?string}|null */
    private static function morphOwner(array $row): ?array
    {
        $type = config("trash.types.{$row['documentable_type']}");
        if (! $type) {
            return null;
        }
        $owner = DB::table((new $row['documentable_type'])->getTable())->where('id', $row['documentable_id'])->first();

        return [$type['label'], $owner->plate ?? $owner->full_name ?? $owner->company_name ?? null];
    }

    /** Veritabanının silinen kayıtla birlikte sileceği (CASCADE) ya da bağını koparacağı (SET NULL) satırlar. */
    private static function dependents(string $table, array $ids, int $depth = 0): array
    {
        $parts = [];
        foreach ($depth < 5 ? self::children($table) : [] as $link) {
            $query = DB::table($link['table'])->whereIn($link['column'], $ids);
            if ($link['on_delete'] === 'cascade') {
                $rows = $query->get()->map(fn ($row) => (array) $row)->all();
                if ($rows) {
                    $parts[] = ['kind' => 'rows', 'table' => $link['table'], 'rows' => $rows];
                    $childIds = array_values(array_filter(array_column($rows, 'id')));
                    array_push($parts, ...($childIds ? self::dependents($link['table'], $childIds, $depth + 1) : []));
                }
            } elseif ($link['on_delete'] === 'set null' && Schema::hasColumn($link['table'], 'id')) {
                foreach ($query->get(['id', $link['column'].' as parent'])->groupBy('parent') as $parent => $rows) {
                    $parts[] = ['kind' => 'link', 'table' => $link['table'], 'column' => $link['column'], 'to' => $parent, 'ids' => $rows->pluck('id')->all()];
                }
            }
        }

        return $parts;
    }

    private static function putBack(array $parts): void
    {
        foreach ($parts as $part) {
            if ($part['kind'] === 'rows') {
                foreach (array_chunk($part['rows'], 200) as $rows) {
                    DB::table($part['table'])->insertOrIgnore(array_map(fn ($row) => self::fit($part['table'], $row), $rows));
                }
            } else {
                foreach (array_chunk($part['ids'], 500) as $ids) {
                    DB::table($part['table'])->whereIn('id', $ids)->whereNull($part['column'])->update([$part['column'] => $part['to']]);
                }
            }
        }
    }

    /** Silindikten sonra kaldırılmış sütunları atar, artık olmayan yan kayıtlara verilen bağları boşaltır. */
    private static function fit(string $table, array $row): array
    {
        $row = array_intersect_key($row, array_flip(Schema::getColumnListing($table)));
        foreach (self::links()->where('table', $table)->where('on_delete', 'set null') as $link) {
            if (! empty($row[$link['column']]) && ! DB::table($link['parent'])->where('id', $row[$link['column']])->exists()) {
                $row[$link['column']] = null;
            }
        }

        return $row;
    }

    private static function children(string $table): Collection
    {
        return self::links()->where('parent', $table);
    }

    /** Veritabanındaki bütün yabancı anahtarlar. */
    private static function links(): Collection
    {
        $read = function () {
            if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
                return collect(DB::select('select k.TABLE_NAME as t, k.COLUMN_NAME as c, k.REFERENCED_TABLE_NAME as p, r.DELETE_RULE as d
                    from information_schema.KEY_COLUMN_USAGE k join information_schema.REFERENTIAL_CONSTRAINTS r
                    on r.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA and r.CONSTRAINT_NAME = k.CONSTRAINT_NAME and r.TABLE_NAME = k.TABLE_NAME
                    where k.TABLE_SCHEMA = database() and k.REFERENCED_COLUMN_NAME = ?', ['id']))
                    ->map(fn ($r) => ['table' => $r->t, 'column' => $r->c, 'parent' => $r->p, 'on_delete' => strtolower($r->d)])->all();
            }

            return collect(Schema::getTableListing(schemaQualified: false))->flatMap(fn ($table) => collect(Schema::getForeignKeys($table))
                ->map(fn ($key) => ['table' => $table, 'column' => $key['columns'][0], 'parent' => $key['foreign_table'], 'on_delete' => strtolower($key['on_delete'])]))->all();
        };

        return collect(app()->runningUnitTests() ? $read() : Cache::remember('trash:links', 3600, $read));
    }
}
