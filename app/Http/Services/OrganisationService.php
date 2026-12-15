<?php

namespace App\Http\Services;

use App\Helpers\Nature as NatureCode;
use App\Models\Nature;
use App\Models\Organisation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganisationService
{
    public function create(array $body)
    {
        $this->validateNameWithinRegion($body);

        $organisation = Organisation::create(collect($body)->merge([
            'code' => $this->buildCode($body['nom'], $body['parent_id'] ?? null),
        ])->toArray());

        Log::info('Organisation créée', [
            'organisation_id' => $organisation->id,
            'code' => $organisation->code,
        ]);

        return $organisation;
    }

    private function buildCode(string $nomOrganisation, ?string $parentId = null, ?string $ignoreId = null): string
    {
        $nom = strtoupper(str_replace(' ', '', $nomOrganisation));
        $baseCode = substr(str_pad($nom, 4, '-', STR_PAD_RIGHT), 0, 4);

        if (! $this->codeExists($baseCode, $ignoreId)) {
            return $baseCode;
        }

        $suffixSource = $parentId ?? (string) Str::uuid();
        $suffix = strtoupper(substr(str_replace('-', '', $suffixSource), 0, 8));
        $code = "{$baseCode}-{$suffix}";
        $sequence = 1;

        while ($this->codeExists($code, $ignoreId)) {
            $code = "{$baseCode}-{$suffix}-{$sequence}";
            $sequence++;
        }

        return $code;
    }

    private function codeExists(string $code, ?string $ignoreId = null): bool
    {
        return Organisation::query()
            ->where('code', $code)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function validateNameWithinRegion(array $body, ?Organisation $organisation = null): void
    {
        if (
            $organisation !== null
            && ! array_key_exists('nom', $body)
            && ! array_key_exists('nature_id', $body)
            && ! array_key_exists('parent_id', $body)
        ) {
            return;
        }

        $nom = $body['nom'] ?? $organisation?->nom;
        $natureId = $body['nature_id'] ?? $organisation?->nature_id;
        $parentId = array_key_exists('parent_id', $body)
            ? $body['parent_id']
            : $organisation?->parent_id;

        if (! is_string($nom) || $natureId === null) {
            return;
        }

        $nature = Nature::find($natureId);
        if ($nature === null || ! in_array($nature->code, [NatureCode::GROUPE, NatureCode::UNITE], true)) {
            return;
        }

        $regionId = $this->findRegionId($parentId);
        if ($regionId === null) {
            return;
        }

        $duplicates = Organisation::query()
            ->where('nature_id', $natureId)
            ->where('nom', $nom)
            ->when($organisation, fn ($query) => $query->where('id', '!=', $organisation->id))
            ->get(['id']);

        foreach ($duplicates as $duplicate) {
            if ($this->findRegionId($duplicate->id) === $regionId) {
                $message = $nature->code === NatureCode::GROUPE
                    ? 'Un groupe portant ce nom existe déjà dans cette région.'
                    : 'Une unité portant ce nom existe déjà dans cette région.';

                throw ValidationException::withMessages(['nom' => $message]);
            }
        }
    }

    private function findRegionId(?string $organisationId): ?string
    {
        $visited = [];

        while ($organisationId !== null && ! isset($visited[$organisationId])) {
            $visited[$organisationId] = true;
            $organisation = Organisation::with('nature')->find($organisationId);

            if ($organisation === null) {
                return null;
            }

            if ($organisation->nature?->code === NatureCode::REGION) {
                return $organisation->id;
            }

            $organisationId = $organisation->parent_id;
        }

        return null;
    }

    public function update(Organisation $organisation, array $body)
    {
        $this->validateNameWithinRegion($body, $organisation);

        $hasNom = isset($body['nom']);
        $parentId = array_key_exists('parent_id', $body) ? $body['parent_id'] : $organisation->parent_id;

        $data = array_merge(
            $body,
            $hasNom ? [
                'code' => $this->buildCode($body['nom'], $parentId, $organisation->id),
            ] : []
        );

        $organisation->update($data);

        if (isset($body['nom'])) {
            DB::unprepared("UPDATE organisations o SET parents = compute_parents(o.parent_id) 
                WHERE JSON_CONTAINS(JSON_EXTRACT(o.parents, '$[*].id') ,  '\"".$organisation->id."\"') = 1;
            ");
        }

        Log::info('Organisation mise à jour', [
            'organisation_id' => $organisation->id,
        ]);

        return $organisation;
    }

    public function readDirection(string $organisationId, $body)
    {
        $typeId = collect($body)->get('typeId', null);

        $data = collect(DB::select(
            'SELECT a.id, a.date_debut, a.date_fin, f.type_id,
                IF(p.id is not null, 
                    JSON_OBJECT("id", CAST(p.id AS CHAR(200)), "nom", p.nom, "prenom", p.prenom, "code", p.code), 
                    null
                ) as personne,

                JSON_OBJECT("id", CAST(f.id AS CHAR(200)), "nom", f.nom) as fonction

            FROM fonctions f 
                INNER JOIN organisations o on o.nature_id = f.nature_id
                LEFT JOIN attributions a on (a.fonction_id = f.id and a.organisation_id = o.id and (a.date_fin is null or a.date_fin >= now()) )
                LEFT JOIN personnes p on p.id = a.personne_id
            WHERE o.id = :organisationId and f.categorie = "direction";
            ',
            ['organisationId' => $organisationId]
        ))->map(function ($item) {
            $item->personne = json_decode($item->personne);
            $item->fonction = json_decode($item->fonction);

            return $item;
        });

        if ($typeId != null) {
            return $data->filter(function ($item) use ($typeId) {
                return $item->type_id == $typeId;
            })->values();
        }

        return $data->values();
    }

    public function findByNature(string $nature)
    {
        return Organisation::whereHas('nature', function ($q) use ($nature) {
            $q->where('code', $nature);
        })->get();
    }
}
