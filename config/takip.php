<?php

/*
 | Çelebi Takip (araç takip) bağlantısı
 | Takip programı araçların km, son yakıt, belge ve bakım bilgilerini kullanıcı girişi olmadan okur;
 | takipte araca yazılan şoförü gönderir, şoför burada da değişir (app/Services/TakipDriverSync.php).
 | Burada anahtarın kendisi değil SHA-256 özeti durur; anahtar yalnızca takip sunucusundadır.
 | Bağlantıyı kapatmak için .env içine TAKIP_ANAHTAR_OZETI= (boş) yazmak yeterlidir.
 */
return [
    'anahtar_ozeti' => env('TAKIP_ANAHTAR_OZETI', 'f215a7b7b0c445880853cd1648204d00017e1fd13f26d7d9525eadfdba0f6cdd'),
];
