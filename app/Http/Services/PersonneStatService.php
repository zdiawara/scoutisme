<?php

namespace App\Http\Services;

use App\Helpers\Nature;
use Illuminate\Support\Facades\DB;

class PersonneStatService
{

    private OrganisationService $organisationService;
    private TypeOrganisationService $typeOrganisationService;

    public function __construct(OrganisationService $organisationService, TypeOrganisationService $typeOrganisationService)
    {
        $this->organisationService = $organisationService;
        $this->typeOrganisationService = $typeOrganisationService;
    }

    public function getEffectifGeneral(): array
    {
        $now = now();
        $effectifs = DB::table('personnes')
            ->whereNotNull('date_debut')
            ->where('date_debut', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->whereNull('date_fin')
                    ->orWhere('date_fin', '>=', $now);
            })
            ->whereIn('type', ['scout', 'adulte'])
            ->select('type')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $adultes = (int) $effectifs->get('adulte', 0);
        $scouts = (int) $effectifs->get('scout', 0);

        return [
            'adultes' => $adultes,
            'total' => $adultes + $scouts,
        ];
    }


    public function getStatCotisationScoutByRegion(?int $annee = null)
    {
        $annee = $annee ?: (int) date('Y');

        $data = collect(DB::select("SELECT
                parent.nom,
                parent.id,
                SUM(
                    CASE
                        WHEN scouts.cotisation_a_jour IS NOT NULL THEN scouts.cotisation_a_jour
                        ELSE 0
                    END
                ) as cotisation_a_jour,
                SUM(
                    CASE
                        WHEN scouts.cotisation_non_a_jour IS NOT NULL THEN scouts.cotisation_non_a_jour
                        ELSE 0
                    END
                ) as cotisation_non_a_jour,
                scouts.type_id as type_id
            FROM
                organisations parent
                INNER JOIN natures n_parent on n_parent.id = parent.nature_id
                INNER JOIN (
                    SELECT
                        o.id AS orga_id, o.parents AS orga_parents, tuo.id AS type_id, SUM(
                            CASE
                                WHEN c.id IS NOT NULL AND c.montant_restant = 0 THEN 1
                                ELSE 0
                            END
                        ) as cotisation_a_jour, SUM(
                            CASE
                                WHEN c.id IS NULL OR c.montant_restant != 0 THEN 1
                                ELSE 0
                            END
                        ) as cotisation_non_a_jour
                    FROM
                        personnes p
                        LEFT JOIN cotisations c on c.personne_id = p.id AND c.annee = :annee
                        INNER JOIN organisations o on o.id = p.organisation_id
                        INNER JOIN types_organisations tuo on tuo.id = o.type_id
                        INNER JOIN natures n on n.id = o.nature_id
                    WHERE
                        n.code = 'unite'
                        AND p.type = 'scout'
                        AND tuo.nature_id = n.id
                        AND (
                            p.date_fin is null
                            or p.date_fin >= now()
                        )
                    GROUP BY
                        o.id, tuo.id
                ) scouts ON JSON_CONTAINS(
                    JSON_EXTRACT(
                        scouts.orga_parents, '$[*].id'
                    ), CONCAT('\"', parent.id, '\"')
                ) = 1
            WHERE
                n_parent.code = 'region'
            GROUP BY
                parent.id,
                scouts.type_id", ['annee' => $annee]));

        $typesOrganisations = $this->typeOrganisationService->findByNature(Nature::UNITE);

        $items = $this->organisationService->findByNature(Nature::REGION)
            ->map(function ($organisation) use ($typesOrganisations, $data) {

                $lines =  $typesOrganisations->reduce(function ($prev, $typeOrganisation) use ($data, $organisation) {

                    $orgs = $data->filter(function ($item) use ($typeOrganisation, $organisation) {
                        return $item->type_id === $typeOrganisation->id && $item->id === $organisation->id;
                    });

                    $cotisation_a_jour = $orgs->map(function ($item) {
                        return $item->cotisation_a_jour;
                    })->sum();

                    $cotisation_non_a_jour = $orgs->map(function ($item) {
                        return $item->cotisation_non_a_jour;
                    })->sum();

                    $prev[$typeOrganisation->code] = [
                        'cotisation_a_jour' => $cotisation_a_jour,
                        'cotisation_non_a_jour' => $cotisation_non_a_jour
                    ];
                    return $prev;
                }, []);

                $cumul = collect($lines)->reduce(function ($prev, $item) {
                    $prev['cotisation_a_jour'] += $item['cotisation_a_jour'];
                    $prev['cotisation_non_a_jour'] += $item['cotisation_non_a_jour'];
                    return $prev;
                }, [
                    'cotisation_a_jour' => 0,
                    'cotisation_non_a_jour' => 0
                ]);

                return array_merge([
                    'nom' => $organisation->nom,
                    'id' => $organisation->id,
                    'cumul' => $cumul,
                ], $lines);
            });


        return [
            'data' => $items,
            'headers' => array_merge(
                [[
                    'nom' => 'Région',
                    'code' => 'nom'
                ]],
                $typesOrganisations->map(function ($item) {
                    return [
                        'nom' => $item->membre,
                        'code' => $item->code
                    ];
                })->toArray(),
                [[
                    'nom' => 'Cumul',
                    'code' => 'cumul'
                ]]
            ),
            'headers_2' => array_merge(
                $typesOrganisations->flatMap(function ($item) {
                    return [
                        [
                            'nom' => "A jour",
                            'code' => $item->id . "_a_jour"
                        ],
                        [
                            'nom' => "Non à jour",
                            'code' => $item->id . "_non_a_jour"
                        ]
                    ];
                })->toArray(),
                [[
                    'nom' => 'A jour',
                    'code' => 'effectif_a_jour'
                ]],
                [[
                    'nom' => 'Non à jour',
                    'code' => 'effectif_non__a_jour'
                ]]
            ),
            'annee' => $annee,
        ];
    }


    public function getStatCotisationAdulte(?int $annee = null)
    {
        $annee = $annee ?: (int) date('Y');

        $data = DB::select("SELECT
            n.nom,
            n.code,
            SUM(
                CASE
                    WHEN c.etat = 'a_jour' THEN 1
                    ELSE 0
                END
            ) as cotisation_a_jour,
            SUM(
                CASE
                    WHEN c.etat = 'a_jour' THEN 0
                    ELSE 1
                END
            ) as cotisation_non_a_jour
        FROM
            natures n
            LEFT JOIN organisations o on o.nature_id = n.id
            LEFT JOIN personnes p on p.organisation_id = o.id
            LEFT JOIN cotisations c on c.personne_id = p.id AND c.annee = :annee
        WHERE
            n.code in (
                'national',
                'groupe',
                'region',
                'unite'
            )
            AND p.type = 'adulte'
            AND (
                p.date_fin is null
                or p.date_fin >= now()
            )
        GROUP BY
            o.nature_id", ['annee' => $annee]);

        return $data;
    }

    public function getStatCotisation(?int $annee = null)
    {
        $annee = $annee ?: (int) date('Y');
        $statScout = $this->getStatCotisationScoutByRegion($annee);
        $statAdulte = collect($this->getStatCotisationAdulte($annee));


        $adulteData = [
            'header' => [
                'nom' => 'Etat',
                'code' => 'etat',
                'unite' => 'Unité',
                'groupe' => 'Groupe',
                'region' => 'Région',
                'national' => 'National     ',
            ],
            'data' => [
                array_merge([
                    'nom' => 'Cotisation à jour',
                    'code' => 'cotisation_a_jour',
                ], $statAdulte->flatMap(fn($item) => [
                    $item->code => $item->cotisation_a_jour
                ])->toArray()),

                array_merge([
                    'nom' => 'Cotisation non à jour',
                    'code' => 'cotisation_non_a_jour',
                ], $statAdulte->flatMap(fn($item) => [
                    $item->code => $item->cotisation_non_a_jour
                ])->toArray())
            ]
        ];

        return [
            'adultes' => $adulteData,
            'scouts' => $statScout,
            'annee' => $annee,
        ];
    }

    /**
     * Effectifs scouts sous une organisation (region -> par groupe, groupe -> par unite).
     */
    public function getEffectifSousOrganisation(string $organisationId, string $childNatureCode)
    {
        $data = collect(DB::select("SELECT
                parent.nom,
                parent.id,
                SUM(
                    CASE
                        WHEN nb_scouts.nb IS NOT NULL THEN nb_scouts.nb
                        ELSE 0
                    END
                ) as nbscout,
                nb_scouts.type_id
            FROM organisations parent
            INNER JOIN natures n_parent on n_parent.id = parent.nature_id
            INNER JOIN (
                SELECT
                    o.id AS orga_id,
                    tuo.id AS type_id,
                    COUNT(p.id) AS nb,
                    o.parents AS parents
                FROM personnes p
                    INNER JOIN organisations o on o.id = p.organisation_id
                    INNER JOIN types_organisations tuo on tuo.id = o.type_id
                    INNER JOIN natures n on n.id = o.nature_id
                WHERE
                    n.code = 'unite'
                    AND p.type = 'scout'
                    AND tuo.nature_id = n.id
                    AND (
                        p.date_fin is null
                        or p.date_fin >= now()
                    )
                GROUP BY
                    o.id,
                    tuo.id
            ) nb_scouts ON JSON_CONTAINS(JSON_EXTRACT(nb_scouts.parents, '$[*].id'), CONCAT('\"', parent.id, '\"') ) = 1
            WHERE n_parent.code = :childNature
              AND (
                    parent.id = :organisationId
                    OR JSON_CONTAINS(JSON_EXTRACT(parent.parents, '$[*].id'), CONCAT('\"', :organisationId2, '\"')) = 1
              )
            GROUP BY parent.id, nb_scouts.type_id", [
            'childNature' => $childNatureCode,
            'organisationId' => $organisationId,
            'organisationId2' => $organisationId,
        ]));

        $typesOrganisations = $this->typeOrganisationService->findByNature(Nature::UNITE);

        $parents = \App\Models\Organisation::whereHas('nature', function ($q) use ($childNatureCode) {
            $q->where('code', $childNatureCode);
        })
            ->where(function ($q) use ($organisationId) {
                $q->where('id', $organisationId)
                    ->orWhereRaw(
                        "JSON_CONTAINS(JSON_EXTRACT(parents, '$[*].id'), CONCAT('\"', ?, '\"')) = 1",
                        [$organisationId]
                    );
            })
            ->orderBy('nom')
            ->get();

        $items = $parents->map(function ($organisation) use ($typesOrganisations, $data) {
            $sums = $typesOrganisations->reduce(function ($prev, $typeOrganisation) use ($data, $organisation) {
                $sum = $data->filter(function ($item) use ($typeOrganisation, $organisation) {
                    return $item->type_id === $typeOrganisation->id && $item->id === $organisation->id;
                })->map(function ($item) {
                    return $item->nbscout;
                })->sum();
                $prev[$typeOrganisation->code] = $sum;
                return $prev;
            }, []);

            $cumul = collect($sums)->sum();

            return array_merge([
                'nom' => $organisation->nom,
                'id' => $organisation->id,
                'cumul' => $cumul
            ], $sums);
        });

        $firstCol = $childNatureCode === Nature::GROUPE ? 'Groupe' : 'Unité';

        return [
            'data' => $items,
            'headers' => array_merge(
                [['nom' => $firstCol, 'code' => 'nom']],
                $typesOrganisations->map(function ($item) {
                    return [
                        'nom' => $item->membre,
                        'code' => $item->code
                    ];
                })->toArray(),
                [['nom' => 'Effectif', 'code' => 'cumul']]
            )
        ];
    }

    public function getCotisationSousOrganisation(string $organisationId, string $childNatureCode, ?int $annee = null)
    {
        $annee = $annee ?: (int) date('Y');

        $data = collect(DB::select("SELECT
                parent.nom,
                parent.id,
                SUM(
                    CASE
                        WHEN scouts.cotisation_a_jour IS NOT NULL THEN scouts.cotisation_a_jour
                        ELSE 0
                    END
                ) as cotisation_a_jour,
                SUM(
                    CASE
                        WHEN scouts.cotisation_non_a_jour IS NOT NULL THEN scouts.cotisation_non_a_jour
                        ELSE 0
                    END
                ) as cotisation_non_a_jour,
                scouts.type_id as type_id
            FROM
                organisations parent
                INNER JOIN natures n_parent on n_parent.id = parent.nature_id
                INNER JOIN (
                    SELECT
                        o.id AS orga_id, o.parents AS orga_parents, tuo.id AS type_id, SUM(
                            CASE
                                WHEN c.id IS NOT NULL AND c.montant_restant = 0 THEN 1
                                ELSE 0
                            END
                        ) as cotisation_a_jour, SUM(
                            CASE
                                WHEN c.id IS NULL OR c.montant_restant != 0 THEN 1
                                ELSE 0
                            END
                        ) as cotisation_non_a_jour
                    FROM
                        personnes p
                        LEFT JOIN cotisations c on c.personne_id = p.id AND c.annee = :annee
                        INNER JOIN organisations o on o.id = p.organisation_id
                        INNER JOIN types_organisations tuo on tuo.id = o.type_id
                        INNER JOIN natures n on n.id = o.nature_id
                    WHERE
                        n.code = 'unite'
                        AND p.type = 'scout'
                        AND tuo.nature_id = n.id
                        AND (
                            p.date_fin is null
                            or p.date_fin >= now()
                        )
                    GROUP BY
                        o.id, tuo.id
                ) scouts ON JSON_CONTAINS(
                    JSON_EXTRACT(
                        scouts.orga_parents, '$[*].id'
                    ), CONCAT('\"', parent.id, '\"')
                ) = 1
            WHERE
                n_parent.code = :childNature
                AND (
                    parent.id = :organisationId
                    OR JSON_CONTAINS(JSON_EXTRACT(parent.parents, '$[*].id'), CONCAT('\"', :organisationId2, '\"')) = 1
                )
            GROUP BY
                parent.id,
                scouts.type_id", [
            'annee' => $annee,
            'childNature' => $childNatureCode,
            'organisationId' => $organisationId,
            'organisationId2' => $organisationId,
        ]));

        $typesOrganisations = $this->typeOrganisationService->findByNature(Nature::UNITE);
        $parents = \App\Models\Organisation::whereHas('nature', function ($q) use ($childNatureCode) {
            $q->where('code', $childNatureCode);
        })
            ->where(function ($q) use ($organisationId) {
                $q->where('id', $organisationId)
                    ->orWhereRaw(
                        "JSON_CONTAINS(JSON_EXTRACT(parents, '$[*].id'), CONCAT('\"', ?, '\"')) = 1",
                        [$organisationId]
                    );
            })
            ->orderBy('nom')
            ->get();

        $items = $parents->map(function ($organisation) use ($typesOrganisations, $data) {
            $lines = $typesOrganisations->reduce(function ($prev, $typeOrganisation) use ($data, $organisation) {
                $orgs = $data->filter(function ($item) use ($typeOrganisation, $organisation) {
                    return $item->type_id === $typeOrganisation->id && $item->id === $organisation->id;
                });

                $prev[$typeOrganisation->code] = [
                    'cotisation_a_jour' => $orgs->map(fn($item) => $item->cotisation_a_jour)->sum(),
                    'cotisation_non_a_jour' => $orgs->map(fn($item) => $item->cotisation_non_a_jour)->sum(),
                ];
                return $prev;
            }, []);

            $cumul = collect($lines)->reduce(function ($prev, $item) {
                $prev['cotisation_a_jour'] += $item['cotisation_a_jour'];
                $prev['cotisation_non_a_jour'] += $item['cotisation_non_a_jour'];
                return $prev;
            }, [
                'cotisation_a_jour' => 0,
                'cotisation_non_a_jour' => 0
            ]);

            return array_merge([
                'nom' => $organisation->nom,
                'id' => $organisation->id,
                'cumul' => $cumul,
            ], $lines);
        });

        $firstCol = $childNatureCode === Nature::GROUPE ? 'Groupe' : 'Unité';

        return [
            'data' => $items,
            'headers' => array_merge(
                [['nom' => $firstCol, 'code' => 'nom']],
                $typesOrganisations->map(fn($item) => [
                    'nom' => $item->membre,
                    'code' => $item->code
                ])->toArray(),
                [['nom' => 'Cumul', 'code' => 'cumul']]
            ),
            'headers_2' => array_merge(
                $typesOrganisations->flatMap(fn($item) => [
                    ['nom' => 'A jour', 'code' => $item->id . '_a_jour'],
                    ['nom' => 'Non à jour', 'code' => $item->id . '_non_a_jour'],
                ])->toArray(),
                [
                    ['nom' => 'A jour', 'code' => 'effectif_a_jour'],
                    ['nom' => 'Non à jour', 'code' => 'effectif_non__a_jour'],
                ]
            ),
            'annee' => $annee,
        ];
    }

    public function getGenreSousOrganisation(string $organisationId, ?int $annee = null)
    {
        $annee = $annee ?: (int) date('Y');

        $data = collect(DB::select("SELECT
                enfant.type_id as type_id,
                SUM(CASE WHEN g.code = 'h' THEN 1 ELSE 0 END) as nombre_homme,
                SUM(CASE WHEN g.code = 'f' THEN 1 ELSE 0 END) as nombre_femme
            FROM
                organisations enfant
                INNER JOIN natures n_enfant on n_enfant.id = enfant.nature_id
                INNER JOIN personnes p on p.organisation_id = enfant.id
                INNER JOIN genres g on g.id = p.genre_id
            WHERE
                p.type = 'scout'
                AND n_enfant.code = 'unite'
                AND (
                    enfant.id = :organisationId
                    OR JSON_CONTAINS(JSON_EXTRACT(enfant.parents, '$[*].id'), CONCAT('\"', :organisationId2, '\"')) = 1
                )
                AND (
                    p.date_fin is null
                    or p.date_fin >= now()
                )
            GROUP BY enfant.type_id", [
            'organisationId' => $organisationId,
            'organisationId2' => $organisationId,
        ]));

        $typesOrganisations = $this->typeOrganisationService->findByNature(Nature::UNITE);

        $lines = $typesOrganisations->reduce(function ($prev, $typeOrganisation) use ($data) {
            $orgs = $data->filter(fn($item) => $item->type_id == $typeOrganisation->id);
            $prev[$typeOrganisation->code] = [
                'homme' => $orgs->map(fn($item) => $item->nombre_homme)->sum(),
                'femme' => $orgs->map(fn($item) => $item->nombre_femme)->sum(),
            ];
            return $prev;
        }, []);

        $cumul = collect($lines)->reduce(function ($prev, $item) {
            $prev['homme'] += $item['homme'];
            $prev['femme'] += $item['femme'];
            return $prev;
        }, ['homme' => 0, 'femme' => 0]);

        return [
            'data' => [array_merge([
                'nom' => 'Total',
                'id' => $organisationId,
                'cumul' => $cumul,
            ], $lines)],
            'headers' => array_merge(
                [['nom' => 'Périmètre', 'code' => 'nom']],
                $typesOrganisations->map(fn($item) => ['nom' => $item->membre, 'code' => $item->code])->toArray(),
                [['nom' => 'Effectif', 'code' => 'cumul']]
            ),
            'headers_2' => array_merge(
                $typesOrganisations->flatMap(fn($item) => [
                    ['nom' => 'Homme', 'code' => $item->id . '_homme'],
                    ['nom' => 'Femme', 'code' => $item->id . '_femme'],
                ])->toArray(),
                [
                    ['nom' => 'Total homme', 'code' => 'effectif_homme'],
                    ['nom' => 'Total femme', 'code' => 'effectif_femme'],
                ]
            ),
            'annee' => $annee,
        ];
    }
}
