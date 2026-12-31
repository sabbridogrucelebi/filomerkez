<?php

namespace App\Support\Mail;

use Carbon\CarbonImmutable;

/**
 * Mehmet Çelebi Turizm kurumsal HTML e-posta şablonu (gövde + otomatik imza).
 *
 * E-posta istemcileri (Gmail, Outlook, Apple Mail, mobil) için yalnızca tablo düzeni ve satır içi stil kullanılır.
 * Logolar gerçek gönderimde CID ile maile gömülür; ayarlar ekranındaki canlı önizlemede data-URI olarak verilir.
 */
final class CorporateMailTemplate
{
    public const LOGO_WHITE = 'mct-logo-white';

    public const LOGO_COLOR = 'mct-logo-color';

    /**
     * @param  array<string, string>  $details
     * @param  list<string>  $fileNames
     * @param  array{name: string, title: string, company: string, phone: string, mobile: string, email: string, website: string, address: string, disclaimer: string}|null  $signature
     * @param  callable(string): string  $logoSrc  Logo kimliğinden (LOGO_WHITE / LOGO_COLOR) <img src> değeri üretir
     */
    public static function render(
        string $heading,
        string $bodyText,
        array $details,
        array $fileNames,
        ?array $signature,
        callable $logoSrc,
    ): string {
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif";
        $date = CarbonImmutable::now()->locale('tr')->translatedFormat('j F Y');

        // ── Özet tablosu ─────────────────────────────────────────────
        $detailsHtml = '';
        if ($details !== []) {
            $rows = '';
            $i = 0;
            foreach ($details as $label => $val) {
                $border = $i++ > 0 ? 'border-top:1px solid #e6ecf4;' : '';
                $rows .= '<tr>'
                    .'<td style="'.$border.'padding:11px 16px;font-size:12.5px;color:#64748b;font-weight:600;width:38%;vertical-align:top;">'.$e((string) $label).'</td>'
                    .'<td style="'.$border.'padding:11px 16px;font-size:13.5px;color:#0f172a;font-weight:700;vertical-align:top;">'.$e($val).'</td>'
                    .'</tr>';
            }
            $detailsHtml = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:22px 0 0;border-collapse:separate;border:1px solid #e1e8f2;border-radius:14px;background:#f8fafd;">'.$rows.'</table>';
        }

        // ── Ekli belgeler ────────────────────────────────────────────
        $filesHtml = '';
        if ($fileNames !== []) {
            $items = '';
            foreach ($fileNames as $n) {
                $items .= '<tr><td style="padding:7px 0;font-size:13px;color:#0f172a;">'
                    .'<span style="display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;border-radius:6px;background:#dbeafe;color:#0E56A4;font-size:11px;font-weight:800;margin-right:10px;">&#10003;</span>'
                    .'<strong style="font-weight:650;">'.$e($n).'</strong></td></tr>';
            }
            $filesHtml = '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:18px 0 0;border:1px solid #cfe0f7;border-radius:14px;background:#f3f8ff;">'
                .'<tr><td style="padding:14px 18px;">'
                .'<div style="font-size:11px;font-weight:800;color:#0E56A4;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:4px;">Ekli Belgeler ('.count($fileNames).')</div>'
                .'<table role="presentation" cellspacing="0" cellpadding="0">'.$items.'</table>'
                .'</td></tr></table>';
        }

        $body = trim($bodyText) !== ''
            ? '<div style="font-size:14.5px;line-height:1.7;color:#1e293b;">'.nl2br($e(trim($bodyText))).'</div>'
            : '';

        $signatureHtml = $signature !== null ? self::signature($signature, $logoSrc, $e) : '';

        return '<!doctype html><html lang="tr"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light">'
            .'<title>'.$e($heading).'</title></head>'
            .'<body style="margin:0;padding:0;background:#eef2f8;font-family:'.$font.';color:#0f172a;-webkit-font-smoothing:antialiased;">'
            // Gizli ön izleme metni ve görünmez karakter dolgusu kullanılmaz: Gmail bunları spam / oltalama işareti sayar
            .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef2f8;"><tr><td align="center" style="padding:28px 12px;">'
            .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border-radius:20px;border:1px solid #dde5f0;overflow:hidden;">'

            // Başlık bandı
            .'<tr><td bgcolor="#0e56a4" style="background:#0e56a4;background-image:linear-gradient(135deg,#0b3a78 0%,#0E56A4 100%);padding:26px 30px 24px;">'
            .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr>'
            .'<td style="vertical-align:middle;"><img src="'.$e($logoSrc(self::LOGO_WHITE)).'" width="150" height="45" alt="Mehmet Çelebi Turizm" style="display:block;border:0;width:150px;height:45px;"></td>'
            .'<td align="right" style="vertical-align:middle;font-size:12px;color:#cfe3ff;font-weight:600;">'.$e($date).'</td>'
            .'</tr></table>'
            .'<div style="margin-top:22px;font-size:21px;line-height:1.3;font-weight:800;color:#ffffff;letter-spacing:-0.2px;">'.$e($heading).'</div>'
            .'</td></tr>'
            .'<tr><td style="height:4px;line-height:4px;font-size:0;background:#60a5fa;background-image:linear-gradient(90deg,#60a5fa,#0E56A4);">&nbsp;</td></tr>'

            // Gövde
            .'<tr><td style="padding:30px 30px 8px;">'.$body.$detailsHtml.$filesHtml.'</td></tr>'

            // İmza
            .$signatureHtml

            // Alt bilgi
            .'<tr><td style="padding:16px 30px 18px;background:#f6f8fc;border-top:1px solid #e6ecf4;font-size:11px;line-height:1.6;color:#8391a7;text-align:center;">'
            .'© '.date('Y').' Mehmet Çelebi Turizm · Bu ileti Kurumsal Yönetim Sistemi üzerinden gönderilmiştir.'
            .'</td></tr>'

            .'</table></td></tr></table></body></html>';
    }

    /**
     * @param  array{name: string, title: string, company: string, phone: string, mobile: string, email: string, website: string, address: string, disclaimer: string}  $s
     * @param  callable(string): string  $logoSrc
     * @param  callable(string): string  $e
     */
    private static function signature(array $s, callable $logoSrc, callable $e): string
    {
        $link = 'color:#0f172a;text-decoration:none;';
        $line = static function (string $label, string $html) use ($e): string {
            return '<tr>'
                .'<td style="padding:2px 10px 2px 0;font-size:10.5px;font-weight:800;color:#0E56A4;letter-spacing:0.6px;text-transform:uppercase;vertical-align:top;white-space:nowrap;">'.$e($label).'</td>'
                .'<td style="padding:2px 0;font-size:12.5px;color:#0f172a;vertical-align:top;">'.$html.'</td>'
                .'</tr>';
        };

        $contacts = '';
        if (trim($s['phone']) !== '') {
            $contacts .= $line('Tel', '<a href="tel:'.$e(self::dial($s['phone'])).'" style="'.$link.'">'.$e($s['phone']).'</a>');
        }
        if (trim($s['mobile']) !== '') {
            $contacts .= $line('GSM', '<a href="tel:'.$e(self::dial($s['mobile'])).'" style="'.$link.'">'.$e($s['mobile']).'</a>');
        }
        if (trim($s['email']) !== '') {
            $contacts .= $line('E-posta', '<a href="mailto:'.$e($s['email']).'" style="'.$link.'">'.$e($s['email']).'</a>');
        }
        if (trim($s['website']) !== '') {
            $url = preg_match('~^https?://~i', $s['website']) ? $s['website'] : 'https://'.$s['website'];
            $label = preg_replace('~^https?://~i', '', $s['website']) ?? $s['website'];
            $contacts .= $line('Web', '<a href="'.$e($url).'" style="color:#0E56A4;text-decoration:none;font-weight:600;">'.$e(rtrim($label, '/')).'</a>');
        }
        if (trim($s['address']) !== '') {
            $contacts .= $line('Adres', $e($s['address']));
        }

        // İmzadaki isim: Ayarlar ekranındaki "İmzadaki Ad Soyad" kutusuna ne yazıldıysa o (boşsa firma adı öne çıkar)
        $name = trim($s['name']) !== ''
            ? '<div style="font-size:15px;font-weight:800;color:#0f172a;letter-spacing:-0.1px;">'.$e(trim($s['name'])).'</div>'
            : '';
        $company = '<div style="font-size:'.($name !== '' ? '12.5px;font-weight:700;color:#0E56A4;margin-top:2px;' : '15px;font-weight:800;color:#0f172a;').'">'.$e($s['company']).'</div>';
        $title = trim($s['title']) !== '' ? '<div style="font-size:12px;color:#64748b;margin-top:1px;">'.$e($s['title']).'</div>' : '';

        $disclaimer = trim($s['disclaimer']) !== ''
            ? '<div style="margin-top:16px;padding-top:12px;border-top:1px dashed #dbe3ee;font-size:10.5px;line-height:1.6;color:#94a3b8;">'.$e($s['disclaimer']).'</div>'
            : '';

        return '<tr><td style="padding:22px 30px 26px;">'
            .'<div style="font-size:13.5px;color:#475569;margin-bottom:16px;">Saygılarımızla,</div>'
            // Telefonda da sıkışmaması için alt alta düzen: kimlik → iletişim → logo
            .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e3eaf3;border-left:4px solid #0E56A4;border-radius:14px;background:#fbfcfe;">'
            .'<tr><td style="padding:16px 18px 4px;">'.$name.$company.$title.'</td></tr>'
            .($contacts !== '' ? '<tr><td style="padding:8px 18px 4px;"><table role="presentation" cellspacing="0" cellpadding="0">'.$contacts.'</table></td></tr>' : '')
            .'<tr><td style="padding:12px 18px 16px;">'
            .'<img src="'.$e($logoSrc(self::LOGO_COLOR)).'" width="130" height="39" alt="Mehmet Çelebi Turizm" style="display:block;border:0;width:130px;height:39px;">'
            .'</td></tr>'
            .'</table>'
            .$disclaimer
            .'</td></tr>';
    }

    private static function dial(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', $phone) ?? $phone;
    }
}
