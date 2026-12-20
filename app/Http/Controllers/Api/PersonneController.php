<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttributionResource;
use App\Http\Resources\CotisationResource;
use App\Http\Resources\PersonneResource;
use App\Http\Resources\UserResource;
use App\Http\Services\CotisationService;
use App\Http\Services\MailService;
use App\Http\Services\MessageService;
use App\Http\Services\PersonneService;
use App\Http\Services\TransfertService;
use App\Http\Services\StatAccessService;
use App\Http\Services\UserService;
use App\ModelFilters\PersonneFilter;
use App\Models\Attribution;
use App\Models\Cotisation;
use App\Models\Personne;
use App\Models\RefFormation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PersonneController extends Controller
{
    private PersonneService $personneService;
    private $userService;
    private StatAccessService $statAccessService;

    public function __construct(
        PersonneService $personneService,
        UserService $userService,
        StatAccessService $statAccessService
    ) {
        $this->personneService = $personneService;
        $this->userService = $userService;
        $this->statAccessService = $statAccessService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $params = $this->statAccessService->constrainOrganisationParams($request->all());
        $query = $this->buildSearchQuery($params);

        $query = $this->addSorting($request, $query);

        $result = $this->addPaging($request, $query);


        $data = $result['query']
            ->select('personnes.*')
            ->with([
                'genre',
                'fonction',
                'organisation.nature',
                'organisation.type',
            ])
            ->get();

        return [
            'data' => PersonneResource::collection($data),
            'meta' => $result['meta'],
        ];
    }

    private function buildSearchQuery(array $params)
    {
        $query = Personne::filter($params, PersonneFilter::class);
        $request = collect($params);

        if ($request->has('organisationId')) {
            $organisationId = $request->get('organisationId');
            if ($request->has('perimetres')) {
                $query->join('organisations as o', function ($q) {
                    $q->on('o.id', 'personnes.organisation_id');
                });
                $query->join('natures as enfant_nature', function ($q) {
                    $q->on('enfant_nature.id', 'o.nature_id');
                });
                $perimetres = explode(";", $request->get('perimetres', ""));
                // Tenir compte d'une organisation et ses sous organisations
                $query->where(function ($q) use ($organisationId, $perimetres) {
                    $q->where(function ($qb) use ($organisationId, $perimetres) {
                        $qb->whereRaw(
                            "JSON_CONTAINS(JSON_EXTRACT(o.parents, '$[*].id'), CONCAT('\"', ?, '\"')) = 1",
                            [$organisationId]
                        )->whereIn('enfant_nature.code', $perimetres);
                    })->orWhere('o.id', $organisationId);
                });
            } else {
                $query->where('personnes.organisation_id', $organisationId);
            }
        }
        if ($request->has('organisationId') || $request->has('fonctionId')) {
            $query->where('personnes.date_debut', '<=', now('Europe/Paris'))
                ->where(function ($q) {
                    $q->whereNull('personnes.date_fin')
                        ->orWhere('personnes.date_fin', '>=', now('Europe/Paris'));
                });
        }
        return $query;
    }

    public function exportPersonnes(Request $request)
    {
        $params = $this->statAccessService->constrainOrganisationParams($request->all());
        $query = $this->buildSearchQuery($params);

        $fields = collect(explode(";", $request->get('fields', "")));

        $personnes = $query
            ->select('personnes.*')
            ->orderBy('nom', 'asc')
            ->with(['genre', 'fonction', 'organisation',])
            ->get()
            ->map(function ($personne) {
                $organisation = $personne->organisation;
                $nature = $organisation != null ? $organisation->nature : null;
                $fonction = $personne->fonction;
                return [
                    "p_code" => $personne->code,
                    "p_nom" => $personne->nom,
                    "p_prenom" => $personne->prenom,
                    "p_genre" => $personne->genre->nom,
                    "p_date_naissance" => $personne->date_naissance,
                    "p_lieu_naissance" => $personne->lieu_naissance,
                    "f_code" => $fonction->code ?? "",
                    "f_nom" => $fonction->nom ?? "",
                    "o_code" => $organisation->code ?? "",
                    "o_nom" => $organisation->nom ?? "",
                    "o_nature" => $nature->nom ?? "",
                ];
            });

        $fileName = 'personnes.csv';

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $MAPPER = collect([
            "p_code" => "Code",
            "p_nom" => "Nom",
            "p_prenom" => "Prénom",
            "p_genre" => "Genre",
            "p_date_naissance" => "Date naissance",
            "p_lieu_naissance" => "Lieu naissance",
            "f_code" => "Code fonction",
            "f_nom" => "Nom fonction",
            "o_code" => "Code structure/organe",
            "o_nom" => "Nom structure/organe",
            "o_nature" => "Nature structure/organe"
        ]);

        $callback = function () use ($personnes, $fields, $MAPPER) {

            $file = fopen('php://output', 'w');
            $headers = $MAPPER
                ->filter(function ($item, $key) use ($fields) {
                    return $fields->contains($key);
                })
                ->values()
                ->toArray();

            fputcsv($file, $headers, ";");

            $personnes->each(function ($personne) use ($file, $MAPPER, $fields) {
                $line = collect($personne)
                    ->filter(function ($item, $key) use ($fields) {
                        return $fields->contains($key);
                    })
                    ->only($MAPPER->keys())
                    ->values()
                    ->toArray();
                fputcsv($file, $line, ";");
            });
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function readAttributions(Request $request)
    {
        return [
            'data' => AttributionResource::collection(
                Attribution::where('personne_id', $request->route('personneId'))
                    ->with(['organisation.nature', 'fonction'])
                    ->get()
            )
        ];
    }

    public function readPersonnesSansFonction(Request $request)
    {
        return [
            'data' => $this->personneService->readPersonnesSansFonction($request->all())
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $personne = $this->personneService->create($request->all());
        return new PersonneResource($personne);
    }

    /**
     * Display the specified resource.
     */
    public function show(Personne $personne)
    {
        $personne->load(['ville', 'niveauFormation', 'genre', 'fonction', 'organisation.nature']);

        $cotisation = Cotisation::select('etat')->where('personne_id', $personne->id)
            ->where('annee', date('Y'))
            ->first();

        $personne['etatCotisation'] = isset($cotisation) ? $cotisation->etat : 'non_a_jour';

        $ids = collect($personne->formations)->map(function ($item) {
            return $item['niveau_formation_id'];
        })->unique();

        if (!$ids->isEmpty()) {

            $refFormations = RefFormation::select('id', 'nom')
                ->whereIn('id', $ids->toArray())
                ->get()
                ->groupBy('id');


            $personne['formations'] = collect($personne->formations)
                ->map(function ($item) use ($refFormations) {
                    $id = $item['niveau_formation_id'];
                    $formation = $refFormations->get($id)->get(0);

                    return [
                        'reference' => [
                            'id' => $formation->id,
                            'nom' => $formation->nom
                        ],
                        'date_formation' => $item['date_formation'] ?? ''
                    ];
                })->toArray();
        }

        return new PersonneResource($personne);
    }

    public function createAttribution(Personne $personne, Request $request)
    {
        $personne = $this->personneService->affecter($personne, $request->all());
        $personne->load(['ville', 'niveauFormation', 'genre', 'fonction', 'organisation']);

        return new PersonneResource($personne);
    }

    public function createSoutienAuxAdultes(Request $request)
    {
        $this->personneService->createSoutienAuxAdultes($request->all());
    }

    public function createMembreDirection(Request $request)
    {
        $this->personneService->createMembreDirection($request->all());
    }

    public function createScout(Request $request)
    {
        $this->personneService->createScout($request->all());
    }

    public function convertir(Personne $personne)
    {
        $user = $this->userService->createFromPersonne($personne);

        return new UserResource($user);
    }

    public function readCotisation(Personne $personne, Request $request, CotisationService $cotisationService)
    {
        $cotisation = $cotisationService->find($personne->id, $request->input("annee"));
        return [
            'data' => isset($cotisation) ? new CotisationResource($cotisation) : null
        ];
    }

    public function carteMembre(Personne $personne, Request $request)
    {
        return $this->personneService->carteMembre($personne, $request->all());
    }

    public function envoyerMail(Request $request, MessageService $messageService, MailService $mailService)
    {
        $message = DB::transaction(function () use ($request, $messageService) {
            $query = $this->buildSearchQuery($request->except(["mail", "page", "size"]))
                ->select(['personnes.nom', 'personnes.prenom', 'personnes.email'])
                ->whereNotNull('email');

            return $messageService->create(array_merge($request->get('mail'), [
                'destinataires' => $query->get()
            ]));
        });

        return ['data' => $mailService->queueCampaign($message)];
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Personne $personne)
    {
        $personne = $this->personneService->update($personne, $request->all());
        return $personne;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Personne $personne)
    {
        //
    }

    public function deleteAttribution(Personne $personne)
    {
        $personne->update([
            'fonction_id' => null,
            'organisation_id' => null,
            'date_debut' => null,
            'date_fin' => null
        ]);
    }

    public function cloturerAttribution(Personne $personne, Request $request)
    {
        $personne->update($request->only([
            'date_fin'
        ]));
    }

    public function modifierPhoto(Request $request, Personne $personne)
    {
        // Valider l'image


        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);


        // Vérifier si le fichier existe
        if ($request->hasFile('image')) {

            $file = $request->file('image');

            // Stocker nouveau fichier
            $imageName = $personne->code . '-' . Str::random(20) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images'), $imageName);

            // Supprimer l'ancien fichier
            if (isset($personne->photo) && Storage::disk('public')->exists($personne->photo)) {
                Storage::disk('public')->delete($personne->photo);
            }

            // Mettre à jour photo
            $personne->update([
                'photo' => '/images/' . $imageName
            ]);

            return response()->json(['message' => 'Image uploaded successfully', 'path' => '/images/' . $imageName]);
        }

        return response()->json(['message' => 'No image uploaded'], 400);
    }



    public function transferer(Request $request, Personne $personne, TransfertService $transfertService)
    {
        $transfertService->create($personne, $request->all());
    }
}
