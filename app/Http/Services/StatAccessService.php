<?php

namespace App\Http\Services;

use App\Helpers\Nature;
use App\Models\Organisation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StatAccessService
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function resolveAnnee(?int $annee = null): int
    {
        $year = $annee ?: (int) date('Y');
        if ($year < 2000 || $year > ((int) date('Y') + 1)) {
            return (int) date('Y');
        }
        return $year;
    }

    public function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user) {
            $user->loadMissing([
                'personne.organisation.nature',
                'personne.organisation.type',
                'personne.fonction',
            ]);
        }
        return $user;
    }

    public function userOrganisation(): ?Organisation
    {
        return $this->currentUser()?->personne?->organisation;
    }

    public function isAdmin(): bool
    {
        $user = $this->currentUser();
        if (!$user) {
            return false;
        }

        // Compte technique sans personne rattachee = admin applicatif
        if (!$user->personne) {
            return true;
        }

        $fonctionId = $user->personne->fonction_id;
        if (!$fonctionId) {
            return false;
        }

        return Role::where('code', 'admin')
            ->whereRaw("JSON_CONTAINS(fonctions, ?)", [json_encode($fonctionId)])
            ->exists();
    }

    public function isNationalOrganisation(): bool
    {
        $organisation = $this->userOrganisation();
        if (!$organisation) {
            return false;
        }

        $organisation->loadMissing(['nature', 'type']);
        $natureCode = $organisation->nature?->code;
        $typeCode = $organisation->type?->code;

        return $natureCode === Nature::NATIONAL
            && in_array($typeCode, ['equipe_nationale', 'conseil_national'], true);
    }

    /**
     * Verifie une action sur un code module (ex: equipe_nationale + consulter).
     */
    public function hasFonctionnalite(string $moduleCode, string $action = 'consulter'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $user = $this->currentUser();
        if (!$user) {
            return false;
        }

        $fonctionnalites = $this->userService->findFonctionnalites($user);

        return collect($fonctionnalites)->contains(function ($item) use ($moduleCode, $action) {
            $module = $item->module->code ?? null;
            $code = $item->code ?? null;
            return $module === $moduleCode && $code === $action;
        });
    }

    public function assertNationalOrAbort(): void
    {
        if ($this->isAdmin()) {
            return;
        }

        $hasDroit = $this->hasFonctionnalite('equipe_nationale', 'consulter')
            || $this->hasFonctionnalite('conseil_national', 'consulter');

        if (!$hasDroit || !$this->isNationalOrganisation()) {
            throw new AccessDeniedHttpException('Statistiques nationales non autorisees.');
        }
    }

    /**
     * Autorise l'acces national, ou a l'organisation de l'utilisateur,
     * ou a une organisation enfant de celle de l'utilisateur.
     */
    public function assertCanAccessOrganisation(Organisation $organisation): void
    {
        if ($this->isAdmin()) {
            return;
        }

        if (
            $this->isNationalOrganisation()
            && (
                $this->hasFonctionnalite('equipe_nationale', 'consulter')
                || $this->hasFonctionnalite('conseil_national', 'consulter')
            )
        ) {
            return;
        }

        $userOrganisation = $this->userOrganisation();
        if (!$userOrganisation) {
            throw new AccessDeniedHttpException('Acces aux statistiques refuse.');
        }

        $userOrganisation->loadMissing('nature');
        $userNature = $userOrganisation->nature?->code;
        $userModule = match ($userNature) {
            Nature::REGION => 'region',
            Nature::GROUPE => 'groupe',
            Nature::UNITE => 'unite',
            default => null,
        };

        if ($userModule && !$this->hasFonctionnalite($userModule, 'consulter')) {
            throw new AccessDeniedHttpException('Acces aux statistiques refuse.');
        }

        if ((string) $userOrganisation->id === (string) $organisation->id) {
            return;
        }

        $parents = collect($organisation->parents ?? []);
        $isChild = $parents->contains(function ($parent) use ($userOrganisation) {
            $parentId = is_array($parent) ? ($parent['id'] ?? null) : ($parent->id ?? null);
            return (string) $parentId === (string) $userOrganisation->id;
        });

        if (!$isChild) {
            throw new AccessDeniedHttpException('Acces aux statistiques de cette organisation refuse.');
        }
    }
}
