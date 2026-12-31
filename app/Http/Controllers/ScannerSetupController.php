<?php

namespace App\Http\Controllers;

use ZipArchive;

/** "Tara" düğmesinin bilgisayara bağlı tarayıcıya erişmesini sağlayan küçük programın kurulum paketi. */
class ScannerSetupController extends Controller
{
    public function __invoke()
    {
        $tmp = tempnam(sys_get_temp_dir(), 'tarayici');
        $zip = new ZipArchive;
        abort_if($zip->open($tmp, ZipArchive::OVERWRITE) !== true, 500, 'Kurulum paketi hazırlanamadı.');
        $windows = fn (string $text) => preg_replace('/\r?\n/', "\r\n", $text);
        foreach (['kur.cmd', 'kaldir.cmd', 'CelebiTarayici.ps1'] as $file) {
            $zip->addFromString("CelebiTarayici/{$file}", $windows(file_get_contents(resource_path("scanner/{$file}"))));
        }
        $zip->addFromString('CelebiTarayici/OKUBENI.txt', $windows("MEHMET CELEBI TURIZM - Tarayici kurulumu\n\n1. Zip dosyasini masaustune cikarin.\n2. Cikan klasordeki kur.cmd dosyasina cift tiklayin.\n   Windows uyarirsa: Ek bilgi > Yine de calistir.\n3. Programa donup sayfayi yenileyin.\n\nKaldirmak icin kaldir.cmd dosyasini calistirin.\n"));
        $zip->close();

        return response()->download($tmp, 'Celebi_Tarayici_Kurulum.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
