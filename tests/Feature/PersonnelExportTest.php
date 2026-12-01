<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckLicense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Tests\TestCase;

class PersonnelExportTest extends TestCase
{
    private const PATHS = ['/drivers/export/excel', '/api/v1/personnel/export/excel'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckLicense::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, full_name TEXT, phone TEXT, birth_date TEXT, is_active INTEGER, approval_status TEXT, deleted_at TEXT)');
    }

    public function test_web_and_mobile_download_all_registered_personnel_for_the_current_company(): void
    {
        $user = new User(['company_id' => 1, 'role' => 'company_admin']);
        $user->setRelation('company', null);
        $this->actingAs($user);
        $birthday = now()->subYearsNoOverflow(40)->startOfDay();
        $record = ['company_id' => 1, 'full_name' => '=Personel', 'phone' => '+905000000001',
            'birth_date' => $birthday->toDateString(), 'is_active' => 1, 'approval_status' => 'approved', 'deleted_at' => null];
        DB::table('drivers')->insert([
            $record,
            array_replace($record, ['full_name' => 'B Personel', 'phone' => '05000000002', 'birth_date' => null, 'is_active' => 0]),
            array_replace($record, ['company_id' => 2]),
            array_replace($record, ['approval_status' => 'pending']),
            array_replace($record, ['deleted_at' => now()]),
        ]);

        foreach (self::PATHS as $path) {
            $response = $this->get($path.'?status=active&search=absent&company_id=2');
            $response->assertDownload('Personel_Listesi_'.now()->toDateString().'.xlsx');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $this->assertTrue($response->headers->hasCacheControlDirective('private'));
            $file = $response->baseResponse->getFile()->getPathname();
            try {
                $sheet = IOFactory::load($file)->getActiveSheet();
                $this->assertSame(4, $sheet->getHighestDataRow());
                $this->assertSame([['Ad Soyad', 'Telefon', 'Doğum Tarihi', 'Güncel Yaş']], $sheet->rangeToArray('A2:D2'));
                $this->assertSame('=Personel', $sheet->getCell('A3')->getValue());
                $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A3')->getDataType());
                $this->assertSame('+905000000001', $sheet->getCell('B3')->getValue());
                $this->assertSame('05000000002', $sheet->getCell('B4')->getValue());
                $this->assertEquals(Date::dateTimeToExcel($birthday), $sheet->getCell('C3')->getValue());
                $this->assertSame(DataType::TYPE_FORMULA, $sheet->getCell('D3')->getDataType());
                $this->assertEquals(40, $sheet->getCell('D3')->getOldCalculatedValue());
                $this->assertSame('', $sheet->getCell('D4')->getCalculatedValue());
                $sheet->setCellValue('C4', Date::dateTimeToExcel($birthday->copy()->addDay()));
                Calculation::getInstance($sheet->getParent())->clearCalculationCache();
                $this->assertEquals(39, $sheet->getCell('D4')->getCalculatedValue());
                $sheet->setCellValue('C4', Date::dateTimeToExcel(now()->addDay()));
                Calculation::getInstance($sheet->getParent())->clearCalculationCache();
                $this->assertSame('', $sheet->getCell('D4')->getCalculatedValue());
                $this->assertSame('A2:D4', $sheet->getAutoFilter()->getRange());
                $this->assertSame('A3', $sheet->getFreezePane());
            } finally {
                unlink($file);
            }
        }
    }

    public function test_both_downloads_require_personnel_view_permission(): void
    {
        $user = new User(['company_id' => 1, 'role' => 'viewer']);
        $user->setRelation('permissions', collect());
        $user->setRelation('company', null);
        $this->actingAs($user);
        foreach (self::PATHS as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_an_empty_roster_still_downloads_with_the_column_headers(): void
    {
        $this->actingAs(new User(['company_id' => 1, 'role' => 'company_admin']));
        $response = $this->get(self::PATHS[0])->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        try {
            $sheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame('A2:D2', $sheet->getAutoFilter()->getRange());
            $this->assertSame(2, $sheet->getHighestDataRow());
        } finally {
            unlink($file);
        }
    }
}
