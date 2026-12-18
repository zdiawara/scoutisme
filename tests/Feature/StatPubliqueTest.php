<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StatPubliqueTest extends TestCase
{
    private const URL = '/api/public/stats/effectifs';

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Base en mémoire : la base MySQL de développement n'est jamais touchée.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');

        Schema::create('natures', function (Blueprint $table) {
            $table->string('id');
            $table->string('code');
        });
        Schema::create('genres', function (Blueprint $table) {
            $table->string('id');
            $table->string('code');
        });
        Schema::create('organisations', function (Blueprint $table) {
            $table->string('id');
            $table->string('nom');
            $table->string('nature_id');
            $table->json('parents')->nullable();
        });
        Schema::create('personnes', function (Blueprint $table) {
            $table->string('id');
            $table->string('nom');
            $table->string('type');
            $table->string('genre_id');
            $table->string('organisation_id')->nullable();
            $table->dateTime('date_debut')->nullable();
            $table->dateTime('date_fin')->nullable();
        });

        foreach (['national', 'region', 'unite'] as $code) {
            DB::table('natures')->insert(['id' => $code, 'code' => $code]);
        }
        foreach (['h', 'f'] as $code) {
            DB::table('genres')->insert(['id' => $code, 'code' => $code]);
        }

        $this->organisation('national', 'national');
        foreach (['A', 'B', 'C'] as $region) {
            $this->organisation($region, 'region', ['national']);
            $this->organisation("unite-$region", 'unite', ['national', $region]);
        }

        Carbon::setTestNow('2026-12-18 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_aucune_donnee_nominative_et_lecture_seule(): void
    {
        $this->personnes(20, 'scout', 'h', 'unite-A');

        $this->getJson(self::URL)
            ->assertOk()
            ->assertDontSee('NomConfidentiel')
            ->assertDontSee('unite-A');
        $this->postJson(self::URL)->assertStatus(405);
    }

    public function test_effectifs_par_region_et_par_genre_sans_authentification(): void
    {
        $this->personnes(20, 'scout', 'h', 'unite-A');
        $this->personnes(15, 'scout', 'f', 'unite-A');
        $this->personnes(12, 'adulte', 'h', 'A');
        $this->personnes(11, 'adulte', 'f', 'national');

        $this->getJson(self::URL)
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin')
            ->assertJsonPath('data.national.scouts', ['total' => 35, 'masculin' => 20, 'feminin' => 15])
            ->assertJsonPath('data.national.adultes', ['total' => 23, 'masculin' => 12, 'feminin' => 11])
            ->assertJsonPath('data.regions.0', [
                'nom' => 'A',
                'scouts' => ['total' => 35, 'masculin' => 20, 'feminin' => 15],
                'adultes' => ['total' => 12, 'masculin' => 12, 'feminin' => 0],
            ])
            ->assertJsonPath('data.regions.1.scouts.total', 0)
            ->assertJsonPath('data.hors_region.adultes.total', 11);
    }

    public function test_seuls_les_membres_actifs_sont_comptes(): void
    {
        $this->personnes(10, 'scout', 'h', 'unite-A');
        $this->personnes(10, 'scout', 'h', 'unite-A', fin: '2026-12-18 12:00:00');
        $this->personnes(10, 'scout', 'h', 'unite-A', fin: '2026-12-17 12:00:00');
        $this->personnes(10, 'scout', 'h', 'unite-A', debut: '2026-12-19 12:00:00');
        $this->personnes(10, 'scout', 'h', 'unite-A', debut: null);

        $this->getJson(self::URL)->assertJsonPath('data.national.scouts.total', 20);
    }

    public function test_un_petit_effectif_ne_peut_pas_etre_retrouve_par_soustraction(): void
    {
        $this->personnes(3, 'scout', 'h', 'unite-A');
        $this->personnes(30, 'scout', 'h', 'unite-B');
        $this->personnes(50, 'scout', 'h', 'unite-C');

        $this->getJson(self::URL)
            ->assertJsonPath('data.national.scouts.total', 83)
            ->assertJsonPath('data.regions.0.scouts.total', null)
            ->assertJsonPath('data.regions.1.scouts.total', null)
            ->assertJsonPath('data.regions.2.scouts.total', 50);
    }

    public function test_un_genre_peu_represente_est_masque_mais_le_total_reste_publie(): void
    {
        $this->personnes(40, 'scout', 'h', 'unite-A');
        $this->personnes(2, 'scout', 'f', 'unite-A');
        $this->personnes(30, 'scout', 'h', 'unite-B');
        $this->personnes(30, 'scout', 'f', 'unite-B');
        $this->personnes(50, 'scout', 'h', 'unite-C');
        $this->personnes(50, 'scout', 'f', 'unite-C');

        $masque = fn ($total) => ['total' => $total, 'masculin' => null, 'feminin' => null];

        $this->getJson(self::URL)
            ->assertJsonPath('data.regions.0.scouts', $masque(42))
            ->assertJsonPath('data.regions.1.scouts', $masque(60))
            ->assertJsonPath('data.regions.2.scouts', ['total' => 100, 'masculin' => 50, 'feminin' => 50]);
    }

    public function test_un_petit_effectif_national_est_masque(): void
    {
        $this->personnes(4, 'adulte', 'f', 'national');

        $this->getJson(self::URL)
            ->assertJsonPath('data.national.adultes', ['total' => null, 'masculin' => null, 'feminin' => null])
            ->assertJsonPath('data.hors_region.adultes.total', null);
    }

    public function test_les_chiffres_sont_actualises_une_fois_par_jour(): void
    {
        $this->personnes(10, 'scout', 'h', 'unite-A');
        $this->getJson(self::URL)->assertJsonPath('data.national.scouts.total', 10);

        $this->personnes(10, 'scout', 'h', 'unite-A');
        $this->getJson(self::URL)->assertJsonPath('data.national.scouts.total', 10);

        Carbon::setTestNow('2026-12-19 12:00:01');
        $this->getJson(self::URL)->assertJsonPath('data.national.scouts.total', 20);
    }

    private function organisation(string $id, string $nature, array $parents = []): void
    {
        DB::table('organisations')->insert([
            'id' => $id,
            'nom' => $id,
            'nature_id' => $nature,
            'parents' => json_encode(array_map(fn ($parent) => ['id' => $parent], $parents)),
        ]);
    }

    private function personnes(
        int $nombre,
        string $type,
        string $genre,
        string $organisation,
        ?string $debut = '2026-01-01 00:00:00',
        ?string $fin = null
    ): void {
        for ($i = 0; $i < $nombre; $i++) {
            DB::table('personnes')->insert([
                'id' => 'p'.++$this->sequence,
                'nom' => 'NomConfidentiel',
                'type' => $type,
                'genre_id' => $genre,
                'organisation_id' => $organisation,
                'date_debut' => $debut,
                'date_fin' => $fin,
            ]);
        }
    }
}
