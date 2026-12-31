<?php

namespace Tests\Feature;

use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** TrashTest gibi yalnız "onizleme" yerel veritabanında çalışır ve yaptığını geri alır. */
class VehicleFuelTabTest extends TestCase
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
        $this->vehicle = Vehicle::create(['company_id' => 2, 'plate' => '42 TST 003', 'brand' => 'Ford', 'model' => 'Transit', 'is_active' => true]);
        foreach ([['2026-10-05', 1000, 50, 'OPET'], ['2026-11-05', 1500, 100, 'OPET'], ['2026-11-20', 1800, 50, 'SHELL']] as [$date, $km, $liters, $station]) {
            Fuel::create(['company_id' => 2, 'vehicle_id' => $this->vehicle->id, 'date' => $date, 'km' => $km, 'liters' => $liters, 'price_per_liter' => 10, 'total_cost' => $liters * 10, 'station_name' => $station, 'fuel_type' => 'Dizel']);
        }
    }

    protected function tearDown(): void
    {
        if (DB::getDatabaseName() === 'onizleme') {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function tab(array $query = [])
    {
        return $this->get(route('vehicles.show', ['vehicle' => $this->vehicle, 'tab' => 'fuels'] + $query))->assertOk();
    }

    public function test_latest_month_opens_with_totals_and_previous_month(): void
    {
        $data = $this->tab()->assertSeeInOrder(['Kasım 2026 gideri', '1.500', 'Ekim 2026', '500 ₺', 'Aylık ortalama', '1.000 ₺'])->viewData('fuelData');

        $this->assertSame(['2026-11', '2026-10'], $data['months']->keys()->all());
        $this->assertEquals([2, 1500, 150, 800], [$data['count'], $data['cost'], $data['liters'], $data['distance']]);
        $this->assertEqualsWithDelta(800 / 150, $data['average'], 0.001);
        // İlk ayda önceki km olmadığından yol ölçülemez
        $this->tab(['fuel_month' => '2026-10'])->assertSee('Ölçülemedi');
    }

    public function test_filters_and_empty_vehicle(): void
    {
        $data = $this->tab(['fuel_start_date' => '2026-10-01', 'fuel_station' => 'OPET'])->viewData('fuelData');
        $this->assertEquals([null, 2, 1500], [$data['filters']['month'], $data['count'], $data['cost']]);

        // Ay seçiliyken arama bütün aylarda yapılır
        $data = $this->tab(['fuel_month' => '2026-11', 'fuel_search' => 'opet'])->viewData('fuelData');
        $this->assertSame([2, ['fuel_search' => 'opet']], [$data['count'], $data['export']]);
        $this->assertSame([3, 'Tüm aylar'], [($all = $this->tab(['fuel_month' => 'all'])->viewData('fuelData'))['count'], $all['period']]);
        $this->tab(['fuel_start_date' => '2026-13-45', 'fuel_search' => ['x']]);

        Fuel::where('vehicle_id', $this->vehicle->id)->delete();
        $this->tab()->assertSee('Bu araca henüz yakıt girilmemiş.');
    }

    public function test_consumption_below_the_limit_blinks_on_web_and_is_flagged_for_mobile(): void
    {
        // Alımlar: 500 km / 100 L = 5 ve 300 km / 50 L = 6; ay ortalaması 5,33
        $this->tab()->assertDontSee('class="f-low"', false)->assertSee('Sınır girilmemiş');
        $this->vehicle->update(['min_km_per_liter' => 5.5]);
        $page = $this->tab()->assertSee('Sınırın altında, en az 5,50 km')->getContent();
        $this->assertSame(2, substr_count($page, 'class="f-low"'));
        $this->vehicle->update(['min_km_per_liter' => 5]);
        $this->tab()->assertDontSee('class="f-low"', false);

        $this->vehicle->update(['min_km_per_liter' => 5.5]);
        \Laravel\Sanctum\Sanctum::actingAs(auth()->user());
        $fuels = $this->getJson("/api/vehicles/{$this->vehicle->id}/fuels")->assertOk()->json('fuels');
        $this->assertSame([false, true, false], array_column($fuels, 'below_limit'));
    }

    public function test_branded_excel_and_pdf_contain_the_shown_records(): void
    {
        $this->vehicle->update(['min_km_per_liter' => 5.5]);
        Fuel::where('vehicle_id', $this->vehicle->id)->where('km', 1000)->update(['station_name' => '=1+1']);
        $url = "/vehicles/{$this->vehicle->id}/fuels";
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($this->get("{$url}/excel?fuel_month=all")->assertOk()->assertDownload()->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(['42 TST 003', 'YAKIT RAPORU'], [$sheet->getCell('D2')->getValue(), $sheet->getCell('D1')->getValue()]);
        $this->assertCount(1, $sheet->getDrawingCollection());
        $this->assertDoesNotMatchRegularExpression('/&8\d/', $sheet->getHeaderFooter()->getOddFooter());
        $this->assertSame('=1+1', $sheet->getCell('B12')->getCalculatedValue());
        $this->assertEquals([200, 800, 2000], [$sheet->getCell('D13')->getCalculatedValue(), $sheet->getCell('G13')->getCalculatedValue(), $sheet->getCell('I13')->getCalculatedValue()]);
        $this->assertSame('C62828', $sheet->getStyle('H11')->getFont()->getColor()->getRGB());

        foreach (['fuel_month=all', 'fuel_month=2026-11', 'fuel_search=yok'] as $query) {
            $this->assertStringStartsWith('%PDF', $this->get("{$url}/pdf?{$query}")->assertOk()->getContent());
        }
        \Laravel\Sanctum\Sanctum::actingAs(auth()->user());
        $this->get("/api/v1/vehicles/{$this->vehicle->id}/fuels/excel?fuel_month=all")->assertOk()->assertDownload();
        $other = Vehicle::withoutGlobalScopes()->where('company_id', '!=', 2)->first();
        if ($other) {
            $this->get("/vehicles/{$other->id}/fuels/pdf")->assertNotFound();
        }
        $this->actingAs(new User(['company_id' => 2, 'role' => 'staff', 'user_type' => 'staff', 'is_active' => true]));
        $this->get("{$url}/pdf")->assertForbidden();
    }

    public function test_saving_returns_to_the_vehicle_only_when_opened_from_it(): void
    {
        $form = ['vehicle_id' => $this->vehicle->id, 'fuel_type' => 'Dizel', 'date' => '2026-12-02', 'liters' => 40, 'price_per_liter' => 10, 'km' => 2000];
        $this->get(route('fuels.create', ['vehicle_id' => $this->vehicle->id, 'back' => 'vehicle']))->assertSee('name="back"', false);
        $this->post(route('fuels.store'), $form + ['back' => 'vehicle'])->assertRedirect(route('vehicles.show', ['vehicle' => $this->vehicle->id, 'tab' => 'fuels', 'fuel_month' => '2026-12']));
        $this->post(route('fuels.store'), $form)->assertRedirect(route('fuels.index'));

        $fuel = Fuel::where('vehicle_id', $this->vehicle->id)->latest('id')->first();
        $this->get(route('fuels.edit', $fuel))->assertDontSee('name="back"', false);
        $this->put(route('fuels.update', $fuel), $form + ['back' => 'https://kotu.example'])->assertRedirect(route('fuels.index'));
    }
}
