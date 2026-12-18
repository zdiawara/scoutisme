<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Services\StatAccessService;
use App\Models\Organisation;
use Illuminate\Support\Facades\DB;

class OrganisationStatController extends Controller
{
    private StatAccessService $statAccessService;

    public function __construct(StatAccessService $statAccessService)
    {
        $this->statAccessService = $statAccessService;
    }

    public function statByRegion()
    {
        $this->statAccessService->assertNationalOrAbort();

        $data = DB::select("SELECT parent.nom, parent.id,
            SUM(
                CASE
                    WHEN enfant_nat.code = 'groupe' THEN 1
                    ELSE 0
                END
            ) as nombre_groupe,
            SUM(
                CASE
                    WHEN enfant_nat.code = 'unite' THEN 1
                    ELSE 0
                END
            ) as nombre_unite
        FROM organisations parent
            LEFT JOIN organisations enfant on JSON_CONTAINS(
                JSON_EXTRACT(enfant.parents, '$[*].id'), CONCAT('\"', parent.id, '\"')
            ) = 1
            LEFT JOIN natures n on n.id = parent.nature_id
            LEFT JOIN natures enfant_nat ON enfant_nat.id = enfant.nature_id
        WHERE n.code = 'region'
        GROUP BY parent.id
        ORDER BY parent.nom ASC", []);

        return [
            'data' => $data
        ];
    }

    public function countAll()
    {
        $this->statAccessService->assertNationalOrAbort();

        $data = DB::select("SELECT n.code, SUM(
                CASE
                    WHEN (
                        n.code = 'region'
                        and uo.id is not null
                    ) THEN 1
                    WHEN (
                        n.code = 'groupe'
                        and uo.id is not null
                    ) THEN 1
                    WHEN (
                        n.code = 'unite'
                        and uo.id is not null
                    ) THEN 1
                    WHEN (
                        n.code = 'national'
                        and uo.id is not null
                    ) THEN 1
                    ELSE 0
                END
                ) as nombre
            FROM natures n
                LEFT JOIN organisations uo ON uo.nature_id = n.id
            GROUP BY
                n.id
            ORDER BY n.code ASC", []);

        return [
            'data' => $data
        ];
    }

    public function countEnfants(Organisation $organisation)
    {
        $this->statAccessService->assertCanAccessOrganisation($organisation);

        $data = DB::select("SELECT enfant_nat.code, COUNT(enfant.id) as nombre
            FROM organisations parent
            LEFT JOIN organisations enfant on (
                enfant.id != parent.id
                AND JSON_CONTAINS(
                    JSON_EXTRACT(enfant.parents, '$[*].id'), CONCAT('\"', parent.id, '\"')
                ) = 1
            )
            LEFT JOIN natures enfant_nat ON enfant_nat.id = enfant.nature_id
            WHERE parent.id = :organisationId
              AND enfant_nat.code in ('groupe', 'unite')
            GROUP BY enfant_nat.code
            ORDER BY enfant_nat.code ASC", [
            'organisationId' => $organisation->id,
        ]);

        $organisation->loadMissing('nature');

        return [
            'data' => $data,
            'organisation' => [
                'id' => $organisation->id,
                'nom' => $organisation->nom,
                'nature' => $organisation->nature?->code,
            ],
        ];
    }
}
