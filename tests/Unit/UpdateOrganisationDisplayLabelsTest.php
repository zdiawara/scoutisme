<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UpdateOrganisationDisplayLabelsTest extends TestCase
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

        Schema::create('modules', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('nom');
        });

        Schema::create('fonctionnalites', function (Blueprint $table) {
            $table->increments('id');
            $table->string('description')->nullable();
        });
    }

    public function test_it_updates_existing_labels_and_can_revert_them(): void
    {
        DB::table('modules')->insert([
            'code' => 'organisations',
            'nom' => 'Organisations',
        ]);
        DB::table('fonctionnalites')->insert([
            ['description' => 'Affecter un adulte dans une organisation'],
            ['description' => 'Créer et modifier les paiements des membres de son organisation'],
            ['description' => 'Envoyer des mails aux membres de son organisation'],
        ]);

        $migration = require database_path('migrations/2026_12_15_121700_update_organisation_display_labels.php');
        $migration->up();

        $this->assertSame(
            'Structures/Organes',
            DB::table('modules')->where('code', 'organisations')->value('nom')
        );
        $this->assertSame([
            'Affecter un adulte dans une structure ou un organe',
            'Créer et modifier les paiements des membres de sa structure ou de son organe',
            'Envoyer des mails aux membres de sa structure ou de son organe',
        ], DB::table('fonctionnalites')->orderBy('id')->pluck('description')->all());

        $migration->down();

        $this->assertSame(
            'Organisations',
            DB::table('modules')->where('code', 'organisations')->value('nom')
        );
        $this->assertSame([
            'Affecter un adulte dans une organisation',
            'Créer et modifier les paiements des membres de son organisation',
            'Envoyer des mails aux membres de son organisation',
        ], DB::table('fonctionnalites')->orderBy('id')->pluck('description')->all());
    }
}
