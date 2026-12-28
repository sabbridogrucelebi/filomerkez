<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SingleCompanyAccessTest extends TestCase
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
        DB::statement('CREATE TABLE personal_access_tokens (id INTEGER PRIMARY KEY, tokenable_type TEXT, tokenable_id INTEGER, name TEXT, token TEXT, abilities TEXT, last_used_at TEXT, expires_at TEXT, created_at TEXT, updated_at TEXT)');

        DB::statement('CREATE TABLE activity_logs (id INTEGER PRIMARY KEY, company_id INTEGER, user_id INTEGER, module TEXT, action TEXT, title TEXT, description TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT, updated_at TEXT)');

        DB::table('companies')->insert([
            ['id' => 1, 'name' => 'Ana Firma', 'license_expires_at' => '2099-01-01'],
            ['id' => 2, 'name' => 'MEHMET ÇELEBİ TURİZM', 'license_expires_at' => null],
            ['id' => 3, 'name' => 'GÜNDÜZ TUR', 'license_expires_at' => '2099-01-01'],
        ]);
        Route::middleware(['web', 'auth'])->get('/_deneme', fn () => 'icerde');
        Route::middleware(['api', 'auth:sanctum'])->get('/api/_deneme', fn () => 'icerde');
    }

    private function user(?int $company, array $extra = []): User
    {
        static $n = 0;
        $n++;
        $id = DB::table('users')->insertGetId($extra + [
            'company_id' => $company, 'name' => 'Kişi', 'email' => "k{$n}@ornek.test", 'username' => "k{$n}",
            'password' => bcrypt('dogru-sifre'), 'role' => 'company_admin', 'user_type' => 'staff',
        ]);

        return User::find($id);
    }

    public function test_only_celebi_and_super_admin_can_use_the_web_app(): void
    {
        $this->actingAs($this->user(2))->get('/_deneme')->assertOk();
        $this->actingAs($this->user(null, ['is_super_admin' => 1]))->get('/_deneme')->assertOk();
        foreach ([1, 3] as $closed) {
            $this->actingAs($this->user($closed))->get('/_deneme')->assertRedirect(route('login'))->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->actingAs($this->user(3, ['user_type' => 'customer_portal']))->get('/_deneme')->assertRedirect(route('login'));
        $this->assertSame(3, Company::count());
    }

    public function test_mobile_login_and_existing_tokens_are_closed_for_other_companies(): void
    {
        $login = fn (User $user) => $this->postJson('/api/login', ['email' => $user->email, 'password' => 'dogru-sifre', 'device_name' => 'test']);
        $own = $this->user(2);
        $other = $this->user(3);
        $login($own)->assertOk()->assertJsonStructure(['token']);
        $login($other)->assertStatus(401)->assertJsonMissing(['token']);

        $otherToken = $other->createToken('eski')->plainTextToken;
        $ownToken = $own->createToken('eski')->plainTextToken;
        $this->withToken($otherToken)->getJson('/api/_deneme')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($ownToken)->getJson('/api/_deneme')->assertOk();
    }

    public function test_celebi_has_no_licence_or_quota_limit(): void
    {
        $this->assertTrue(Company::find(2)->isLicenseActive());
        $this->assertFalse(Company::find(2)->hasPackageQuota());
        $this->assertFalse(Company::find(3)->isLicenseActive());
    }

    public function test_nobody_is_locked_out_when_the_company_cannot_be_found(): void
    {
        DB::table('companies')->where('id', 2)->update(['name' => 'Yeni Unvan']);
        $this->assertSame([], Company::ownIds());
        $this->actingAs($this->user(3))->get('/_deneme')->assertOk();

        config(['company.own_id' => 2]);
        $this->assertTrue(Company::isClosedId(3));
        $this->assertFalse(Company::isClosedId(2));
    }

    public function test_admin_list_marks_closed_companies_and_offers_no_deletion(): void
    {
        DB::statement('CREATE TABLE vehicles (id INTEGER PRIMARY KEY, company_id INTEGER, deleted_at TEXT)');
        DB::statement('CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, deleted_at TEXT)');

        $page = $this->actingAs($this->user(null, ['is_super_admin' => 1]))->get(route('super-admin.companies.index'))
            ->assertOk()->assertDontSee('Kalıcı Sil')->assertDontSee('Yeni Firma Ekle')->assertDontSee('FiloMERKEZ');
        $this->assertSame(2, substr_count($page->getContent(), '>KAPALI<'));
        $this->assertSame(1, substr_count($page->getContent(), '/impersonate"'));
        $this->post(route('super-admin.companies.impersonate', 3))->assertForbidden();
    }

    public function test_panel_layout_shows_the_celebi_brand(): void
    {
        $this->actingAs($this->user(null, ['is_super_admin' => 1]));
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        $html = view('layouts.app')->render();
        $this->assertStringContainsString('celebi-logo-white.png', $html);
        $this->assertStringNotContainsStringIgnoringCase('filomerkez', str_replace('/filomerkez', '', $html));
        $this->assertStringNotContainsString('LİSANS SÜRESİ', $html);
    }

    public function test_saas_screens_and_company_deletion_are_gone(): void
    {
        foreach (['billing.index', 'super-admin.plans.index', 'super-admin.finance.index', 'super-admin.companies.create', 'super-admin.companies.store', 'super-admin.companies.destroy'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
        $this->get('/login')->assertOk()->assertSee('Mehmet Çelebi Turizm')->assertDontSee('Merkez', false)->assertDontSee('MERKEZ', false);
    }

    public function test_web_login_works_is_logged_and_locks_after_five_wrong_passwords(): void
    {
        $user = $this->user(2);
        $try = fn (string $password, string $type = 'staff') => $this->from('/login')->post('/login', [
            'login_type' => $type, 'login' => $type === 'staff' ? $user->email : $user->username, 'password' => $password,
        ]);

        $try('dogru-sifre', 'customer')->assertSessionHasErrors('login'); // personel, müşteri sekmesinden giremez
        $this->assertGuest();
        $try('dogru-sifre')->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->app['auth']->guard('web')->logout();

        for ($i = 0; $i < 5; $i++) {
            $try('yanlis')->assertSessionHasErrors(['login' => 'Giriş bilgileri hatalı.']);
        }
        $try('dogru-sifre')->assertSessionHasErrors('login');
        $this->assertStringContainsString('15 dakika', session('errors')->first('login'));
        $this->assertGuest();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'dogru-sifre', 'device_name' => 't'])->assertStatus(429);
        $this->travel(16)->minutes();
        $try('dogru-sifre')->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame(2, DB::table('activity_logs')->where('action', 'login')->where('company_id', 2)->count());
        $this->assertSame(5, DB::table('activity_logs')->where('action', 'login_failed')->count());
    }

    public function test_inactive_and_unknown_users_cannot_log_in_and_headers_are_set(): void
    {
        $passive = $this->user(2, ['is_active' => 0]);
        foreach ([$passive->email, 'yok@ornek.test'] as $email) {
            $this->post('/login', ['login_type' => 'staff', 'login' => $email, 'password' => 'dogru-sifre'])->assertSessionHasErrors('login');
        }
        $this->assertGuest();
        $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
