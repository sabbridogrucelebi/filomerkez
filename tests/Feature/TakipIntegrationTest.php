<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TakipIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'takip.anahtar_ozeti' => hash('sha256', 'dogru'), 'maas.firma_id' => 2]);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE vehicles (id INTEGER PRIMARY KEY, company_id INTEGER, plate TEXT, is_active INTEGER, current_km INTEGER, inspection_date TEXT, insurance_end_date TEXT, kasko_end_date TEXT, engine_no TEXT, min_km_per_liter REAL, deleted_at TEXT)');
        DB::statement('CREATE TABLE fuels (id INTEGER PRIMARY KEY, vehicle_id INTEGER, company_id INTEGER, km INTEGER, liters REAL, total_cost REAL, date TEXT)');
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, company_id INTEGER, documentable_type TEXT, documentable_id INTEGER, document_type TEXT, end_date TEXT, archived_at TEXT, created_at TEXT)');
        DB::statement('CREATE TABLE vehicle_maintenance_settings (vehicle_id INTEGER, company_id INTEGER, oil_change_interval_km INTEGER, under_lubrication_interval_km INTEGER)');
        DB::statement('CREATE TABLE vehicle_maintenances (id INTEGER PRIMARY KEY, vehicle_id INTEGER, company_id INTEGER, km INTEGER, maintenance_type TEXT, title TEXT, status TEXT, service_date TEXT, next_service_km INTEGER, next_service_date TEXT)');
    }

    public function test_key_is_required(): void
    {
        $this->getJson('/api/entegrasyon/takip/araclar')->assertStatus(401);
        $this->getJson('/api/entegrasyon/takip/araclar', ['X-Takip-Anahtari' => 'yanlis'])->assertStatus(401);
        config(['takip.anahtar_ozeti' => '']);
        $this->getJson('/api/entegrasyon/takip/araclar', ['X-Takip-Anahtari' => ''])->assertStatus(503);
    }

    public function test_card_has_only_the_agreed_fields(): void
    {
        DB::table('vehicles')->insert([
            ['id' => 1, 'company_id' => 2, 'plate' => '42 ABC 01', 'is_active' => 1, 'current_km' => 1000, 'inspection_date' => '2026-01-01', 'insurance_end_date' => '2027-03-01', 'kasko_end_date' => null, 'engine_no' => 'GIZLI'],
            ['id' => 2, 'company_id' => 2, 'plate' => '42 BOS 02', 'is_active' => 1, 'current_km' => null, 'inspection_date' => null, 'insurance_end_date' => null, 'kasko_end_date' => null, 'engine_no' => null],
            ['id' => 3, 'company_id' => 9, 'plate' => '06 BASKA 1', 'is_active' => 1, 'current_km' => 5, 'inspection_date' => null, 'insurance_end_date' => null, 'kasko_end_date' => null, 'engine_no' => null],
        ]);
        DB::table('vehicles')->where('id', 1)->update(['min_km_per_liter' => 12.5]);
        DB::table('vehicles')->where('id', 2)->update(['min_km_per_liter' => 0]);
        DB::table('fuels')->insert([
            ['id' => 1, 'vehicle_id' => 1, 'company_id' => 2, 'km' => 1500, 'liters' => 40, 'total_cost' => 1, 'date' => '2026-12-01'],
            ['id' => 2, 'vehicle_id' => 1, 'company_id' => 2, 'km' => 2000, 'liters' => 50, 'total_cost' => 1, 'date' => '2026-12-10'],
        ]);
        DB::table('documents')->insert(['company_id' => 2, 'documentable_type' => \App\Models\Fleet\Vehicle::class, 'documentable_id' => 1, 'document_type' => 'Muayene', 'end_date' => '2027-06-01']);
        DB::table('vehicle_maintenance_settings')->insert(['vehicle_id' => 1, 'company_id' => 2, 'oil_change_interval_km' => 1000, 'under_lubrication_interval_km' => 0]);
        DB::table('vehicle_maintenances')->insert(['vehicle_id' => 1, 'company_id' => 2, 'km' => 1200, 'maintenance_type' => 'YAĞ BAKIMI', 'status' => 'completed', 'service_date' => '2026-11-01']);

        $rows = $this->getJson('/api/entegrasyon/takip/araclar', ['X-Takip-Anahtari' => 'dogru'])->assertOk()->json('data.vehicles');
        $this->assertCount(2, $rows);
        $this->assertEquals([
            'plate' => '42 ABC 01', 'km' => 2000, 'km_date' => '2026-12-10',
            'fuel' => ['date' => '2026-12-10', 'liters' => 50, 'km_per_liter' => 10],
            'min_km_per_liter' => 12.5,
            'inspection' => '2027-06-01', 'insurance' => '2027-03-01', 'kasko' => null,
            'maintenance' => [['type' => 'YAĞ BAKIMI', 'remaining_km' => 200, 'date' => null]],
        ], $rows[0]);
        $this->assertNull($rows[1]['km']);
        $this->assertNull($rows[1]['fuel']);
        $this->assertNull($rows[1]['min_km_per_liter']);
        $this->assertSame([], $rows[1]['maintenance']);
    }
}
