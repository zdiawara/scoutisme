<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SanctionResource;
use App\Http\Services\UserService;
use App\Models\Personne;
use App\Models\Sanction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SanctionController extends Controller
{
    public function __construct(private UserService $userService)
    {
    }

    public function index(Personne $personne)
    {
        $this->authorizeAction($personne, 'consulter');

        return [
            'data' => SanctionResource::collection(
                $personne->sanctions()->orderByDesc('date_sanction')->get()
            ),
        ];
    }

    public function store(Personne $personne, Request $request)
    {
        $this->authorizeAction($personne, 'creer');

        $data = $request->validate($this->rules());
        $data['personne_id'] = $personne->id;
        $data['created_by'] = $request->user()->id;

        return new SanctionResource(Sanction::create($data));
    }

    public function update(Personne $personne, Sanction $sanction, Request $request)
    {
        $this->authorizeAction($personne, 'creer');
        abort_unless($sanction->personne_id === $personne->id, 404);

        $sanction->update(array_merge(
            $request->validate($this->rules()),
            ['modified_by' => $request->user()->id]
        ));

        return new SanctionResource($sanction->refresh());
    }

    public function destroy(Personne $personne, Sanction $sanction, Request $request)
    {
        $this->authorizeAction($personne, 'creer');
        abort_unless($sanction->personne_id === $personne->id, 404);

        $sanction->delete();
        return response()->noContent();
    }

    private function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(array_keys(Sanction::TYPES))],
            'motif' => ['required', 'string', 'max:5000'],
            'date_sanction' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_sanction'],
            'observations' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function authorizeAction(Personne $personne, string $action): void
    {
        abort_unless($personne->type === 'scout', 404);

        $user = request()->user();
        abort_unless($user, 401);

        // Les comptes sans personne sont les comptes administrateurs dans ce projet.
        if (!$user->personne) {
            return;
        }

        $allowed = $this->userService->findFonctionnalites($user)->contains(function ($fonctionnalite) use ($action) {
            return $fonctionnalite->module?->code === 'scouts'
                && $fonctionnalite->code === $action;
        });

        abort_unless($allowed, 403);
    }
}
