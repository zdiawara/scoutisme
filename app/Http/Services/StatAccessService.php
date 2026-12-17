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
        if (!$user || !$user->personne) {
            return false;
        }

        $fonctionId = $user->personne->fonction_id;
        if (!$fonctionId) {
            return false;
        }

        return Role::where('code', 'admin')
            ->whereRaw('JSON_CONTAINS(fonctions, ?)', [json_encode($fonctionId)])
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

    public function assertAdminOrAbort(): void
    {
        if (!$this->isAdmin()) {
            throw new AccessDeniedHttpException('Action reservee aux administrateurs.');
        }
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

    public function canAccessNationalData(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->isNationalOrganisation()
            && (
                $this->hasFonctionnalite('equipe_nationale', 'consulter')
                || $this->hasFonctionnalite('conseil_national', 'consulter')
            );
    }

    /**
     * Force le perimetre organisation pour les recherches personnes/export.
     * Retourne les params ajustes; leve 403 si organisationId hors perimetre.
     */
    public function constrainOrganisationParams(array $params): array
    {
        if ($this->canAccessNationalData()) {
            return $params;
        }

        $userOrganisation = $this->userOrganisation();
        if (!$userOrganisation) {
            throw new AccessDeniedHttpException('Acces aux effectifs refuse.');
        }

        $requestedId = $params['organisationId'] ?? null;
        if ($requestedId && (string) $requestedId !== (string) $userOrganisation->id) {
            $target = Organisation::find($requestedId);
            if (!$target) {
                throw new AccessDeniedHttpException('Organisation inaccessible.');
            }
            $this->assertCanAccessOrganisation($target);
        }

        $params['organisationId'] = $userOrganisation->id;

        if (empty($params['perimetres'])) {
            $userOrganisation->loadMissing('nature');
            $nature = $userOrganisation->nature?->code;
            $params['perimetres'] = match ($nature) {
                Nature::REGION => 'region;groupe;unite',
                Nature::GROUPE => 'groupe;unite',
                Nature::UNITE => 'unite',
                default => 'unite',
            };
        }

        return $params;
    }

    public function assertCanAccessOrganisation(Organisation $organisation): void
    {
        if ($this->isAdmin()) {
            return;
        }

        if ($this->canAccessNationalData()) {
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
