<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Models\InsurerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InsurerPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('insurer_accounts');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('companies');

        DB::statement('CREATE TABLE companies (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER, status TEXT, license_expires_at TEXT, max_users INTEGER, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE subscriptions (id INTEGER PRIMARY KEY, company_id INTEGER, status TEXT, ends_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE vehicles (id INTEGER PRIMARY KEY, company_id INTEGER, plate TEXT, brand TEXT, model TEXT, model_year INTEGER, chassis_no TEXT, license_serial_no TEXT, license_owner TEXT, owner_tax_or_tc_no TEXT, is_active INTEGER, insurance_end_date TEXT, kasko_end_date TEXT, public_image_upload_token TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE documents (id INTEGER PRIMARY KEY, company_id INTEGER, documentable_id INTEGER, documentable_type TEXT, document_type TEXT, document_name TEXT, file_path TEXT, start_date TEXT, end_date TEXT, archived_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE insurer_accounts (id INTEGER PRIMARY KEY, company_id INTEGER, name TEXT, username TEXT UNIQUE, password TEXT, is_active INTEGER, all_vehicles INTEGER, vehicle_ids TEXT, session_version TEXT, created_at TEXT, updated_at TEXT)');
    }

    public function test_insurer_can_login_view_scoped_vehicles_and_download_allowed_documents(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'kasko_') . '.pdf';
        file_put_contents($tmpFile, '%PDF-1.4 sample');

        $company = Company::create([
            'name' => 'Çelebi Turizm',
            'is_active' => true,
            'status' => CompanyStatus::Active,
            'license_expires_at' => now()->addYear(),
        ]);

        $assigned = Vehicle::create([
            'company_id' => $company->id,
            'plate' => '42 ABC 123',
            'brand' => 'Mercedes',
            'model' => 'Travego',
            'model_year' => 2023,
            'chassis_no' => 'WDB906635',
            'is_active' => true,
        ]);

        $unassigned = Vehicle::create([
            'company_id' => $company->id,
            'plate' => '42 XYZ 999',
            'brand' => 'Ford',
            'model' => 'Transit',
            'is_active' => false,
        ]);
        $otherCompany = Company::create(['name' => 'Başka firma']);
        Vehicle::create(['company_id' => $otherCompany->id, 'plate' => '34 DIS 001', 'is_active' => true]);

        $kaskoDoc = Document::create([
            'company_id' => $company->id,
            'documentable_id' => $assigned->id,
            'documentable_type' => Vehicle::class,
            'document_type' => 'Kasko',
            'document_name' => 'Kasko Poliçesi',
            'file_path' => 'docs/kasko.pdf',
            'end_date' => now()->addDays(5)->toDateString(),
        ]);
        $archivedLicense = Document::create([
            'company_id' => $company->id,
            'documentable_id' => $assigned->id,
            'documentable_type' => Vehicle::class,
            'document_type' => 'Ruhsat',
            'document_name' => 'Önceki Ruhsat',
            'file_path' => 'docs/ruhsat.png',
            'archived_at' => now(),
        ]);

        $maintenanceDoc = Document::create([
            'company_id' => $company->id,
            'documentable_id' => $assigned->id,
            'documentable_type' => Vehicle::class,
            'document_type' => 'Bakım Faturası',
            'document_name' => 'Bakım',
            'file_path' => 'docs/bakim.pdf',
        ]);

        $account = InsurerAccount::create([
            'company_id' => $company->id,
            'name' => 'Ahmet Sigorta',
            'username' => 'ahmet_sigorta',
            'password' => 'SecretPass123!',
            'is_active' => true,
            'all_vehicles' => false,
            'vehicle_ids' => [$assigned->id],
            'session_version' => Str::random(48),
        ]);

        $this->get('/sigortaci/giris')->assertOk()->assertSee('fleet-hologram')->assertSee('insurer-login.css');

        // Wrong password fails
        $this->post('/sigortaci/giris', [
            'username' => 'ahmet_sigorta',
            'password' => 'wrong',
        ])->assertSessionHasErrors('username');

        // Correct login redirects to /sigortaci
        $this->post('/sigortaci/giris', [
            'username' => 'ahmet_sigorta',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('insurer.home'));

        // Dashboard renders assigned vehicle, hides unassigned
        $home = $this->get('/sigortaci');
        $home->assertOk();
        $home->assertSee('42 ABC 123');
        $home->assertSee('Mercedes Travego');
        $home->assertDontSee('42 XYZ 999');
        $home->assertDontSee('<div class="inactive-banner">', false);

        // Insurer cannot access admin panel routes
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/drivers')->assertRedirect('/login');

        // Mock public storage disk to verify inline preview & download without ext-fileinfo
        $diskMock = \Mockery::mock();
        $diskMock->shouldReceive('exists')->with('docs/kasko.pdf')->andReturn(true);
        $diskMock->shouldReceive('mimeType')->with('docs/kasko.pdf')->andReturn('application/pdf');
        $diskMock->shouldReceive('path')->with('docs/kasko.pdf')->andReturn($tmpFile);
        $diskMock->shouldReceive('exists')->with('docs/ruhsat.png')->andReturn(true);
        $diskMock->shouldReceive('mimeType')->with('docs/ruhsat.png')->andReturn('image/png');
        $diskMock->shouldReceive('path')->with('docs/ruhsat.png')->andReturn($tmpFile);
        Storage::shouldReceive('disk')->with('public')->andReturn($diskMock);

        // Insurer can preview & download Kasko PDF
        $this->get("/sigortaci/arac/{$assigned->id}/belge/{$kaskoDoc->id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("/sigortaci/arac/{$assigned->id}/belge/{$kaskoDoc->id}?download=1")
            ->assertOk()->assertDownload('42-abc-123-kasko-policesi.pdf');
        $this->get("/sigortaci/arac/{$assigned->id}/belge/{$archivedLicense->id}")
            ->assertOk()->assertHeader('Content-Type', 'image/png');

        // Insurer cannot access non-insurance document type
        $this->get("/sigortaci/arac/{$assigned->id}/belge/{$maintenanceDoc->id}")->assertNotFound();
        $this->get("/sigortaci/arac/{$unassigned->id}/belge/{$kaskoDoc->id}?download=1")->assertNotFound();

        $account->update(['all_vehicles' => true, 'vehicle_ids' => null]);
        $this->get('/sigortaci')->assertOk()->assertSee('42 XYZ 999')->assertDontSee('34 DIS 001')
            ->assertSee('<div class="inactive-banner">PASİF ARAÇ</div>', false);

        $account->update(['is_active' => false]);
        $this->get("/sigortaci/arac/{$assigned->id}/belge/{$kaskoDoc->id}")->assertRedirect(route('insurer.login'));

        @unlink($tmpFile);
    }
}
