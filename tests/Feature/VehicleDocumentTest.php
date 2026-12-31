<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Fleet\Vehicle;
use App\Models\User;
use App\Services\VehicleDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** TrashTest gibi yalnız "onizleme" yerel veritabanında çalışır ve yaptığını geri alır. */
class VehicleDocumentTest extends TestCase
{
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'onizleme') {
            $this->markTestSkipped('Yerel önizleme veritabanı gerekir.');
        }
        Http::preventStrayRequests();
        Bus::fake();
        Storage::fake('public');
        config(['mail.mailers.smtp' => ['transport' => 'array', 'host' => 'ornek.test', 'username' => 'x'], 'mail.from.address' => 'filo@ornek.test']);
        Mail::purge('smtp');
        DB::beginTransaction();
        $this->actingAs(User::where('company_id', 2)->where('role', 'company_admin')->firstOrFail());
        $this->vehicle = Vehicle::create(['company_id' => 2, 'plate' => '42 TST 002', 'brand' => 'Ford', 'model' => 'Transit', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        if (DB::getDatabaseName() === 'onizleme') {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function doc(string $type, ?string $end, array $more = []): Document
    {
        return $this->vehicle->documents()->create($more + ['company_id' => 2, 'document_type' => $type, 'document_name' => $type, 'end_date' => $end]);
    }

    private function split(): array
    {
        return array_map(fn ($docs) => $docs->pluck('id')->all(), VehicleDocuments::split($this->vehicle->documents()->get()));
    }

    private function url(string $more = ''): string
    {
        return "/vehicles/{$this->vehicle->id}/documents{$more}";
    }

    public function test_expired_document_stays_until_it_is_renewed(): void
    {
        $old = $this->doc('Sigorta', now()->subDay()->toDateString());
        $this->assertSame([[$old->id], []], $this->split());

        $this->postJson($this->url(), ['document_type' => 'Sigorta', 'document_name' => 'sigorta poliçesi', 'end_date' => now()->addYear()->toDateString(), 'replaces_id' => $old->id, 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertOk()->assertJsonStructure(['url']);

        $new = Document::latest('id')->first();
        $this->assertSame('SİGORTA POLİÇESİ', $new->document_name);
        $this->assertSame([[$new->id], [$old->id]], $this->split());
        $this->assertNotNull($old->fresh()->archived_at);
        Storage::disk('public')->assertExists($new->file_path);
    }

    public function test_valid_and_unrelated_documents_are_not_archived(): void
    {
        $valid = $this->doc('Kasko', now()->addDays(5)->toDateString());
        $other = $this->doc('Diğer', now()->subDay()->toDateString(), ['document_name' => 'GÜZERGAH']);
        $this->postJson($this->url(), ['document_type' => 'Kasko', 'document_name' => 'KASKO', 'end_date' => now()->addYear()->toDateString()])->assertOk();
        $this->postJson($this->url(), ['document_type' => 'Diğer', 'document_name' => 'BAŞKA', 'end_date' => now()->addYear()->toDateString()])->assertOk();

        $this->assertNull($valid->fresh()->archived_at);
        $this->assertNull($other->fresh()->archived_at);
        $this->assertSame([], $this->split()[1]);
    }

    public function test_tracked_types_need_an_end_date(): void
    {
        $this->postJson($this->url(), ['document_type' => 'Muayene', 'document_name' => 'X'])->assertJsonValidationErrors('end_date');
        $this->postJson($this->url(), ['document_type' => 'Ruhsat', 'document_name' => 'X'])->assertOk();
    }

    public function test_edit_keeps_the_old_file_and_checks_the_vehicle(): void
    {
        Storage::disk('public')->put('vehicle-documents/eski.pdf', 'x');
        $doc = $this->doc('Ruhsat', null, ['file_path' => 'vehicle-documents/eski.pdf', 'issuer_name' => 'KURUM']);
        $data = ['document_type' => 'Ruhsat', 'document_name' => 'RUHSAT 2', 'file' => UploadedFile::fake()->create('b.jpg', 5, 'image/jpeg')];
        $this->putJson($this->url("/{$doc->id}"), $data)->assertOk();

        $this->assertSame(['RUHSAT 2', 'KURUM'], [$doc->fresh()->document_name, $doc->fresh()->issuer_name]);
        $this->assertNotSame('vehicle-documents/eski.pdf', $doc->fresh()->file_path);
        Storage::disk('public')->assertExists('vehicle-documents/eski.pdf');

        $foreign = Vehicle::create(['company_id' => 2, 'plate' => '42 TST 003', 'is_active' => true]);
        $this->putJson("/vehicles/{$foreign->id}/documents/{$doc->id}", $data)->assertNotFound();
        $this->get("/vehicles/{$foreign->id}/documents/{$doc->id}/file")->assertNotFound();
    }

    public function test_file_opens_and_downloads_with_a_readable_name(): void
    {
        Storage::disk('public')->put('vehicle-documents/a.pdf', 'icerik');
        $doc = $this->doc('Muayene', now()->addYear()->toDateString(), ['file_path' => 'vehicle-documents/a.pdf', 'document_name' => 'MUAYENE/RAPORU']);

        $this->get($this->url("/{$doc->id}/file"))->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('attachment; filename="42 TST 002 - MUAYENE RAPORU.pdf"', $this->get($this->url("/{$doc->id}/file?download=1"))->headers->get('content-disposition'));
        $this->get("/vehicles/{$this->vehicle->id}?tab=documents")->assertOk()->assertSee('MUAYENE/RAPORU')->assertSee('Mail gönder')->assertSee('Tümünü indir');
    }

    public function test_selected_documents_are_mailed(): void
    {
        Storage::disk('public')->put('vehicle-documents/a.pdf', 'icerik');
        $doc = $this->doc('Ruhsat', null, ['file_path' => 'vehicle-documents/a.pdf']);
        $empty = $this->doc('Kasko', null);

        $this->postJson($this->url('/mail'), ['to' => 'bozuk', 'subject' => 'S', 'ids' => [$doc->id]])->assertUnprocessable();
        $this->postJson($this->url('/mail'), ['to' => 'a@ornek.test', 'subject' => 'S', 'ids' => [$empty->id]])->assertJsonValidationErrors('ids');
        $this->postJson($this->url('/mail'), ['to' => 'a@ornek.test, b@ornek.test', 'subject' => 'S', 'message' => 'Merhaba', 'ids' => [$doc->id]])->assertOk();

        $sent = Mail::mailer('smtp')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertCount(2, $sent[0]->getOriginalMessage()->getTo());
        $this->assertSame('42 TST 002 - Ruhsat.pdf', $sent[0]->getOriginalMessage()->getAttachments()[0]->getFilename());
    }

    public function test_mobile_api_follows_the_same_rules(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs(auth()->user());
        $old = $this->doc('Egzoz', now()->subDay()->toDateString());
        $body = ['owner_type' => 'vehicle', 'owner_id' => $this->vehicle->id, 'document_type' => 'Egzoz', 'document_name' => 'EGZOZ'];
        $this->postJson('/api/v1/documents', $body)->assertUnprocessable();
        $this->postJson('/api/v1/documents', $body + ['end_date' => now()->addYear()->toDateString(), 'replaces_id' => $old->id])->assertCreated();
        $rows = collect($this->getJson("/api/v1/vehicles/{$this->vehicle->id}/documents")->assertOk()->json('data.documents'));
        $this->assertSame([false, true], $rows->pluck('is_archived')->all());
        $this->postJson("/api/v1/documents/{$rows[0]['id']}", ['_method' => 'PUT', 'end_date' => now()->addYears(2)->toDateString()] + $body)->assertOk();
    }
}
