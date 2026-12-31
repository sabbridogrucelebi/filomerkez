<?php

namespace Tests\Feature;

use App\Models\Fleet\Vehicle;
use App\Models\User;
use App\Models\VehicleMaintenance;
use App\Models\VehicleMaintenanceSetting;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** TrashTest gibi yalnız "onizleme" yerel veritabanında çalışır ve yaptığını geri alır. */
class VehicleCareTabTest extends TestCase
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
        DB::beginTransaction();
        $this->actingAs(User::where('company_id', 2)->where('role', 'company_admin')->firstOrFail());
        $this->vehicle = Vehicle::create(['company_id' => 2, 'plate' => '42 TST 004', 'brand' => 'Ford', 'model' => 'Transit', 'is_active' => true, 'current_km' => 32000]);
        foreach ([['2026-05-01', 'YAĞ BAKIMI', 5000, 100], ['2026-09-01', 'YAĞ BAKIMI', 20000, 200], ['2026-06-01', 'ALT YAĞLAMA', 21000, 50], ['2026-07-01', 'LASTİK BAKIMI', 22000, 1000]] as [$date, $type, $km, $amount]) {
            VehicleMaintenance::create(['company_id' => 2, 'vehicle_id' => $this->vehicle->id, 'maintenance_type' => $type, 'title' => '=1+1 İŞLEM', 'service_date' => $date, 'km' => $km, 'amount' => $amount, 'status' => 'completed', 'service_name' => 'IŞIK SERVİS']);
        }
    }

    protected function tearDown(): void
    {
        if (DB::getDatabaseName() === 'onizleme') {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function plan(): void
    {
        VehicleMaintenanceSetting::create(['company_id' => 2, 'vehicle_id' => $this->vehicle->id, 'oil_change_interval_km' => 20000, 'under_lubrication_interval_km' => 10000]);
    }

    private function tab(array $query = [])
    {
        return $this->get(route('vehicles.show', ['vehicle' => $this->vehicle, 'tab' => 'maintenances'] + $query))->assertOk();
    }

    public function test_next_services_are_measured_from_the_latest_record(): void
    {
        $this->tab()->assertSee('Aralık girilmemiş');
        $this->plan();
        $data = $this->tab()->assertSee('8.000 km kaldı')->assertSee('1.000 km geçti')->viewData('careData');

        $this->assertSame(['is-ok', 'is-bad'], [$data['status']['oil']['tone'], $data['status']['lube']['tone']]);
        $this->assertSame([40000, null], $data['rows']->where('kind', 'YAĞ BAKIMI')->pluck('next_km')->all());
        $this->assertTrue($data['rows']->firstWhere('kind', 'ALT YAĞLAMA')->is_late);
    }

    public function test_search_type_and_dates_filter_the_list(): void
    {
        $this->assertSame(2, $this->tab(['care_type' => 'YAĞ BAKIMI'])->viewData('careData')['count']);
        $this->assertSame(4, $this->tab(['care_search' => 'ışık'])->viewData('careData')['count']);
        $data = $this->tab(['care_start_date' => '2026-06-01', 'care_end_date' => '2026-07-31'])->viewData('careData');
        $this->assertEquals([2, 1050, 1350], [$data['count'], $data['cost'], $data['all_time']]);
        $this->tab(['care_search' => 'yokboyle'])->assertSee('Kayıt bulunamadı');
        $this->tab(['care_start_date' => 'bozuk', 'care_type' => ['x']])->assertSee('Tüm bakımlar');
    }

    public function test_reports_download_for_web_and_mobile(): void
    {
        $this->plan();
        $args = ['id' => $this->vehicle->id, 'section' => 'maintenances'];
        $this->get(route('vehicles.report', $args + ['format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $file = $this->get(route('vehicles.report', $args + ['format' => 'excel', 'care_type' => 'YAĞ BAKIMI']))->assertOk()->baseResponse->getFile()->getPathname();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file)->getActiveSheet();
        $this->assertSame('=1+1 İŞLEM', $sheet->getCell('B10')->getValue());
        $this->assertSame('s', $sheet->getCell('B10')->getDataType());
        $this->assertEquals(300, $sheet->getCell('H12')->getCalculatedValue());

        $this->actingAs(auth()->user(), 'sanctum');
        $this->get("/api/v1/vehicles/{$this->vehicle->id}/maintenances/pdf")->assertOk();
        $this->getJson("/api/vehicles/{$this->vehicle->id}/maintenances")->assertOk()->assertJsonPath('status.oil.remaining', 8000)->assertJsonPath('status.lube.tone', 'is-bad');
        $this->get('/vehicles/999999/maintenances/pdf')->assertNotFound();
    }

    public function test_saving_returns_to_the_vehicle(): void
    {
        $data = ['vehicle_id' => $this->vehicle->id, 'service_date' => '2026-10-01', 'maintenance_type' => 'AKÜ BAKIMI', 'title' => 'Akü değişti'];
        $here = route('vehicles.show', ['vehicle' => $this->vehicle->id, 'tab' => 'maintenances']);
        $this->get(route('maintenances.create', ['vehicle_id' => $this->vehicle->id, 'back' => 'vehicle']))->assertOk()->assertSee('name="back"', false);
        $this->post(route('maintenances.store'), $data + ['back' => 'vehicle'])->assertRedirect($here);
        $row = VehicleMaintenance::where('vehicle_id', $this->vehicle->id)->latest('id')->first();
        $this->put(route('maintenances.update', $row), $data + ['back' => 'vehicle'])->assertRedirect($here);
        $this->put(route('maintenances.update', $row), $data)->assertRedirect(route('maintenances.index'));
    }
}
