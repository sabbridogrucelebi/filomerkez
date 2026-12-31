<?php

namespace App\Models\Fleet;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Süreli fotoğraf çektirme bağlantısı. Açan kişi giriş yapmadan yalnız bu araca fotoğraf yükler.
 * Anahtar özetiyle aranır; süre, iptal ve adet sınırı her istekte denetlenir.
 */
class VehiclePhotoLink extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id'];

    protected $hidden = ['token', 'token_hash'];

    protected $attributes = ['max_uploads' => 60, 'uploads_count' => 0];

    protected $casts = ['token' => 'encrypted', 'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'done' => 'array'];

    public static function issue(Vehicle $vehicle, int $days, ?string $note): self
    {
        $token = Str::random(40);

        return self::create([
            'company_id' => $vehicle->company_id, 'vehicle_id' => $vehicle->id, 'created_by' => auth()->id(),
            'token' => $token, 'token_hash' => hash('sha256', $token), 'note' => $note, 'expires_at' => now()->addDays($days),
        ]);
    }

    public static function findByToken(string $token): ?self
    {
        return self::withoutGlobalScopes()->where('token_hash', hash('sha256', $token))->first();
    }

    /** active | expired | revoked | full */
    public function status(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'revoked',
            $this->expires_at->isPast() => 'expired',
            $this->uploads_count >= $this->max_uploads => 'full',
            default => 'active',
        };
    }

    public function url(): string
    {
        return route('photo-links.show', $this->token);
    }

    /** WhatsApp ve paylaşım için hazır ileti */
    public function message(): string
    {
        $car = trim("{$this->vehicle->plate} plakalı {$this->vehicle->brand} {$this->vehicle->model}");

        return "Merhaba,\n{$car} aracın fotoğraflarını bu bağlantıdan çeker misiniz? Ekrandaki çizgilere göre sırayla çekmeniz yeterli.\n\n{$this->url()}\n\nBağlantı {$this->expires_at->format('d.m.Y H:i')} tarihine kadar geçerli.";
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
