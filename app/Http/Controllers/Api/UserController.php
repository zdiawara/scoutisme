<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Services\StatAccessService;
use App\Http\Services\UserService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private UserService $userService;
    private StatAccessService $statAccessService;

    public function __construct(UserService $userService, StatAccessService $statAccessService)
    {
        $this->userService = $userService;
        $this->statAccessService = $statAccessService;
    }

    public function index()
    {
        $this->statAccessService->assertAdminOrAbort();

        $query = User::query()
            ->orderBy('name', 'asc');

        return [
            "data" => UserResource::collection($query->get()
                ->each(function ($user) {
                    $this->userService->addFonctionnalitesAndRoles($user);
                })),
        ];
    }

    public function store(Request $request)
    {
        $this->statAccessService->assertAdminOrAbort();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'personne_id' => ['nullable', 'uuid', 'exists:personnes,id'],
        ]);

        $user = $this->userService->create($validated);
        $this->userService->addFonctionnalitesAndRoles($user);

        Log::info('Utilisateur cree via API', [
            'user_id' => $user->id,
        ]);

        return new UserResource($user);
    }

    public function show(User $user)
    {
        $this->statAccessService->assertAdminOrAbort();

        $user->load(['personne.fonction', 'personne.organisation.nature']);
        $this->userService->addFonctionnalitesAndRoles($user);
        return new UserResource($user);
    }

    public function update(User $user, Request $request)
    {
        $this->statAccessService->assertAdminOrAbort();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'personne_id' => ['nullable', 'uuid', 'exists:personnes,id'],
        ]);

        $user = $this->userService->update($user, $validated);
        $this->userService->addFonctionnalitesAndRoles($user);

        Log::info('Utilisateur mis a jour via API', [
            'user_id' => $user->id,
        ]);

        return new UserResource($user);
    }
}
