<?php

namespace Tests\Feature;

use App\Models\Fleet\Vehicle;
use App\Models\Fleet\VehicleImage;
use App\Models\Fleet\VehiclePhotoLink;
use App\Models\TrafficPenalty;
use App\Models\User;
use App\Services\VehiclePhotos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** TrashTest gibi yalnız "onizleme" yerel veritabanında çalışır ve yaptığını geri alır. */
class VehicleSectionTabsTest extends TestCase
{
    private Vehicle $vehicle;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'onizleme') {
            $this->markTestSkipped('Yerel önizleme veritabanı gerekir.');
        }
        Http::preventStrayRequests();
        Bus::fake();
        Storage::fake('public');
        DB::beginTransaction();
        $this->travelTo('2026-12-15 10:00');
        $this->actingAs($this->user = User::where('company_id', 2)->where('role', 'company_admin')->firstOrFail());
        $this->vehicle = Vehicle::create(['company_id' => 2, 'plate' => '42 TST 005', 'brand' => 'Ford', 'model' => 'Transit', 'is_active' => true, 'current_km' => 62000]);
    }

    protected function tearDown(): void
    {
        if (DB::getDatabaseName() === 'onizleme') {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function add(string $table, array ...$rows): void
    {
        foreach ($rows as $row) {
            DB::table($table)->insert($row + ['company_id' => 2, 'vehicle_id' => $this->vehicle->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function seedAll(): void
    {
        $this->add('vehicle_tires',
            ['season' => 'Yaz', 'position' => 'Ön', 'quantity' => 2, 'brand' => 'IŞIK LASTİK', 'installed_at' => '2026-05-01', 'installed_km' => 10000, 'lifetime_km' => 50000, 'price' => 1000],
            ['season' => 'Kış', 'position' => 'Arka', 'quantity' => 4, 'brand' => '=1+1', 'installed_at' => '2026-06-01', 'installed_km' => 40000, 'lifetime_km' => 50000, 'price' => 2000]);
        $this->add('vehicle_accidents',
            ['happened_at' => '2026-11-01', 'kind' => 'Kaza', 'status' => 'Açık', 'cost' => 1000, 'insurance_paid' => 700, 'location' => 'Konya'],
            ['happened_at' => '2025-11-01', 'kind' => 'Cam', 'status' => 'Kapandı', 'cost' => 500, 'insurance_paid' => null]);
        $this->add('traffic_penalties',
            ['penalty_no' => 'TST1', 'penalty_date' => '2026-12-10', 'penalty_article' => 'HIZ', 'penalty_location' => 'Konya', 'penalty_time' => '10:00', 'driver_name' => 'Deneme', 'penalty_amount' => 1000, 'discounted_amount' => 750, 'payment_status' => 'unpaid'],
            ['penalty_no' => 'TST2', 'penalty_date' => '2026-10-01', 'penalty_article' => 'PARK', 'penalty_location' => 'Konya', 'penalty_time' => '10:00', 'driver_name' => 'Deneme', 'penalty_amount' => 400, 'discounted_amount' => 300, 'payment_status' => 'unpaid'],
            ['penalty_no' => 'TST3', 'penalty_date' => '2026-01-01', 'penalty_article' => 'IŞIK', 'penalty_location' => 'Konya', 'penalty_time' => '10:00', 'driver_name' => 'Deneme', 'penalty_amount' => 200, 'discounted_amount' => 150, 'payment_status' => 'paid', 'paid_amount' => 150, 'payment_date' => '2026-01-05']);
        $this->add('trips', ['service_route_id' => DB::table('service_routes')->value('id'), 'morning_vehicle_id' => $this->vehicle->id, 'evening_vehicle_id' => $this->vehicle->id, 'trip_date' => '2026-12-02', 'trip_status' => 'Yapıldı', 'trip_price' => 900]);
    }

    private function tab(string $tab, array $query = [])
    {
        return $this->get(route('vehicles.show', ['vehicle' => $this->vehicle, 'tab' => $tab] + $query))->assertOk();
    }

    public function test_every_tab_opens_empty_and_full(): void
    {
        foreach (['general', 'documents', 'tires', 'accidents', 'penalties', 'economy', 'reports', 'images'] as $tab) {
            $this->tab($tab);
        }
        $this->seedAll();
        $tires = $this->tab('tires')->assertSee('2.000 km geçti')->viewData('sectionData');
        $this->assertSame(['is-bad', 'is-ok'], [$tires['axles']['Ön']->tone, $tires['axles']['Arka']->tone]);
        $damage = $this->tab('accidents')->viewData('sectionData');
        $this->assertEquals([1, 1500, 700, 800], [$damage['open'], $damage['cost'], $damage['insurance'], $damage['own']]);
        // İndirim süresi dolan ceza tam tutardan sayılır
        $fines = $this->tab('penalties')->viewData('sectionData');
        $this->assertEquals([2, 1150, 1400, 150], [$fines['unpaid_count'], $fines['pay_now'], $fines['pay_late'], $fines['paid_total']]);
        $this->assertCount(1, $fines['deadlines']);
        $trips = $this->tab('reports')->viewData('sectionData');
        $this->assertEquals([1, 1, 1, 900], [$trips['total']['morning'], $trips['total']['evening'], $trips['total']['days'], $trips['total']['income']]);
        $this->tab('economy')->assertSee('Gider nereye gitti?');
    }

    public function test_status_text_and_dates_filter_the_lists(): void
    {
        $this->seedAll();
        $count = fn (string $tab, array $query) => $this->tab($tab, $query)->viewData('sectionData')['count'];

        $this->assertSame(1, $count('penalties', ['ara' => 'ışık']));
        $this->assertSame(1, $count('tires', ['ara' => 'ışık']));
        $this->assertSame(1, $count('penalties', ['bas' => '2026-12-01', 'son' => '2026-12-31']));
        $state = array_key_first($this->tab('accidents')->viewData('sectionData')['states']);
        $this->assertSame(1, $count('accidents', ['durum' => $state]));
        $this->tab('penalties', ['ara' => 'yokboyle'])->assertSee('Kayıt bulunamadı');
        $this->tab('penalties', ['bas' => 'bozuk', 'durum' => ['x'], 'ara' => ['x']]);
        $this->tab('reports', ['reports_month' => '2026-99']);
    }

    public function test_reports_download_from_web_and_mobile(): void
    {
        $this->seedAll();
        foreach (['tires', 'accidents', 'penalties', 'economy', 'reports'] as $section) {
            foreach (['excel' => 'spreadsheetml', 'pdf' => 'pdf'] as $format => $type) {
                $reply = $this->get(route('vehicles.report', ['id' => $this->vehicle->id, 'section' => $section, 'format' => $format]))->assertOk();
                $this->assertStringContainsString($type, $reply->headers->get('content-type'));
            }
            $this->actingAs($this->user, 'sanctum')->get("/api/v1/vehicles/{$this->vehicle->id}/{$section}/excel")->assertOk();
        }
        $this->actingAs(User::factory()->make(['company_id' => 2, 'role' => 'user']))->get(route('vehicles.report', ['id' => $this->vehicle->id, 'section' => 'economy', 'format' => 'pdf']))->assertForbidden();
    }

    public function test_penalty_form_returns_to_the_vehicle(): void
    {
        $this->seedAll();
        $row = TrafficPenalty::where('penalty_no', 'TST1')->firstOrFail();
        $this->get(route('traffic-penalties.edit', ['traffic_penalty' => $row->id, 'back' => 'vehicle']))->assertOk()->assertSee('name="back"', false);
        $this->put(route('traffic-penalties.update', $row), ['back' => 'vehicle', 'vehicle_id' => $this->vehicle->id, 'penalty_no' => 'TST1', 'penalty_date' => '2026-12-10', 'penalty_time' => '10:00', 'penalty_article' => 'HIZ', 'penalty_location' => 'Konya', 'penalty_amount' => 1000, 'discounted_amount' => 750, 'driver_name' => 'Deneme', 'payment_status' => 'unpaid'])
            ->assertSessionHasNoErrors()->assertRedirect(route('vehicles.show', ['vehicle' => $this->vehicle->id, 'tab' => 'penalties']));
    }

    public function test_photo_link_uploads_until_it_is_revoked_or_expires(): void
    {
        $url = "/vehicles/{$this->vehicle->id}/photo-links";
        $this->postJson($url, ['days' => 5])->assertStatus(422);
        $row = $this->postJson($url, ['days' => 3, 'note' => 'Gündüz çekin'])->assertCreated()->json('data.0');
        $this->assertStringContainsString('42 TST 005', $row['message']);
        $path = parse_url($row['url'], PHP_URL_PATH);
        $photo = fn () => UploadedFile::fake()->image('a.jpg', 1600, 1200);

        auth()->logout();
        $this->get($path)->assertOk()->assertSee('Gündüz çekin');
        $this->postJson($path, ['image_type' => 'front', 'image' => $photo()])->assertSuccessful();
        $this->postJson($path, ['image_type' => 'yok', 'image' => $photo()])->assertStatus(422);
        $this->postJson($path, ['image_type' => 'front', 'image' => UploadedFile::fake()->create('a.php', 5, 'text/x-php')])->assertStatus(422);
        $this->get('/foto/'.str_repeat('a', 40))->assertSee('Bağlantı');
        $image = VehicleImage::where('vehicle_id', $this->vehicle->id)->sole();
        $this->assertSame(['front', 'driver_link', 2], [$image->image_type, $image->upload_source, (int) $image->company_id]);
        Storage::disk('public')->assertExists($image->file_path);

        $this->travel(4)->days();
        $this->assertGreaterThanOrEqual(400, $this->postJson($path, ['image_type' => 'rear', 'image' => $photo()])->status());
        $this->travelBack();
        $this->travelTo('2026-12-15 10:00');
        $this->actingAs($this->user)->deleteJson("{$url}/{$row['id']}")->assertOk()->assertJsonPath('data.0.status', 'revoked');
        $this->assertGreaterThanOrEqual(400, $this->postJson($path, ['image_type' => 'rear', 'image' => $photo()])->status());
        $this->assertSame(1, VehicleImage::where('vehicle_id', $this->vehicle->id)->count());

        $link = VehiclePhotoLink::issue($this->vehicle, 3, null);
        $link->forceFill(['uploads_count' => 60])->save();
        $this->assertSame('full', $link->refresh()->status());
    }

    public function test_old_permanent_link_panel_and_mobile_uploads_still_work(): void
    {
        $this->vehicle->forceFill(['public_image_upload_token' => str_repeat('b', 40)])->save();
        $old = "/vehicle-photo-upload/{$this->vehicle->id}/".str_repeat('b', 40);
        $this->get($old)->assertOk();
        $this->get("/vehicle-photo-upload/{$this->vehicle->id}/yanlis")->assertNotFound();
        $this->postJson($old, ['image_type' => 'odometer', 'image' => UploadedFile::fake()->image('a.jpg', 900, 700)])->assertSuccessful();
        $this->postJson(route('vehicles.images.store', $this->vehicle), ['image_type' => 'rear', 'image' => UploadedFile::fake()->image('b.png', 3000, 1000)])->assertSuccessful();
        $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/vehicles/{$this->vehicle->id}/gallery", ['type' => 'left_side', 'image' => UploadedFile::fake()->image('c.jpg', 900, 700)])->assertSuccessful();
        $this->assertEqualsCanonicalizing(['odometer', 'rear', 'left_side'], VehicleImage::where('vehicle_id', $this->vehicle->id)->pluck('image_type')->all());
        $this->getJson("/api/v1/vehicles/{$this->vehicle->id}/gallery")->assertOk()->assertJsonPath('data.types.front', VehicleImage::TYPES['front']);
        $this->tab('images')->assertSee('15 açıdan 3 tanesi var')->assertSee(route('vehicles.admin.fast-photo-upload'));
        $this->get(route('vehicles.admin.fast-photo-upload'))->assertOk();

        if (imagetypes() & IMG_WEBP) {
            $path = VehicleImage::where('vehicle_id', $this->vehicle->id)->where('image_type', 'rear')->value('file_path');
            $this->assertSame(2000, getimagesize(Storage::disk('public')->path($path))[0]);
            $this->assertSame(520, getimagesize(Storage::disk('public')->path(VehiclePhotos::thumbPath($path)))[0]);
        }
    }

    public function test_photo_changes_need_permission(): void
    {
        $guest = User::factory()->make(['company_id' => 2, 'role' => 'user', 'is_active' => true]);
        $this->actingAs($guest)->postJson("/vehicles/{$this->vehicle->id}/photo-links", ['days' => 7])->assertForbidden();
        $this->actingAs($guest, 'sanctum')->getJson("/api/v1/vehicles/{$this->vehicle->id}/photo-links")->assertForbidden();
    }
}
