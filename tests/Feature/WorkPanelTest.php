<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WorkPanelService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach ([
            'companies (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER)',
            'users (id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, email TEXT, role TEXT, user_type TEXT, is_active INTEGER DEFAULT 1, is_super_admin INTEGER DEFAULT 0)',
            'permissions (id INTEGER PRIMARY KEY, key TEXT)',
            'user_permissions (permission_id INTEGER, user_id INTEGER, created_at TEXT, updated_at TEXT)',
            'customers (id INTEGER PRIMARY KEY, company_id INTEGER, company_name TEXT, is_active INTEGER, deleted_at TEXT)',
            'customer_service_routes (id INTEGER PRIMARY KEY, company_id INTEGER, customer_id INTEGER, is_active INTEGER, deleted_at TEXT)',
            'trips (id INTEGER PRIMARY KEY, company_id INTEGER, service_route_id INTEGER, trip_date TEXT, trip_price REAL)',
            'drivers (id INTEGER PRIMARY KEY, company_id INTEGER, full_name TEXT, is_active INTEGER, deleted_at TEXT)',
            'documents (id INTEGER PRIMARY KEY, company_id INTEGER, documentable_type TEXT, documentable_id INTEGER, document_type TEXT, document_name TEXT, end_date TEXT, archived_at TEXT, deleted_at TEXT)',
        ] as $table) {
            DB::statement("CREATE TABLE {$table}");
        }
        DB::table('companies')->insert(['id' => 2, 'name' => 'MEHMET ÇELEBİ TURİZM', 'is_active' => 1]);
        DB::table('permissions')->insert([['id' => 1, 'key' => 'trips.view'], ['id' => 2, 'key' => 'drivers.view']]);
        Carbon::setTestNow('2026-12-28 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function panel(array $permissions): array
    {
        $id = DB::table('users')->insertGetId(['company_id' => 2, 'name' => 'Kişi', 'email' => uniqid().'@ornek.test', 'role' => 'operation', 'user_type' => 'staff']);
        foreach ($permissions as $permission) {
            DB::table('user_permissions')->insert(['user_id' => $id, 'permission_id' => $permission]);
        }
        $this->actingAs($user = User::find($id));

        return app(WorkPanelService::class)->build($user);
    }

    public function test_missing_timesheet_days_skip_weekends_and_idle_customers(): void
    {
        foreach ([1 => '2026-12-18', 2 => '2026-06-20', 3 => '2026-12-25'] as $id => $day) {
            DB::table('customers')->insert(['id' => $id, 'company_id' => 2, 'company_name' => "M{$id}", 'is_active' => 1]);
            DB::table('customer_service_routes')->insert(['id' => $id, 'company_id' => 2, 'customer_id' => $id, 'is_active' => 1]);
            DB::table('trips')->insert(['company_id' => 2, 'service_route_id' => $id, 'trip_date' => $day, 'trip_price' => 10]);
        }

        $panel = $this->panel([1]);

        // 1: 21-25 Aralık boş (5 iş günü); 2: aylardır çalışmıyor; 3: yalnız hafta sonu geçti
        $this->assertSame(['puantaj-1'], array_column($panel['tasks'], 'key'));
        $this->assertSame('5 iş günü boş', $panel['tasks'][0]['badge']);
        $this->assertSame('late', $panel['tasks'][0]['level']);
    }

    public function test_only_the_newest_document_counts_and_permissions_hide_sections(): void
    {
        DB::table('drivers')->insert([['id' => 1, 'company_id' => 2, 'full_name' => 'Ali', 'is_active' => 1], ['id' => 2, 'company_id' => 2, 'full_name' => 'Ayrılan', 'is_active' => 0]]);
        $doc = fn ($driver, $type, $end) => DB::table('documents')->insert(['company_id' => 2, 'documentable_type' => \App\Models\Fleet\Driver::class, 'documentable_id' => $driver, 'document_type' => $type, 'end_date' => $end]);
        $doc(1, 'SRC', '2026-01-01');
        $doc(1, 'SRC', '2030-01-01');
        $doc(1, 'Ehliyet', '2026-12-25');
        $doc(1, 'Sağlık', '2027-01-10');
        $doc(2, 'Ehliyet', '2026-01-01');

        $panel = $this->panel([2]);
        $this->assertSame(['Ali · Ehliyet', 'Ali · Sağlık'], array_column($panel['tasks'], 'title'));
        $this->assertSame([1, 1], [$panel['late_count'], $panel['soon_count']]);
        $this->assertNull($panel['money']);
        $this->assertSame([], $panel['station_debts']);

        $this->assertSame([], $this->panel([])['tasks']);
    }
}
