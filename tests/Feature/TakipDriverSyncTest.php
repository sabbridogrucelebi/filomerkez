<?php

namespace Tests\Feature;

use App\Services\TakipDriverSync;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TakipDriverSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'takip.anahtar_ozeti' => hash('sha256', 'dogru'), 'maas.firma_id' => 2]);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE vehicles (id INTEGER PRIMARY KEY, company_id INTEGER, plate TEXT, is_active INTEGER DEFAULT 1, deleted_at TEXT)');
        DB::statement('CREATE TABLE drivers (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER, full_name TEXT, phone TEXT, is_active INTEGER DEFAULT 1, approval_status TEXT, deleted_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE driver_vehicle_assignments (id INTEGER PRIMARY KEY, company_id INTEGER, driver_id INTEGER, vehicle_id INTEGER, assigned_at TEXT, assigned_shift TEXT, unassigned_at TEXT, unassigned_shift TEXT, notes TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE takip_driver_links (id INTEGER PRIMARY KEY, company_id INTEGER, vehicle_id INTEGER UNIQUE, driver_id INTEGER, driver_name TEXT, status TEXT, applied_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE activity_logs (id INTEGER PRIMARY KEY, company_id INTEGER, user_id INTEGER, module TEXT, action TEXT, subject_type TEXT, subject_id INTEGER, title TEXT, description TEXT, old_values TEXT, new_values TEXT, created_at TEXT, updated_at TEXT)');

        foreach ([1 => '42 C 0001', 2 => '42 C 0002', 3 => '42 C 0003'] as $id => $plate) {
            DB::table('vehicles')->insert(['id' => $id, 'company_id' => 2, 'plate' => $plate]);
        }
        DB::table('vehicles')->insert(['id' => 9, 'company_id' => 9, 'plate' => '06 AA 1']);
        $this->driver(1, 'İSMAİL ŞAHİN', 1);
        $this->driver(2, 'Gökhan Işık', 2);
        $this->driver(3, 'Veli Çınar', null);
        DB::table('driver_vehicle_assignments')->insert([
            ['company_id' => 2, 'driver_id' => 1, 'vehicle_id' => 1, 'assigned_at' => '2026-11-01'],
            ['company_id' => 2, 'driver_id' => 2, 'vehicle_id' => 2, 'assigned_at' => '2026-11-01'],
        ]);
    }

    private function driver(int $id, string $name, ?int $vehicle, array $more = []): void
    {
        DB::table('drivers')->insert(['id' => $id, 'company_id' => 2, 'full_name' => $name, 'vehicle_id' => $vehicle] + $more);
    }

    /** @param array<string, array|string|null> $names plaka => ad ya da [ad, ne zaman, telefon] */
    private function send(array $names): array
    {
        $rows = collect($names)->map(fn ($v, $plate) => ['plate' => $plate, 'driver' => ((array) $v)[0] ?? null, 'since' => ((array) $v)[1] ?? null, 'phone' => ((array) $v)[2] ?? null])->values()->all();

        return $this->postJson('/api/entegrasyon/takip/soforler', ['vehicles' => $rows], ['X-Takip-Anahtari' => 'dogru'])->assertOk()->json('data');
    }

    private function on(int $vehicle): array
    {
        return DB::table('drivers')->where('vehicle_id', $vehicle)->orderBy('id')->pluck('id')->all();
    }

    public function test_key_and_input_are_checked(): void
    {
        $url = '/api/entegrasyon/takip/soforler';
        $this->postJson($url, ['vehicles' => [['plate' => '42 C 0001', 'driver' => 'Veli Çınar']]])->assertStatus(401);
        $this->postJson($url, [], ['X-Takip-Anahtari' => 'dogru'])->assertStatus(422);
        $this->assertSame([1], $this->on(1));
    }

    public function test_same_driver_in_different_letters_changes_nothing(): void
    {
        $this->assertSame([], $this->send(['42C0001' => 'ismail şahin', '42 C 0002' => 'GOKHAN ISIK', '42 C 0003' => null])['changed']);
        $this->assertSame(2, DB::table('driver_vehicle_assignments')->count());
    }

    public function test_change_moves_driver_and_keeps_history(): void
    {
        $this->send(['42 C 0001' => 'İsmail Şahin']);
        $this->assertCount(1, $this->send(['42 C 0001' => 'Veli Çınar'])['changed']);
        $this->assertSame([3], $this->on(1));
        $old = DB::table('driver_vehicle_assignments')->where('driver_id', 1)->first();
        $this->assertStringStartsWith(now()->subDay()->toDateString(), $old->unassigned_at);
        $new = DB::table('driver_vehicle_assignments')->where('driver_id', 3)->first();
        $this->assertSame([1, null, 'Takip sisteminden'], [(int) $new->vehicle_id, $new->unassigned_at, $new->notes]);
        $this->assertSame('42 C 0001: İSMAİL ŞAHİN → Veli Çınar', DB::table('activity_logs')->value('description'));
        $this->assertSame([], $this->send(['42 C 0001' => 'Veli Çınar'])['changed']);
    }

    public function test_manual_change_here_stays_until_takip_changes(): void
    {
        $this->send(['42 C 0001' => 'İsmail Şahin']);
        \App\Models\Fleet\Driver::find(1)->moveToVehicle(null);
        \App\Models\Fleet\Driver::find(3)->moveToVehicle(1);
        $this->send(['42 C 0001' => 'İsmail Şahin']);
        $this->assertSame([3], $this->on(1));
        $this->send(['42 C 0001' => 'Gökhan Işık']);
        $this->assertSame([2], $this->on(1));
    }

    public function test_name_left_on_two_vehicles_follows_the_latest_and_returns(): void
    {
        $this->send(['42 C 0001' => ['İsmail Şahin', '2026-12-01'], '42 C 0002' => ['Gökhan Işık', '2026-12-01']]);
        $this->send(['42 C 0001' => ['İsmail Şahin', '2026-12-01'], '42 C 0002' => ['İsmail Şahin', '2027-01-02T09:00:00Z']]);
        $this->assertSame([[], [1]], [$this->on(1), $this->on(2)]);
        $this->send(['42 C 0001' => ['İsmail Şahin', '2026-12-01'], '42 C 0002' => ['Gökhan Işık', '2027-01-02T10:00:00Z']]);
        $this->assertSame([[1], [2]], [$this->on(1), $this->on(2)]);
    }

    public function test_swap_in_one_round(): void
    {
        $this->send(['42 C 0001' => 'İsmail Şahin', '42 C 0002' => 'Gökhan Işık']);
        $this->send(['42 C 0001' => 'Gökhan Işık', '42 C 0002' => 'İsmail Şahin']);
        $this->assertSame([[2], [1]], [$this->on(1), $this->on(2)]);
    }

    public function test_removed_name_empties_the_vehicle_but_never_written_name_does_not(): void
    {
        $this->send(['42 C 0001' => 'İsmail Şahin', '42 C 0002' => 'Bilinmiyor']);
        $this->assertSame([2], $this->on(2));
        $this->send(['42 C 0001' => null, '42 C 0002' => null]);
        $this->assertSame([[], [2]], [$this->on(1), $this->on(2)]);
    }

    public function test_unknown_passive_and_duplicate_names_are_reported_not_guessed(): void
    {
        $this->driver(4, 'Pasif Kişi', null, ['is_active' => 0]);
        $this->driver(5, 'Ali Kaya', null, ['phone' => '0532 111 11 11']);
        $this->driver(6, 'Ali Kaya', null, ['phone' => '0532 222 22 22']);
        $sent = ['42 C 0001' => 'Yeni Kişi', '42 C 0002' => 'Pasif Kişi', '42 C 0003' => 'Ali Kaya', '06 AA 1' => 'Veli Çınar'];
        $this->assertSame(3, $this->send($sent)['problems']);
        $this->assertSame([[1], [2], [], []], [$this->on(1), $this->on(2), $this->on(3), $this->on(9)]);
        $this->assertSame(['Personel listesinde bu adla kimse yok', 'Personel pasif veya onay bekliyor', 'Aynı adla birden fazla personel var'], TakipDriverSync::problems(2)->pluck('reason')->all());

        // Personel eklenince ve telefon yazılınca kendiliğinden yerine oturur
        $this->driver(7, 'Yeni Kişi', null);
        $this->assertSame(1, $this->send(['42 C 0003' => ['Ali Kaya', null, '+90 532 222 2222']] + $sent)['problems']);
        $this->assertSame([[7], [6]], [$this->on(1), $this->on(3)]);
    }

    public function test_second_name_needs_the_same_phone(): void
    {
        $this->driver(8, 'Mehmet Ali Yılmaz', null, ['phone' => '05553334455']);
        $this->assertSame(1, $this->send(['42 C 0003' => 'Mehmet Yılmaz'])['problems']);
        $this->send(['42 C 0003' => ['Mehmet Yılmaz', null, '5553334455']]);
        $this->assertSame([8], $this->on(3));
    }
}
