<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/** cPanel'de terminal olmadığı için yöneticinin tarayıcıdan çalıştırdığı bakım işlemleri. */
class SystemMaintenanceController extends Controller
{
    public function migrate(): Response
    {
        Artisan::call('migrate', ['--force' => true]);

        return $this->plain("Veritabanı güncellemeleri tamamlandı.\n\n".Artisan::output());
    }

    public function clearCache(): Response
    {
        Artisan::call('optimize:clear');
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        return $this->plain('Önbellek temizlendi.');
    }

    private function plain(string $text): Response
    {
        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
