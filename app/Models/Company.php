<?php

namespace App\Models;

use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use App\Enums\CompanyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class Company extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'phone',
        'email',
        'tax_no',
        'city',
        'address',
        'status',
        'is_active',
        'license_type',
        'license_expires_at',
        'max_vehicles',
        'max_users',
        'logo_path',
        'is_driver_invite_active',
    ];

    protected $casts = [
        'is_active'               => 'boolean',
        'is_driver_invite_active' => 'boolean',
        'status'                  => CompanyStatus::class,
        'license_expires_at' => 'datetime',
        'max_vehicles'       => 'integer',
        'max_users'          => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | BOOT & EVENTS
    |--------------------------------------------------------------------------
    */

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($company) {
            if ($company->isDirty('status')) {
                $company->is_active = in_array($company->status, [CompanyStatus::Active, CompanyStatus::Trial], true);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function serviceRoutes(): HasMany
    {
        return $this->hasMany(ServiceRoute::class);
    }

    public function routeStops(): HasMany
    {
        return $this->hasMany(RouteStop::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->where(function($query) {
                $query->whereNull('ends_at')
                      ->orWhere('ends_at', '>', now());
            })
            ->with('plan')
            ->first();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function fuels(): HasMany
    {
        return $this->hasMany(Fuel::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CompanyModule::class);
    }

    /*
    |--------------------------------------------------------------------------
    | TEK FİRMA (Mehmet Çelebi Turizm)
    |--------------------------------------------------------------------------
    */

    /**
     * Sistemin sahibi olan firmanın kayıt numaraları.
     * Bulunamazsa boş döner ve hiçbir firma kapatılmaz; böylece kimse yanlışlıkla dışarıda kalmaz.
     */
    public static function ownIds(): array
    {
        if (app()->bound('company.own_ids')) {
            return app('company.own_ids');
        }

        try {
            $names = self::query()->pluck('name', 'id')->map(fn ($name) => Str::slug((string) $name));
        } catch (QueryException) {
            return [];
        }

        $configured = (int) config('company.own_id');
        $own = $names->has($configured)
            ? collect([$configured])
            : $names->filter(fn ($name) => str_contains($name, 'mehmet-celebi'))->keys();
        if ($own->isEmpty()) {
            $own = $names->filter(fn ($name) => str_contains($name, 'celebi'))->keys();
        }

        $ids = $own->map(fn ($id) => (int) $id)->values()->all();
        if ($ids) {
            app()->instance('company.own_ids', $ids);
        }

        return $ids;
    }

    /** Erişimi kapatılmış başka bir firma mı? Verisi korunur, yalnızca kullanılamaz. */
    public static function isClosedId(int|string|null $id): bool
    {
        $own = self::ownIds();

        return $id !== null && $own !== [] && !in_array((int) $id, $own, true);
    }

    public function isClosed(): bool
    {
        return self::isClosedId($this->id);
    }

    /** Paket kotası yalnızca eski SaaS düzeninde geçerlidir. */
    public function hasPackageQuota(): bool
    {
        return !in_array((int) $this->id, self::ownIds(), true);
    }

    /*
    |--------------------------------------------------------------------------
    | LICENSE HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Lisans aktif mi kontrol eder.
     */
    public function isLicenseActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Sistem tek firmaya ait: kendi firmamızda süre sınırı yok, diğerleri kapalı
        if ($own = self::ownIds()) {
            return in_array((int) $this->id, $own, true);
        }

        // Yeni abonelik sistemine göre kontrol et
        $subscription = $this->activeSubscription();
        if ($subscription) {
            return true;
        }

        // Eski sistem desteği (Geçiş aşaması için)
        if (is_null($this->license_expires_at)) {
            return false; // Yeni sistemde null değil, aktif abonelik olmalı
        }

        return $this->license_expires_at->isFuture();
    }

    /**
     * Lisans süresi kaç gün kaldı?
     */
    public function licenseDaysRemaining(): ?int
    {
        if (is_null($this->license_expires_at)) {
            return null; // süresiz
        }

        $days = (int) now()->startOfDay()->diffInDays($this->license_expires_at->startOfDay(), false);

        return max(0, $days);
    }

    /*
    |--------------------------------------------------------------------------
    | MODULE HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Firma bu modüle erişebilir mi?
     */
    public function hasModule(string $moduleKey): bool
    {
        if (!$this->relationLoaded('modules')) {
            $this->load('modules');
        }

        $module = $this->modules->firstWhere('module_key', $moduleKey);

        if (!$module) {
            return false;
        }

        return $module->isAvailable();
    }

    /**
     * Firmaya tüm modülleri aktif olarak ata.
     */
    public function activateAllModules(): void
    {
        foreach (CompanyModule::ALL_MODULES as $key => $label) {
            $this->modules()->updateOrCreate(
                ['module_key' => $key],
                ['is_active' => true, 'expires_at' => null]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | QUOTA HELPERS
    |--------------------------------------------------------------------------
    */

    public function canAddVehicle(): bool
    {
        $limit = $this->max_vehicles;
        $subscription = $this->activeSubscription();
        
        if ($subscription && $subscription->plan) {
            $limit = $subscription->plan->max_vehicles;
        }

        return $this->vehicles()->count() < $limit;
    }

    public function canAddUser(): bool
    {
        $limit = $this->max_users;
        $subscription = $this->activeSubscription();

        if ($subscription && $subscription->plan) {
            $limit = $subscription->plan->max_users;
        }

        return $this->users()->count() < $limit;
    }
}