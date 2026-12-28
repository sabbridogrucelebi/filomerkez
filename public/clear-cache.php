<?php
http_response_code(404); exit; // Güvenlik: dışarıdan çalıştırılamaz (28.12.2026)

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

\Illuminate\Support\Facades\Artisan::call('optimize:clear');
echo "CACHE CLEARED SUCCESSFULLY! ALL GREEN!";
