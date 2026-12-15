<?php

namespace Tests\Feature;

use App\Helpers\Nature as NatureCode;
use App\Http\Services\OrganisationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrganisationNameUniquenessTest extends TestCase
{
    private array $natureIds;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('natures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('code')->unique();
            $table->timestamps();
        });

        Schema::create('organisations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('code')->unique();
            $table->uuid('nature_id');
            $table->uuid('parent_id')->nullable();
            $table->json('parents')->nullable();
            $table->integer('etat')->default(1);
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->string('subject_type')->nullable();
            $table->uuid('subject_id')->nullable();
            $table->string('causer_type')->nullable();
            $table->uuid('causer_id')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();
            $table->string('event')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
        });

        $this->natureIds = [
            NatureCode::REGION => Str::uuid()->toString(),
            NatureCode::GROUPE => Str::uuid()->toString(),
            NatureCode::UNITE => Str::uuid()->toString(),
        ];

        foreach ($this->natureIds as $code => $id) {
            DB::table('natures')->insert([
                'id' => $id,
                'nom' => ucfirst($code),
                'code' => $code,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function test_group_names_may_repeat_in_different_regions(): void
    {
        $regionOne = $this->createRegion('Région 1');
        $regionTwo = $this->createRegion('Région 2');
        $service = new OrganisationService;

        $first = $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $regionOne));
        $second = $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $regionTwo));

        $this->assertSame($first->nom, $second->nom);
        $this->assertNotSame($first->code, $second->code);
    }

    public function test_group_names_remain_unique_within_the_same_region(): void
    {
        $region = $this->createRegion('Région');
        $service = new OrganisationService;
        $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $region));

        $this->expectException(ValidationException::class);
        $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $region));
    }

    public function test_unit_names_are_unique_in_a_region_but_may_repeat_in_another(): void
    {
        $regionOne = $this->createRegion('Région 1');
        $regionTwo = $this->createRegion('Région 2');
        $service = new OrganisationService;

        $groupOne = $service->create($this->organisationInput('Groupe A', NatureCode::GROUPE, $regionOne));
        $groupTwo = $service->create($this->organisationInput('Groupe B', NatureCode::GROUPE, $regionOne));
        $groupThree = $service->create($this->organisationInput('Groupe C', NatureCode::GROUPE, $regionTwo));

        $firstUnit = $service->create($this->organisationInput('Les Lions', NatureCode::UNITE, $groupOne->id));
        $otherRegionUnit = $service->create($this->organisationInput('Les Lions', NatureCode::UNITE, $groupThree->id));

        $this->assertSame($firstUnit->nom, $otherRegionUnit->nom);
        $this->assertNotSame($firstUnit->code, $otherRegionUnit->code);

        $this->expectException(ValidationException::class);
        $service->create($this->organisationInput('Les Lions', NatureCode::UNITE, $groupTwo->id));
    }

    public function test_update_cannot_move_a_duplicate_name_into_the_same_region(): void
    {
        $regionOne = $this->createRegion('Région 1');
        $regionTwo = $this->createRegion('Région 2');
        $service = new OrganisationService;

        $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $regionOne));
        $groupInRegionTwo = $service->create($this->organisationInput('Les Scouts', NatureCode::GROUPE, $regionTwo));

        $this->expectException(ValidationException::class);
        $service->update($groupInRegionTwo, ['parent_id' => $regionOne]);
    }

    private function createRegion(string $nom): string
    {
        $id = Str::uuid()->toString();

        DB::table('organisations')->insert([
            'id' => $id,
            'nom' => $nom,
            'code' => Str::upper(Str::random(4)),
            'nature_id' => $this->natureIds[NatureCode::REGION],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function organisationInput(string $nom, string $nature, string $parentId): array
    {
        return [
            'nom' => $nom,
            'nature_id' => $this->natureIds[$nature],
            'parent_id' => $parentId,
        ];
    }
}
