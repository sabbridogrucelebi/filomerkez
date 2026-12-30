<?php

use App\Models as M;

// Geri dönüşüm kutusuna giren kayıtlar: ad, 3B ikon, görmek için gereken yetki, bağlı olduğu kayıt (sütun)
return [
    'types' => [
        M\Fleet\Vehicle::class => ['label' => 'Araç', 'icon' => 'oncoming-automobile', 'permission' => 'vehicles.view'],
        M\Fleet\Driver::class => ['label' => 'Personel', 'icon' => 'man-pilot', 'permission' => 'drivers.view'],
        M\Customer::class => ['label' => 'Müşteri', 'icon' => 'handshake', 'permission' => 'customers.view'],
        M\Document::class => ['label' => 'Belge', 'icon' => 'page-facing-up', 'permission' => 'documents.view', 'owner' => 'documentable_id'],
        M\Fleet\VehicleImage::class => ['label' => 'Araç fotoğrafı', 'icon' => 'camera-with-flash', 'permission' => 'vehicles.view', 'owner' => 'vehicle_id'],
        M\Fuel::class => ['label' => 'Yakıt kaydı', 'icon' => 'fuel-pump', 'permission' => 'fuels.view', 'owner' => 'vehicle_id'],
        M\VehicleMaintenance::class => ['label' => 'Bakım kaydı', 'icon' => 'hammer-and-wrench', 'permission' => 'maintenances.view', 'owner' => 'vehicle_id'],
        M\VehicleTire::class => ['label' => 'Lastik kaydı', 'icon' => 'lastik', 'permission' => 'maintenances.view', 'owner' => 'vehicle_id'],
        M\VehicleAccident::class => ['label' => 'Hasar kaydı', 'icon' => 'police-car-light', 'permission' => 'maintenances.view', 'owner' => 'vehicle_id'],
        M\TrafficPenalty::class => ['label' => 'Trafik cezası', 'icon' => 'police-car-light', 'permission' => 'penalties.view', 'owner' => 'vehicle_id'],
        M\Trip::class => ['label' => 'Sefer', 'icon' => 'tear-off-calendar', 'permission' => 'trips.view', 'owner' => 'service_route_id'],
        M\CustomerServiceRoute::class => ['label' => 'Servis hattı', 'icon' => 'bus-stop', 'permission' => 'customers.view', 'owner' => 'customer_id'],
        M\Payroll::class => ['label' => 'Maaş kaydı', 'icon' => 'money-with-wings', 'permission' => 'payrolls.view', 'owner' => 'driver_id'],
        M\Leave::class => ['label' => 'İzin', 'icon' => 'calendar', 'permission' => 'payrolls.view', 'owner' => 'driver_id'],
        M\Expense::class => ['label' => 'Gider', 'icon' => 'receipt', 'permission' => 'expenses.view'],
        M\CustomerContract::class => ['label' => 'Sözleşme', 'icon' => 'page-with-curl', 'permission' => 'customers.view', 'owner' => 'customer_id'],
        M\CustomerJointVenture::class => ['label' => 'İş ortağı', 'icon' => 'briefcase', 'permission' => 'customers.view', 'owner' => 'customer_id'],
        M\FuelStation::class => ['label' => 'Yakıt istasyonu', 'icon' => 'oil-drum-3d', 'permission' => 'fuel_stations.view'],
        M\FuelStationPayment::class => ['label' => 'İstasyon ödemesi', 'icon' => 'money-bag', 'permission' => 'fuel_stations.view', 'owner' => 'fuel_station_id'],
        M\Tender::class => ['label' => 'İhale', 'icon' => 'classical-building', 'permission' => 'tenders.view'],
        M\TenderRecord::class => ['label' => 'İhale kaydı', 'icon' => 'open-book', 'permission' => 'tenders.view', 'owner' => 'tender_id'],
        M\Mechanic::class => ['label' => 'Usta', 'icon' => 'wrench', 'permission' => 'maintenances.view'],
        M\User::class => ['label' => 'Kullanıcı', 'icon' => 'busts-in-silhouette', 'permission' => 'company_users.view'],
        M\InsurerAccount::class => ['label' => 'Sigortacı hesabı', 'icon' => 'shield', 'permission' => 'company_users.view'],
        M\ServiceRoute::class => ['label' => 'Servis rotası', 'icon' => 'bus-stop', 'permission' => 'trips.view', 'owner' => 'customer_id'],
        M\RouteStop::class => ['label' => 'Durak', 'icon' => 'pushpin', 'permission' => 'trips.view', 'owner' => 'service_route_id'],
        M\Geofence::class => ['label' => 'Takip bölgesi', 'icon' => 'satellite', 'permission' => 'vehicle_tracking.view'],
        M\VehicleAlarm::class => ['label' => 'Takip alarmı', 'icon' => 'satellite', 'permission' => 'vehicle_tracking.view', 'owner' => 'vehicle_id'],
        M\WorkSchedule::class => ['label' => 'Çalışma saati', 'icon' => 'satellite', 'permission' => 'vehicle_tracking.view'],
        M\PilotCell\PcRoute::class => ['label' => 'Öğrenci servisi', 'icon' => 'school', 'permission' => 'pilotcell.view'],
        M\PilotCell\PcStudent::class => ['label' => 'Öğrenci', 'icon' => 'school', 'permission' => 'pilotcell.view'],
        M\PilotCell\PcStudentDebt::class => ['label' => 'Öğrenci borcu', 'icon' => 'school', 'permission' => 'pilotcell.view'],
    ],

    // Önizlemede gösterilen alanlar (kayıtta olan ve dolu olanlar, bu sırayla)
    'fields' => [
        'plate' => 'Plaka', 'full_name' => 'Ad soyad', 'name' => 'Ad', 'company_name' => 'Ad', 'title' => 'Başlık', 'document_name' => 'Belge', 'document_type' => 'Belge türü',
        'brand' => 'Marka', 'model' => 'Model', 'model_year' => 'Model yılı', 'vehicle_type' => 'Araç tipi', 'vehicle_id' => 'Araç', 'driver_id' => 'Personel', 'driver_name' => 'Şoför',
        'customer_id' => 'Müşteri', 'service_route_id' => 'Hat', 'fuel_station_id' => 'İstasyon', 'station_name' => 'İstasyon', 'tender_id' => 'İhale', 'route_name' => 'Hat',
        'date' => 'Tarih', 'trip_date' => 'Tarih', 'penalty_date' => 'Ceza tarihi', 'service_date' => 'Bakım tarihi', 'payment_date' => 'Ödeme tarihi', 'happened_at' => 'Tarih', 'installed_at' => 'Takılma tarihi',
        'period_month' => 'Dönem', 'start_date' => 'Başlangıç', 'end_date' => 'Bitiş', 'type' => 'Tür', 'maintenance_type' => 'Bakım türü', 'kind' => 'Tür', 'leave_type' => 'İzin türü', 'season' => 'Mevsim', 'position' => 'Yer', 'quantity' => 'Adet', 'size' => 'Ebat',
        'penalty_no' => 'Ceza no', 'penalty_article' => 'Madde', 'penalty_location' => 'Yer', 'location' => 'Yer', 'fuel_type' => 'Yakıt', 'liters' => 'Litre', 'km' => 'Km', 'current_km' => 'Km',
        'total_cost' => 'Tutar', 'amount' => 'Tutar', 'trip_price' => 'Tutar', 'penalty_amount' => 'Tutar', 'net_salary' => 'Net maaş', 'price' => 'Tutar', 'cost' => 'Masraf',
        'phone' => 'Telefon', 'username' => 'Kullanıcı adı', 'email' => 'E-posta', 'institution_name' => 'Kurum', 'tender_date' => 'İhale tarihi', 'year' => 'Yıl', 'service_name' => 'Servis', 'address' => 'Adres',
        'description' => 'Açıklama', 'notes' => 'Not', 'created_at' => 'İlk kayıt',
    ],

    'references' => [
        'vehicle_id' => ['vehicles', 'plate', 'Araç'], 'driver_id' => ['drivers', 'full_name', 'Personel'], 'customer_id' => ['customers', 'company_name', 'Müşteri'],
        'fuel_station_id' => ['fuel_stations', 'name', 'İstasyon'], 'tender_id' => ['tenders', 'institution_name', 'İhale'],
    ],

    'files' => ['file_path', 'document_path', 'traffic_penalty_document', 'payment_receipt', 'receipt_path'],

    'tables' => [
        'fuels' => 'yakıt kaydı', 'documents' => 'belge', 'vehicle_images' => 'fotoğraf', 'vehicle_maintenances' => 'bakım kaydı', 'traffic_penalties' => 'ceza', 'trips' => 'sefer', 'payrolls' => 'maaş kaydı',
        'leaves' => 'izin', 'customer_contracts' => 'sözleşme', 'customer_service_routes' => 'servis hattı', 'customer_route_stops' => 'durak', 'route_stops' => 'durak', 'tender_records' => 'ihale kaydı',
        'fuel_station_payments' => 'ödeme', 'user_permissions' => 'yetki', 'driver_vehicle_assignments' => 'zimmet kaydı', 'vehicle_tires' => 'lastik kaydı', 'vehicle_accidents' => 'hasar kaydı', 'expenses' => 'gider',
    ],
];
