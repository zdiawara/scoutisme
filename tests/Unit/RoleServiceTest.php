<?php

namespace Tests\Unit;

use App\Http\Services\RoleService;
use App\Models\Habilitation;
use App\Models\Role;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleServiceTest extends TestCase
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

        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('code');
            $table->json('perimetres');
            $table->json('fonctions');
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('modified_by')->nullable();
        });

        Schema::create('habilitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('role_id');
            $table->uuid('fonctionnalite_id');
            $table->timestamps();
            $table->uuid('created_by')->nullable();
            $table->uuid('modified_by')->nullable();
        });
    }

    public function test_update_removes_all_habilitations_when_an_empty_list_is_provided(): void
    {
        $role = Role::withoutEvents(fn () => Role::create([
            'nom' => 'Gestionnaire',
            'code' => (string) Str::uuid(),
            'perimetres' => [],
            'fonctions' => [],
        ]));
        $habilitation = Habilitation::create([
            'role_id' => $role->id,
            'fonctionnalite_id' => (string) Str::uuid(),
        ]);

        Role::withoutEvents(fn () => app(RoleService::class)->update($role, [
            'fonctionnalites' => [],
        ]));

        $this->assertDatabaseMissing('habilitations', ['id' => $habilitation->id]);
    }

    public function test_update_preserves_habilitations_when_the_list_is_omitted(): void
    {
        $role = Role::withoutEvents(fn () => Role::create([
            'nom' => 'Gestionnaire',
            'code' => (string) Str::uuid(),
            'perimetres' => [],
            'fonctions' => [],
        ]));
        $habilitation = Habilitation::create([
            'role_id' => $role->id,
            'fonctionnalite_id' => (string) Str::uuid(),
        ]);

        Role::withoutEvents(fn () => app(RoleService::class)->update($role, [
            'nom' => 'Gestionnaire modifié',
        ]));

        $this->assertDatabaseHas('habilitations', ['id' => $habilitation->id]);
    }
}
