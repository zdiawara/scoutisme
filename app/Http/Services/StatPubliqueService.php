<?php

namespace App\Http\Services;

use App\Helpers\Nature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques agrégées destinées au site public de l'ASBF.
 *
 * Aucune donnée nominative, ni aucun détail sous le niveau de la région, ne doit sortir de ce service.
 */
class StatPubliqueService
{
    /** Un effectif compris entre 1 et 9 n'est pas publié : il pourrait permettre d'identifier des mineurs. */
    private const SEUIL = 10;

    private const TYPES = ['scout' => 'scouts', 'adulte' => 'adultes'];

    private const GENRES = ['h' => 'masculin', 'f' => 'feminin'];

    /** Personnes rattachées au niveau national ou sans organisation. */
    private const HORS_REGION = 'hors_region';

    /**
     * Les chiffres sont recalculés au plus une fois par jour.
     */
    public function getEffectifs(): array
    {
        return Cache::remember('stats_publiques.effectifs', now()->addDay(), fn () => $this->calculerEffectifs());
    }

    private function calculerEffectifs(): array
    {
        $regions = DB::table('organisations as o')
            ->join('natures as n', 'n.id', '=', 'o.nature_id')
            ->where('n.code', Nature::REGION)
            ->orderBy('o.nom')
            ->pluck('o.nom', 'o.id')
            ->all();

        $zones = [...array_keys($regions), self::HORS_REGION];
        $compteurs = $this->compterParZone($zones);

        $national = [];
        $parZone = [];
        foreach (self::TYPES as $type) {
            $national[$type] = $this->publierNational($compteurs[$type]);
            $parZone[$type] = $this->publierZones($compteurs[$type]);
        }

        $detail = fn ($zone) => array_map(fn ($lignes) => $lignes[$zone], $parZone);

        return [
            'date_mise_a_jour' => now()->toIso8601String(),
            'seuil_confidentialite' => self::SEUIL,
            'national' => $national,
            'regions' => array_map(
                fn ($id) => ['nom' => $regions[$id], ...$detail($id)],
                array_keys($regions)
            ),
            'hors_region' => $detail(self::HORS_REGION),
        ];
    }

    /**
     * Compte les membres actifs : affectation commencée et non terminée.
     *
     * @return array<string, array<string, array<string, int>>> type => zone => genre => effectif
     */
    private function compterParZone(array $zones): array
    {
        $vide = array_fill_keys($zones, array_fill_keys(self::GENRES, 0));
        $compteurs = array_fill_keys(self::TYPES, $vide);
        $now = now();

        DB::table('personnes as p')
            ->join('genres as g', 'g.id', '=', 'p.genre_id')
            ->leftJoin('organisations as o', 'o.id', '=', 'p.organisation_id')
            ->whereIn('p.type', array_keys(self::TYPES))
            ->whereIn('g.code', array_keys(self::GENRES))
            ->where('p.date_debut', '<=', $now)
            ->where(fn ($query) => $query->whereNull('p.date_fin')->orWhere('p.date_fin', '>=', $now))
            ->groupBy('o.id', 'o.parents', 'p.type', 'g.code')
            ->select('o.id', 'o.parents', 'p.type', 'g.code')
            ->selectRaw('COUNT(*) as total')
            ->get()
            ->each(function ($ligne) use (&$compteurs, $vide) {
                $zone = $this->trouverZone($ligne, $vide);
                $compteurs[self::TYPES[$ligne->type]][$zone][self::GENRES[$ligne->code]] += (int) $ligne->total;
            });

        return $compteurs;
    }

    private function trouverZone(object $organisation, array $zones): string
    {
        $parents = array_column(json_decode($organisation->parents ?? '[]', true) ?? [], 'id');

        foreach ([$organisation->id, ...$parents] as $id) {
            if ($id !== null && isset($zones[$id])) {
                return $id;
            }
        }

        return self::HORS_REGION;
    }

    private function publierNational(array $zones): array
    {
        $genres = [];
        foreach (self::GENRES as $genre) {
            $genres[$genre] = array_sum(array_column($zones, $genre));
        }

        $totalMasque = $this->estSensible(array_sum($genres));
        $genreMasque = $totalMasque || $this->contientSensible($genres);

        return $this->formater($genres, $totalMasque, $genreMasque);
    }

    private function publierZones(array $zones): array
    {
        $totauxMasques = $this->zonesAMasquer(array_map(fn ($genres) => [array_sum($genres)], $zones));
        $genresMasques = $this->zonesAMasquer($zones, $totauxMasques);

        $resultat = [];
        foreach ($zones as $zone => $genres) {
            $resultat[$zone] = $this->formater(
                $genres,
                in_array($zone, $totauxMasques, true),
                in_array($zone, $genresMasques, true)
            );
        }

        return $resultat;
    }

    /**
     * Masque les petits effectifs, puis d'autres zones si nécessaire : avec une seule zone masquée,
     * son effectif se retrouverait en soustrayant les autres zones du total national.
     */
    private function zonesAMasquer(array $zones, array $masquees = []): array
    {
        foreach ($zones as $zone => $valeurs) {
            if (! in_array($zone, $masquees, true) && $this->contientSensible($valeurs)) {
                $masquees[] = $zone;
            }
        }

        if ($masquees === []) {
            return [];
        }

        $candidates = array_filter(
            array_map('array_sum', $zones),
            fn ($total, $zone) => $total > 0 && ! in_array($zone, $masquees, true),
            ARRAY_FILTER_USE_BOTH
        );
        asort($candidates);

        foreach (array_keys($candidates) as $zone) {
            if (count($masquees) >= 2 && ! $this->contientSensible($this->sommer($zones, $masquees))) {
                break;
            }
            $masquees[] = $zone;
        }

        return $masquees;
    }

    private function sommer(array $zones, array $cles): array
    {
        $sommes = [];
        foreach ($cles as $cle) {
            foreach ($zones[$cle] as $mesure => $valeur) {
                $sommes[$mesure] = ($sommes[$mesure] ?? 0) + $valeur;
            }
        }

        return $sommes;
    }

    private function contientSensible(array $valeurs): bool
    {
        foreach ($valeurs as $valeur) {
            if ($this->estSensible($valeur)) {
                return true;
            }
        }

        return false;
    }

    private function estSensible(int $valeur): bool
    {
        return $valeur > 0 && $valeur < self::SEUIL;
    }

    /** Une valeur masquée est publiée à null, à ne pas confondre avec zéro. */
    private function formater(array $genres, bool $totalMasque, bool $genreMasque): array
    {
        return [
            'total' => $totalMasque ? null : array_sum($genres),
            ...($genreMasque ? array_fill_keys(self::GENRES, null) : $genres),
        ];
    }
}
