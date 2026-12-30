<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** 28.12.2026 güvenlik taramasında kapatılan açıkların geri gelmemesi için. */
class SecurityHardeningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE companies (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER DEFAULT 1, status TEXT, license_expires_at TEXT, max_vehicles INTEGER, max_users INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE subscriptions (id INTEGER PRIMARY KEY, company_id INTEGER, status TEXT, ends_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, email TEXT, username TEXT, password TEXT, role TEXT, user_type TEXT, is_active INTEGER DEFAULT 1, is_super_admin INTEGER DEFAULT 0, profile_photo TEXT, permissions_updated_at TEXT, remember_token TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE permissions (id INTEGER PRIMARY KEY, key TEXT)');
        DB::statement('CREATE TABLE user_permissions (permission_id INTEGER, user_id INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE activity_logs (id INTEGER PRIMARY KEY, company_id INTEGER, user_id INTEGER, module TEXT, action TEXT, title TEXT, description TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, full_name TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE trash_items (id INTEGER PRIMARY KEY, company_id INTEGER, model_type TEXT, model_id INTEGER, title TEXT, is_soft INTEGER, data TEXT, related TEXT, deleted_by INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE leaves (id INTEGER PRIMARY KEY, company_id INTEGER, driver_id INTEGER, start_date TEXT, end_date TEXT, leave_type TEXT, status TEXT, notes TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::table('companies')->insert(['id' => 2, 'name' => 'MEHMET ÇELEBİ TURİZM', 'is_active' => 1]);
        foreach (['drivers.view', 'drivers.edit', 'customers.view'] as $i => $key) {
            DB::table('permissions')->insert(['id' => $i + 1, 'key' => $key]);
        }
        DB::table('drivers')->insert([['id' => 1, 'company_id' => 2, 'full_name' => 'Bizim'], ['id' => 2, 'company_id' => 3, 'full_name' => 'Başkasının']]);
    }

    private function user(string $role, array $permissions = []): User
    {
        static $n = 0;
        $n++;
        $id = DB::table('users')->insertGetId([
            'company_id' => 2, 'name' => 'Kişi', 'email' => "g{$n}@ornek.test", 'username' => "g{$n}",
            'password' => bcrypt('x'), 'role' => $role, 'user_type' => 'staff',
        ]);
        foreach ($permissions as $key) {
            DB::table('user_permissions')->insert(['user_id' => $id, 'permission_id' => DB::table('permissions')->where('key', $key)->value('id')]);
        }

        return User::find($id);
    }

    public function test_no_maintenance_address_is_open_to_visitors(): void
    {
        foreach (['/run-migrations', '/clear-cache-now', '/fix-konum', '/backups'] as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), [302, 403, 404, 405], $url);
            $this->assertGuest();
        }
        $this->getJson('/api/v1/demo-live')->assertNotFound();
    }

    public function test_every_backup_and_maintenance_route_needs_a_company_admin(): void
    {
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (preg_match('#^(backups|run-migrations|clear-cache-now)#', $route->uri())) {
                $this->assertContains('company_admin', $route->gatherMiddleware(), $route->uri());
                $checked++;
            }
        }
        $this->assertGreaterThanOrEqual(5, $checked);
        $this->actingAs($this->user('viewer'))->get('/backups')->assertForbidden();
        $this->actingAs($this->user('viewer'))->get('/run-migrations')->assertForbidden();
    }

    public function test_dangerous_uploads_are_rejected_and_normal_ones_pass(): void
    {
        Route::middleware('web')->post('/_yukle', fn () => 'alindi');
        $bad = [
            UploadedFile::fake()->createWithContent('kabuk.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('resim.php.jpg', 'x'),
            UploadedFile::fake()->createWithContent('sayfa.html', '<script>1</script>'),
            UploadedFile::fake()->createWithContent('belge.pdf', '<?php echo 1;'),
        ];
        foreach ($bad as $file) {
            $this->postJson('/_yukle', ['dosya' => ['ic' => $file]])->assertStatus(422);
        }
        $this->postJson('/_yukle', ['dosya' => UploadedFile::fake()->createWithContent('ruhsat.pdf', '%PDF-1.4')])->assertOk();
    }

    public function test_view_permission_does_not_allow_writing(): void
    {
        Route::middleware(['web', 'auth', 'permission:drivers.view'])->match(['get', 'post'], '/_personel', fn () => 'tamam');
        $viewer = $this->user('viewer', ['drivers.view']);
        $this->actingAs($viewer)->get('/_personel')->assertOk();
        $this->actingAs($viewer)->postJson('/_personel')->assertForbidden();
        $this->actingAs($this->user('operation', ['drivers.view', 'drivers.edit']))->postJson('/_personel')->assertOk();
    }

    public function test_a_user_without_the_dashboard_lands_on_the_first_allowed_page(): void
    {
        $this->actingAs($this->user('viewer', ['drivers.view']))->get('/dashboard')->assertRedirect(route('drivers.index'));
        $this->actingAs($this->user('viewer'))->get('/dashboard')->assertForbidden();
    }

    public function test_leaves_are_saved_listed_and_protected(): void
    {
        $admin = $this->user('company_admin');
        $leave = ['driver_id' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-05', 'leave_type' => 'paid'];
        $id = $this->actingAs($admin)->postJson('/leaves', $leave)->assertCreated()->json('id');
        $this->getJson('/leaves?driver_id=1')->assertOk()->assertJsonCount(1)->assertJsonPath('0.end_date', '2026-12-05');
        $this->postJson('/leaves', ['start_date' => '2026-12-05', 'end_date' => '2026-12-08'] + $leave)->assertStatus(422);
        $this->postJson('/leaves', ['start_date' => '2026-12-20', 'end_date' => '2026-12-10'] + $leave)->assertStatus(422);
        $this->postJson('/leaves', ['driver_id' => 2] + $leave)->assertNotFound();

        $viewer = $this->user('viewer', ['drivers.view']);
        $this->actingAs($viewer)->getJson('/leaves?driver_id=1')->assertOk();
        $this->actingAs($viewer)->postJson('/leaves', ['start_date' => '2027-01-01', 'end_date' => '2027-01-02'] + $leave)->assertForbidden();
        $this->actingAs($viewer)->deleteJson("/leaves/{$id}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/leaves/{$id}")->assertOk();
        $this->getJson('/leaves?driver_id=1')->assertJsonCount(0);
    }
}
