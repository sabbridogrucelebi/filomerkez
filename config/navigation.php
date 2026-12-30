<?php

return [
    'items' => [
        ['route' => 'dashboard', 'group' => 'Genel', 'image' => 'assets/emoji/house.webp', 'label' => 'Ana Sayfa', 'sub' => 'Genel Bakış', 'module' => null, 'permission' => 'dashboard.view'],
        ['route' => 'vehicles.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/oncoming-automobile.webp', 'label' => 'Araçlar', 'sub' => 'Filo Yönetimi', 'module' => 'vehicles', 'permission' => 'vehicles.view'],
        ['group' => 'Operasyon', 'url' => 'https://filotakip.mehmetcelebiturizm.com/', 'target' => '_blank', 'image' => 'assets/emoji/satellite.webp', 'label' => 'Araç Takip', 'sub' => 'Canlı İzleme', 'module' => 'vehicles', 'permission' => 'vehicle_tracking.view'],
        ['route' => 'drivers.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/construction-worker.webp', 'label' => 'Personeller', 'sub' => 'Personel Yönetimi', 'module' => 'drivers', 'permission' => 'drivers.view'],
        ['route' => 'maintenances.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/hammer-and-wrench.webp', 'label' => 'Bakım / Tamir', 'sub' => 'Servis ve Bakım', 'module' => 'maintenances', 'permission' => 'maintenances.view'],
        ['route' => 'fuels.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/fuel-pump.webp', 'label' => 'Yakıt', 'sub' => 'Yakıt Takibi', 'module' => 'fuels', 'permission' => 'fuels.view'],
        ['route' => 'traffic-penalties.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/police-car-light.webp', 'label' => 'Trafik Cezaları', 'sub' => 'Yasal ve Uyumluluk', 'module' => 'traffic_penalties', 'permission' => 'penalties.view'],
        ['route' => 'trips.index', 'group' => 'Operasyon', 'image' => 'assets/emoji/high-speed-train.webp', 'label' => 'Puantaj / Sefer', 'sub' => 'Operasyon Kayıtları', 'module' => 'trips', 'permission' => 'trips.view'],
        ['route' => 'payrolls.index', 'group' => 'Finans', 'image' => 'assets/emoji/money-with-wings.webp', 'label' => 'Maaşlar', 'sub' => 'Finansal Kayıtlar', 'module' => 'payrolls', 'permission' => 'payrolls.view'],
        ['route' => 'expenses.index', 'group' => 'Finans', 'image' => 'assets/emoji/receipt.webp', 'label' => 'Muhasebe / Giderler', 'sub' => 'Finans Yönetimi', 'module' => null, 'permission' => 'expenses.view'],
        ['route' => 'customers.index', 'group' => 'Finans', 'image' => 'assets/emoji/handshake.webp', 'label' => 'Müşteriler', 'sub' => 'Müşteri Yönetimi', 'module' => 'customers', 'permission' => 'customers.view'],
        ['route' => 'company-documents.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/file-cabinet.webp', 'label' => 'Şirket Evrakları', 'sub' => 'Kurumsal Belgeler', 'module' => null, 'permission' => 'company_documents.view'],
        ['route' => 'tenders.index', 'group' => 'Finans', 'image' => 'assets/emoji/open-book.webp', 'label' => 'İhaleler', 'sub' => 'İhale & Sözleşmeler', 'module' => null, 'permission' => 'tenders.view'],
        ['route' => 'reports.index', 'group' => 'Finans', 'image' => 'assets/emoji/chart-increasing.webp', 'label' => 'Raporlar', 'sub' => 'Analiz Merkezi', 'module' => 'reports', 'permission' => 'reports.view'],
        ['route' => 'chat.index', 'group' => 'Genel', 'image' => 'assets/emoji/speech-balloon.webp', 'label' => 'Mesajlar', 'sub' => 'İletişim & Sohbet', 'module' => null, 'permission' => 'chat.view'],
        ['route' => 'activity-logs.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/scroll.webp', 'label' => 'İşlem Kayıtları', 'sub' => 'Aktivite Kayıtları', 'module' => null, 'permission' => 'logs.view'],
        ['route' => 'company-users.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/busts-in-silhouette.webp', 'label' => 'Kullanıcılar', 'sub' => 'Erişim Kontrolü', 'module' => null, 'permission' => 'company_users.view'],
        ['route' => 'support-tickets.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/megaphone.webp', 'label' => 'Destek', 'sub' => 'Yardım Masası', 'module' => null, 'permission' => 'support.view'],
        ['route' => 'pilotcell.dashboard', 'group' => 'Operasyon', 'image' => 'assets/emoji/mobile-phone-with-arrow.webp', 'label' => 'PilotCell', 'sub' => 'Servis Takip Sistemi', 'module' => 'pilotcell', 'permission' => 'pilotcell.view'],
        ['route' => 'company-settings.edit', 'group' => 'Yönetim', 'image' => 'assets/emoji/gear.webp', 'label' => 'Ayarlar', 'sub' => 'Sistem Yapılandırması', 'module' => null, 'permission' => 'settings.view'],
        ['route' => 'backups.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/floppy-disk.webp', 'label' => 'Yedeklemeler', 'sub' => 'Veri Güvenliği', 'module' => null, 'permission' => 'backups.view'],
        ['route' => 'trash.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/wastebasket.webp', 'label' => 'Geri Dönüşüm', 'sub' => 'Silinen Kayıtlar', 'module' => null, 'permission' => 'trash.view'],
        ['route' => 'telegram-kasko.index', 'group' => 'Yönetim', 'image' => 'assets/emoji/airplane.webp', 'label' => 'Telegram', 'sub' => 'Uyarı Merkezi', 'module' => null, 'permission' => 'telegram.manage'],
    ],
];
