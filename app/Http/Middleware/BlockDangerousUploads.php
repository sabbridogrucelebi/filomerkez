<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yüklenen dosyalar herkese açık diske yazıldığı için sunucuda veya tarayıcıda
 * çalışabilecek türler (php, html, betik...) hangi formdan gelirse gelsin reddedilir.
 */
class BlockDangerousUploads
{
    private const BLOCKED = '/^(php\d*|phtml|phar|phps|cgi|pl|py|sh|bash|asp|aspx|jsp|htaccess|htpasswd|ini|html?|xhtml|shtml|svgz?|js|mjs|exe|dll|bat|cmd|com|msi|scr|vbs|ps1|jar)$/i';

    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->allFiles() as $field => $value) {
            foreach ($this->flatten($value) as $file) {
                // Bordro logosu SVG olabilir; o alan yalnızca firma yöneticisine açıktır
                $svgLogo = $field === 'logo' && $request->routeIs('payrolls.settings.upload-logo') && strtolower($file->getClientOriginalExtension()) === 'svg';
                if (!$svgLogo && $this->isDangerous($file)) {
                    throw ValidationException::withMessages([$field => 'Bu dosya türü güvenlik nedeniyle yüklenemez.']);
                }
            }
        }

        return $next($request);
    }

    /** @return UploadedFile[] */
    private function flatten(mixed $value): array
    {
        return is_array($value) ? array_merge([], ...array_map(fn ($v) => $this->flatten($v), array_values($value))) : ($value instanceof UploadedFile ? [$value] : []);
    }

    private function isDangerous(UploadedFile $file): bool
    {
        // "fatura.php.pdf" gibi çift uzantılar da yakalanır
        foreach (array_slice(explode('.', $file->getClientOriginalName()), 1) as $part) {
            if (preg_match('/^(php\d*|phtml|phar|cgi|asp|aspx|jsp|htaccess)$/i', trim($part))) {
                return true;
            }
        }

        if (preg_match(self::BLOCKED, $file->getClientOriginalExtension())) {
            return true;
        }

        return $file->isValid() && (
            preg_match(self::BLOCKED, (string) $file->guessExtension())
            || str_contains((string) file_get_contents($file->getRealPath(), false, null, 0, 512), '<?php')
        );
    }
}
