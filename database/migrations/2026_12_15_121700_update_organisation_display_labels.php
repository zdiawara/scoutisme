<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FUNCTIONALITY_DESCRIPTIONS = [
        'Affecter un adulte dans une organisation' => 'Affecter un adulte dans une structure ou un organe',
        'Créer et modifier les paiements des membres de son organisation' => 'Créer et modifier les paiements des membres de sa structure ou de son organe',
        'Envoyer des mails aux membres de son organisation' => 'Envoyer des mails aux membres de sa structure ou de son organe',
    ];

    public function up(): void
    {
        DB::table('modules')
            ->where('code', 'organisations')
            ->update(['nom' => 'Structures/Organes']);

        $this->updateFunctionalityDescriptions(self::FUNCTIONALITY_DESCRIPTIONS);
    }

    public function down(): void
    {
        DB::table('modules')
            ->where('code', 'organisations')
            ->where('nom', 'Structures/Organes')
            ->update(['nom' => 'Organisations']);

        $this->updateFunctionalityDescriptions(array_flip(self::FUNCTIONALITY_DESCRIPTIONS));
    }

    private function updateFunctionalityDescriptions(array $descriptions): void
    {
        foreach ($descriptions as $current => $updated) {
            DB::table('fonctionnalites')
                ->where('description', $current)
                ->update(['description' => $updated]);
        }
    }
};
