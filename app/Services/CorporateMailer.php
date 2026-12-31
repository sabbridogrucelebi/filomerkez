<?php

namespace App\Services;

use App\Mail\CorporateMail;
use App\Models\GlobalSetting;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Ayarlar → Kurumsal mail ekranında tanımlanan Natro hesabıyla e-posta gönderir.
 * Bilgilerin tamamı (şifre dahil) veritabanında şifreli durur; şifre hiçbir ekrana geri yazılmaz.
 */
class CorporateMailer
{
    private const KEY = 'corporate_mail';

    public const DEFAULTS = [
        'enabled' => true, 'host' => 'mail.kurumsaleposta.com', 'port' => 465, 'encryption' => 'ssl', 'username' => '', 'password' => '',
        'from_name' => 'MEHMET ÇELEBİ TURİZM', 'reply_to' => '',
        'sign' => true, 'sign_name' => '', 'sign_title' => 'Turizm ve Taşımacılık', 'sign_phone' => '', 'sign_mobile' => '',
        'sign_website' => 'www.mehmetcelebiturizm.com', 'sign_address' => 'Konya / Türkiye',
        'sign_note' => 'Bu e-posta ve ekleri yalnızca alıcısına özeldir ve gizli bilgi içerebilir. Size yanlışlıkla ulaştıysa lütfen göndericiye bildirip iletiyi siliniz.',
    ];

    public static function settings(): array
    {
        try {
            $value = GlobalSetting::where('key', self::KEY)->value('value');

            return ($value ? json_decode(Crypt::decryptString($value), true) : []) + self::DEFAULTS;
        } catch (Throwable $e) {
            report($e);

            return self::DEFAULTS;
        }
    }

    public static function save(array $settings): void
    {
        $value = Crypt::encryptString(json_encode(array_intersect_key($settings, self::DEFAULTS) + self::settings(), JSON_UNESCAPED_UNICODE));
        GlobalSetting::updateOrCreate(['key' => self::KEY], ['value' => $value, 'group' => 'mail', 'type' => 'encrypted']);
    }

    public static function ready(): bool
    {
        $s = self::settings();

        return $s['enabled'] && $s['host'] && $s['username'] && $s['password'];
    }

    /** @return array<string, string>|null */
    public static function signature(array $s): ?array
    {
        return $s['sign'] ? array_map(strval(...), [
            'name' => $s['sign_name'], 'title' => $s['sign_title'], 'company' => $s['from_name'], 'phone' => $s['sign_phone'], 'mobile' => $s['sign_mobile'],
            'email' => $s['reply_to'] ?: $s['username'], 'website' => $s['sign_website'], 'address' => $s['sign_address'], 'disclaimer' => $s['sign_note'],
        ]) : null;
    }

    /** Sunucunun ret yanıtı (yalnız kod ve kısa metin); sorunun yerini bulmayı kolaylaştırır */
    private static function reply(string $message): string
    {
        return preg_match('/with message "(\d{3}[^"]{0,120})/', $message, $m) ? ' (Sunucu yanıtı: '.trim(preg_replace('/\s+/', ' ', $m[1])).')' : '';
    }

    /**
     * @param  list<string>  $to
     * @param  list<string>  $cc
     * @param  array<string, string>  $details
     * @param  list<array{disk: string, path: string, name: string}>  $files
     */
    public static function send(array $to, string $subject, string $heading, string $text, array $cc = [], array $details = [], array $files = []): void
    {
        if (!self::ready()) {
            throw ValidationException::withMessages(['mail' => 'Kurumsal mail hesabı henüz tanımlanmamış. Ayarlar → Kurumsal mail bölümünden tanımlayın.']);
        }
        $s = self::settings();
        config(['mail.mailers.corporate' => (config('mail.mailers.corporate') ?? []) + [
            'transport' => 'smtp', 'scheme' => $s['encryption'] === 'ssl' ? 'smtps' : 'smtp', 'host' => $s['host'], 'port' => $s['port'],
            'username' => $s['username'], 'password' => $s['password'], 'timeout' => 20,
            'auto_tls' => $s['encryption'] === 'tls', 'require_tls' => $s['encryption'] === 'tls', 'local_domain' => Str::after($s['username'], '@'),
        ]]);

        $mail = new CorporateMail(
            mailSubject: $subject, heading: $heading, bodyText: $text, sender: new Address($s['username'], $s['from_name']),
            replyToAddress: $s['reply_to'] ? new Address($s['reply_to'], $s['from_name']) : null, details: $details, files: $files, signature: self::signature($s),
        );

        try {
            Mail::mailer('corporate')->to($to)->cc(array_values(array_diff($cc, $to)))->send($mail);
        } catch (Throwable $e) {
            Log::warning('Kurumsal mail gönderilemedi: '.get_class($e).': '.Str::limit(str_replace($s['password'], '***', $e->getMessage()), 400));
            $message = strtolower($e->getMessage());
            throw ValidationException::withMessages(['mail' => match (true) {
                str_contains($message, '535') || str_contains($message, 'authenticat') => "Mail sunucusu {$s['username']} için girilen şifreyi kabul etmedi. Bu adresin webmail’e girerken kullandığınız şifresini Ayarlar → Kurumsal mail bölümüne yeniden yazıp kaydedin.".self::reply($e->getMessage()),
                str_contains($message, 'connection') || str_contains($message, 'timed out') => 'Mail sunucusuna bağlanılamadı. Sunucu adresini ve portu kontrol edin.',
                default => 'Mail gönderilemedi. Alıcı adresini ve mail ayarlarını kontrol edin.',
            }]);
        } finally {
            // Şifre ayar belleğinde kalmasın
            if (config('mail.mailers.corporate.transport') === 'smtp') {
                config(['mail.mailers.corporate' => null]);
                Mail::purge('corporate');
            }
        }
    }
}
