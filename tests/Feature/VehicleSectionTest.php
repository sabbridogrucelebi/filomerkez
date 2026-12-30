<?php

namespace Tests\Feature;

use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleSectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'company.id' => 2]);
        DB::purge('sqlite');
        foreach ([
            'trash_items (id INTEGER PRIMARY KEY, company_id INTEGER, model_type TEXT, model_id INTEGER, title TEXT, is_soft INTEGER, data TEXT, related TEXT, deleted_by INTEGER, created_at TEXT, updated_at TEXT)',
            'companies (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER)',
            'users (id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, email TEXT, role TEXT, user_type TEXT, is_active INTEGER DEFAULT 1, is_super_admin INTEGER DEFAULT 0)',
            'vehicles (id INTEGER PRIMARY KEY, company_id INTEGER, plate TEXT, brand TEXT, model TEXT, vehicle_type TEXT, model_year INTEGER, chassis_no TEXT, engine_no TEXT, license_serial_no TEXT, license_owner TEXT, notes TEXT, current_km INTEGER, is_active INTEGER DEFAULT 1, created_at TEXT, updated_at TEXT, deleted_at TEXT)',
            'drivers (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, full_name TEXT, phone TEXT, is_active INTEGER DEFAULT 1, created_at TEXT, updated_at TEXT, deleted_at TEXT)',
            'driver_vehicle_assignments (id INTEGER PRIMARY KEY, company_id INTEGER, driver_id INTEGER, vehicle_id INTEGER, assigned_at TEXT, assigned_shift TEXT, unassigned_at TEXT, unassigned_shift TEXT, notes TEXT, created_at TEXT, updated_at TEXT)',
            'fuels (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, km INTEGER, deleted_at TEXT)',
            'vehicle_maintenances (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, km INTEGER, maintenance_type TEXT, status TEXT, service_date TEXT, title TEXT, deleted_at TEXT)',
            'vehicle_maintenance_settings (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, oil_change_interval_km INTEGER, under_lubrication_interval_km INTEGER, created_at TEXT, updated_at TEXT)',
            'vehicle_images (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, file_path TEXT, sort_order INTEGER)',
            'activity_logs (id INTEGER PRIMARY KEY, company_id INTEGER, user_id INTEGER, module TEXT, action TEXT, subject_type TEXT, subject_id INTEGER, title TEXT, description TEXT, old_values TEXT, new_values TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT, updated_at TEXT)',
        ] as $table) {
            DB::statement("CREATE TABLE {$table}");
        }
        DB::table('companies')->insert(['id' => 2, 'name' => 'MEHMET ÇELEBİ TURİZM', 'is_active' => 1]);
        DB::table('users')->insert(['id' => 1, 'company_id' => 2, 'name' => 'Kişi', 'email' => 'k@ornek.test', 'role' => 'company_admin', 'user_type' => 'staff']);
        DB::table('vehicles')->insert([['id' => 1, 'company_id' => 2, 'plate' => '42 C 0149'], ['id' => 2, 'company_id' => 2, 'plate' => '42C0220']]);
        DB::table('drivers')->insert([['id' => 1, 'company_id' => 2, 'vehicle_id' => 1, 'full_name' => 'Eski Şoför'], ['id' => 2, 'company_id' => 2, 'vehicle_id' => 2, 'full_name' => 'Yeni Şoför']]);
        DB::table('driver_vehicle_assignments')->insert([
            ['company_id' => 2, 'driver_id' => 1, 'vehicle_id' => 1, 'assigned_at' => '2026-01-01'],
            ['company_id' => 2, 'driver_id' => 2, 'vehicle_id' => 2, 'assigned_at' => '2026-01-01'],
        ]);
        $this->actingAs(User::find(1));
    }

    public function test_assigning_a_driver_replaces_the_old_one_and_keeps_history(): void
    {
        $this->post('/vehicles/1/assign-driver', ['driver_id' => 2])->assertSessionHas('success');

        $this->assertNull(Driver::find(1)->vehicle_id);
        $this->assertEquals(1, Driver::find(2)->vehicle_id);
        $this->assertSame(3, DB::table('driver_vehicle_assignments')->count());
        $this->assertSame([[2, 1]], DB::table('driver_vehicle_assignments')->whereNull('unassigned_at')->get()->map(fn ($r) => [(int) $r->driver_id, (int) $r->vehicle_id])->all());
    }

    public function test_second_driver_can_join_without_removing_the_first(): void
    {
        $this->post('/vehicles/1/assign-driver', ['driver_id' => 2, 'keep_current' => 1]);

        $this->assertSame(2, Driver::where('vehicle_id', 1)->count());
    }

    public function test_deleting_a_vehicle_keeps_its_files_and_records(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('vehicle-images/a.jpg', 'x');
        DB::table('vehicle_images')->insert(['company_id' => 2, 'vehicle_id' => 1, 'file_path' => 'vehicle-images/a.jpg']);
        DB::table('fuels')->insert(['company_id' => 2, 'vehicle_id' => 1, 'km' => 10]);

        $this->delete('/vehicles/1')->assertRedirect(route('vehicles.index'));

        $this->assertSoftDeleted('vehicles', ['id' => 1]);
        Storage::disk('public')->assertExists('vehicle-images/a.jpg');
        $this->assertSame([1, 1], [DB::table('vehicle_images')->count(), DB::table('fuels')->whereNull('deleted_at')->count()]);
        $this->assertNull(Driver::find(1)->vehicle_id);
    }

    public function test_same_plate_with_different_spacing_is_rejected(): void
    {
        $this->post('/vehicles', ['plate' => '42c0149'])->assertSessionHasErrors('plate');
        $this->assertSame(2, Vehicle::count());
    }

    public function test_maintenance_alert_needs_a_known_remaining_distance(): void
    {
        DB::table('vehicles')->where('id', 1)->update(['current_km' => 99500]);
        DB::table('vehicle_maintenance_settings')->insert([
            ['company_id' => 2, 'vehicle_id' => 1, 'oil_change_interval_km' => 10000, 'under_lubrication_interval_km' => null],
            ['company_id' => 2, 'vehicle_id' => 2, 'oil_change_interval_km' => null, 'under_lubrication_interval_km' => 5000],
        ]);
        DB::table('vehicle_maintenances')->insert(['company_id' => 2, 'vehicle_id' => 1, 'km' => 90000, 'maintenance_type' => 'YAĞ BAKIMI', 'status' => 'completed', 'service_date' => '2026-01-01']);

        $this->assertSame([1], Vehicle::maintenanceAlertIds());
    }

    public function test_plate_is_always_written_with_spaces(): void
    {
        foreach (['42c0149' => '42 C 0149', '42-fmj-01' => '42 FMJ 01', ' 42  aa1245 ' => '42 AA 1245', '42ıs123' => '42 IS 123', '42 ABC 123' => '42 ABC 123'] as $typed => $expected) {
            $this->assertSame($expected, Vehicle::formatPlate($typed));
            $this->assertTrue(Vehicle::isPlate($typed));
        }
        foreach (['99 C 0149', '42 0149', '34TESTB2', 'ABC'] as $wrong) {
            $this->assertFalse(Vehicle::isPlate($wrong));
        }
        $this->assertSame('42 C 0149', (new Vehicle(['plate' => '42c0149']))->plate);
    }

    public function test_maintenance_plans_are_saved_per_vehicle_of_the_company(): void
    {
        DB::table('vehicles')->insert(['id' => 9, 'company_id' => 3, 'plate' => '06 AB 123']);
        $this->actingAs(User::find(1))->post('/vehicles/bakim-planlari', ['plans' => [1 => ['oil' => 10000, 'lube' => ''], 2 => ['oil' => '', 'lube' => ''], 9 => ['oil' => 5000]]])
            ->assertRedirect('/vehicles/bakim-planlari');

        // Boş bırakılan araca kayıt açılmaz, başka firmanın aracına dokunulmaz
        $this->assertSame([1], DB::table('vehicle_maintenance_settings')->pluck('vehicle_id')->all());
        $this->assertSame(10000, DB::table('vehicle_maintenance_settings')->value('oil_change_interval_km'));
        $this->assertNull(DB::table('vehicle_maintenance_settings')->value('under_lubrication_interval_km'));
    }

    public function test_search_stays_inside_the_company_and_permissions(): void
    {
        DB::table('vehicles')->insert(['id' => 9, 'company_id' => 3, 'plate' => '42 C 0149']);
        $search = function (string $word) {
            $this->user = User::find(1);
            $this->date = null;
            $section = ['item' => fn ($vehicle) => $vehicle->id] + $this->sections()['vehicles'];

            return $this->run($section, [$word])->all();
        };
        $service = app(\App\Services\GlobalSearch::class);
        $this->assertSame([1], $search->call($service, '42C0149'));
        $this->assertSame([1], $search->call($service, 'Eski'));
        $this->assertSame([], $search->call($service, '%'));

        $customer = User::find(1)->forceFill(['customer_id' => 5]);
        $this->actingAs($customer)->getJson('/ara?q=0149')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->getJson('/ara?q=0149')->assertUnauthorized();
    }
}
