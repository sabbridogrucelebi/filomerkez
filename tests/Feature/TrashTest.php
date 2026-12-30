<?php

namespace Tests\Feature;

use App\Jobs\SendFcmpushNotification;
use App\Models\Document;
use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use App\Models\Payroll;
use App\Models\TrashItem;
use App\Models\User;
use App\Models\VehicleTire;
use App\Services\Trash;
use App\Services\VehicleAlerts;
use App\Services\VehicleEconomy;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Yalnız "onizleme" adlı yerel MySQL veritabanında çalışır ve yaptığını geri alır
 * (eski göçler sqlite'ta kurulamıyor). Başka veritabanında atlanır.
 */
class TrashTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDatabaseName() !== 'onizleme') {
            $this->markTestSkipped('Yerel önizleme veritabanı gerekir.');
        }
        Http::preventStrayRequests();
        Bus::fake();
        DB::beginTransaction();
        $this->actingAs(User::where('company_id', 2)->where('role', 'company_admin')->firstOrFail());
    }

    protected function tearDown(): void
    {
        if (DB::getDatabaseName() === 'onizleme') {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function vehicle(string $plate = '42 TST 001', array $more = []): Vehicle
    {
        return Vehicle::create($more + ['company_id' => 2, 'plate' => $plate, 'brand' => 'Ford', 'model' => 'Transit', 'is_active' => true]);
    }

    private function item($model): TrashItem
    {
        return TrashItem::where('model_type', $model::class)->where('model_id', $model->id)->firstOrFail();
    }

    public function test_soft_deleted_vehicle_comes_back(): void
    {
        $vehicle = $this->vehicle();
        $vehicle->delete();
        $item = $this->item($vehicle);
        $this->assertSame('42 TST 001', $item->title);
        $this->get(route('trash.index', ['type' => 'Vehicle']))->assertOk()->assertSee('42 TST 001');
        $this->get(route('trash.show', $item->id))->assertOk()->assertSee('Transit');

        $this->post(route('trash.restore', $item->id))->assertSessionHas('success');
        $this->assertNotNull(Vehicle::find($vehicle->id));
        $this->assertNull(TrashItem::find($item->id));
    }

    public function test_restore_is_refused_when_plate_is_taken(): void
    {
        $vehicle = $this->vehicle();
        $vehicle->delete();
        $this->vehicle('42TST001');
        $this->post(route('trash.restore', $this->item($vehicle)->id))->assertSessionHas('error');
        $this->assertNull(Vehicle::find($vehicle->id));
    }

    public function test_hard_deleted_record_returns_with_same_id_and_needs_its_owner(): void
    {
        $vehicle = $this->vehicle();
        $document = $vehicle->documents()->create(['company_id' => 2, 'document_type' => 'Kasko', 'document_name' => 'Poliçe', 'file_path' => 'x/y.pdf', 'end_date' => now()->addDays(20)]);
        $document->delete();
        $vehicle->delete();
        $item = $this->item($document);

        $this->post(route('trash.restore', $item->id))->assertSessionHas('error');
        Trash::restore($this->item($vehicle));
        Trash::restore($item->fresh());
        $this->assertSame('x/y.pdf', Document::findOrFail($document->id)->file_path);
    }

    public function test_cascaded_children_come_back(): void
    {
        $driver = Driver::create(['company_id' => 2, 'full_name' => 'Deneme Kişi', 'is_active' => true]);
        $payroll = Payroll::create(['company_id' => 2, 'driver_id' => $driver->id, 'period_month' => '2026-01', 'net_salary' => 100]);
        $driver->forceDelete();
        $this->assertNull(Payroll::find($payroll->id));

        Trash::restore($this->item($driver));
        $this->assertEquals(100, Payroll::findOrFail($payroll->id)->net_salary);
    }

    public function test_tire_form_and_monthly_result(): void
    {
        $vehicle = $this->vehicle();
        $this->post("/vehicles/{$vehicle->id}/records/tires", ['season' => 'Kış', 'position' => 'Hepsi', 'quantity' => 4, 'installed_at' => now()->toDateString(), 'price' => 8000])->assertSessionHasNoErrors();
        $this->fuel($vehicle, now(), 1000, 0);
        $this->fuel($vehicle, now(), 1500, 3000);
        $row = app(VehicleEconomy::class)->monthly(2, [$vehicle->id], now(), now())[$vehicle->id][now()->format('Y-m')];
        $this->assertEquals([11000, -11000, 500, 22], [$row['cost'], $row['net'], $row['km'], $row['per_km']]);
        $this->assertSame(1, VehicleTire::where('vehicle_id', $vehicle->id)->count());
    }

    public function test_fuel_alert_only_for_unusual_consumption(): void
    {
        $vehicle = $this->vehicle();
        for ($i = 0; $i <= 6; $i++) {
            $this->fuel($vehicle, now()->subDays(20 - $i), 1000 + $i * 400, 1);
        }
        $this->assertNull(VehicleAlerts::fuel(2, $vehicle->id)->first());
        $this->fuel($vehicle, now()->subDay(), 3600, 1);
        $this->fuel($vehicle, now(), 3800, 1);
        $this->assertSame(100, VehicleAlerts::fuel(2, $vehicle->id)->first()['percent']);
    }

    public function test_expiry_notice_is_sent_once_per_step(): void
    {
        User::where('company_id', 2)->update(['expo_push_token' => null]);
        User::whereKey(auth()->id())->update(['expo_push_token' => 'deneme']);
        $this->artisan('vehicles:notify-expiries');
        Bus::fake();
        $this->vehicle('42 TST 002', ['inspection_date' => now()->addDays(15)->toDateString()]);
        $this->artisan('vehicles:notify-expiries');
        $this->artisan('vehicles:notify-expiries');
        Bus::assertDispatchedTimes(SendFcmpushNotification::class, 1);
    }

    public function test_mobile_endpoints(): void
    {
        $vehicle = $this->vehicle();
        $this->actingAs(auth()->user(), 'sanctum');
        $base = "/api/v1/vehicles/{$vehicle->id}/records/tires";
        $id = $this->postJson($base, ['season' => 'Yaz', 'position' => 'Ön', 'quantity' => 2, 'installed_at' => '2026-12-01', 'removed_km' => 5])->assertCreated()->json('data.id');
        $this->getJson($base)->assertOk()->assertJsonPath('data.rows.0.installed_at', '2026-12-01');
        $this->getJson("/api/v1/vehicles/{$vehicle->id}/economy")->assertOk()->assertJsonCount(12, 'data.months');
        $this->getJson("/api/v1/vehicles/{$vehicle->id}")->assertOk();
        foreach (['upcoming_kasko', 'high_fuel'] as $filter) {
            $this->getJson("/api/v1/vehicles?filter={$filter}")->assertOk()->assertJsonStructure(['data' => ['kpi' => [$filter]]]);
        }
        $this->deleteJson("{$base}/{$id}")->assertOk();
        $item = $this->getJson('/api/v1/trash?type=VehicleTire')->assertOk()->json('data.items.0.id');
        $this->getJson("/api/v1/trash/{$item}")->assertOk()->assertJsonPath('data.lines.Mevsim', 'Yaz');
        $this->postJson("/api/v1/trash/{$item}/restore")->assertOk();
        $this->assertNotNull(VehicleTire::find($id));
    }

    public function test_imm_card_counts_only_valid_policies(): void
    {
        $before = VehicleAlerts::imm(2)->count();
        foreach (['42 TST 11' => 40, '42 TST 12' => -5] as $plate => $days) {
            $this->vehicle($plate)->documents()->create(['company_id' => 2, 'document_type' => 'İMM Poliçesi', 'document_name' => 'İMM', 'file_path' => 'x.pdf', 'end_date' => now()->addDays($days)]);
        }
        $this->assertSame($before + 1, VehicleAlerts::imm(2)->count());
        // Süresi dolan poliçe zil uyarısında görünebilir; listede olmamalı
        $page = $this->get('/vehicles?filter=has_imm')->assertOk()->assertSee('40 gün kaldı');
        $plates = $page->viewData('vehicles')->pluck('plate');
        $this->assertTrue($plates->contains('42 TST 11'));
        $this->assertFalse($plates->contains('42 TST 12'));
    }

    public function test_user_without_permission_is_kept_out(): void
    {
        $user = new User(['name' => 'X', 'role' => 'operation', 'is_active' => true]);
        $user->company_id = 2;
        $user->setRelation('permissions', collect());
        $this->assertSame(0, Trash::visible($user)->count());
        $this->actingAs($user)->getJson(route('trash.index'))->assertForbidden();
    }

    private function fuel(Vehicle $vehicle, $date, int $km, float $cost): void
    {
        DB::table('fuels')->insert(['company_id' => 2, 'vehicle_id' => $vehicle->id, 'date' => $date->toDateString(), 'km' => $km, 'liters' => 50, 'price_per_liter' => 1, 'total_cost' => $cost, 'created_at' => now(), 'updated_at' => now()]);
    }
}
