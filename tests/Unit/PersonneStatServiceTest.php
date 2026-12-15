<?php

namespace Tests\Unit;

use App\Http\Services\PersonneStatService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonneStatServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('personnes', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->dateTime('date_debut')->nullable();
            $table->dateTime('date_fin')->nullable();
        });

        Carbon::setTestNow('2026-12-15 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_counts_adults_and_scouts_with_active_assignments_only(): void
    {
        DB::table('personnes')->insert([
            ['id' => 'scout-actif', 'type' => 'scout', 'date_debut' => '2026-12-14 12:00:00', 'date_fin' => null],
            ['id' => 'adulte-actif', 'type' => 'adulte', 'date_debut' => '2026-12-14 12:00:00', 'date_fin' => '2026-12-16 12:00:00'],
            ['id' => 'affectation-limite', 'type' => 'adulte', 'date_debut' => '2026-12-15 12:00:00', 'date_fin' => '2026-12-15 12:00:00'],
            ['id' => 'debut-futur', 'type' => 'adulte', 'date_debut' => '2026-12-16 12:00:00', 'date_fin' => null],
            ['id' => 'affectation-terminee', 'type' => 'scout', 'date_debut' => '2026-12-10 12:00:00', 'date_fin' => '2026-12-14 12:00:00'],
            ['id' => 'sans-affectation', 'type' => 'adulte', 'date_debut' => null, 'date_fin' => null],
        ]);

        $effectif = app(PersonneStatService::class)->getEffectifGeneral();

        $this->assertSame([
            'adultes' => 2,
            'total' => 3,
        ], $effectif);
    }
}
