<?php

return [
    /*
     | Sistem yalnızca Mehmet Çelebi Turizm'e aittir. Firma normalde adından bulunur;
     | OWN_COMPANY_ID verilirse o kayıt esas alınır. Diğer firmaların verisi durur, girişi kapalıdır.
     */
    'brand' => 'Mehmet Çelebi Turizm',
    'own_id' => env('OWN_COMPANY_ID'),
];
