<?php

use App\Http\Controllers\Api\AttributionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CotisationController;
use App\Http\Controllers\Api\FonctionController;
use App\Http\Controllers\Api\GenreController;
use App\Http\Controllers\Api\HabilitationController;
use App\Http\Controllers\Api\InstanceController;
use App\Http\Controllers\Api\LogActivityController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\MontantCotisationController;
use App\Http\Controllers\Api\NatureController;
use App\Http\Controllers\Api\OrganisationController;
use App\Http\Controllers\Api\OrganisationStatController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\PersonneController;
use App\Http\Controllers\Api\PersonneStatController;
use App\Http\Controllers\Api\RefFormationController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SanctionController;
use App\Http\Controllers\Api\TransfertController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TypeOrganisationController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VilleController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/transferts/{transfert}/confirmer', [TransfertController::class, 'confirmer'])
    ->name('transfert.confirmer')
    ->middleware(['auth:sanctum', 'signed']);

Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::apiResource('personnes', PersonneController::class);
    Route::get('/personnes/{personne}/cotisations', [PersonneController::class, 'readCotisation']);
    Route::post('/personnes/{personne}/photo', [PersonneController::class, 'modifierPhoto']);
    Route::post('/personnes/soutien-aux-adultes', [PersonneController::class, 'createSoutienAuxAdultes']);
    Route::post('/personnes/membre-direction', [PersonneController::class, 'createMembreDirection']);
    Route::post('/personnes/scout', [PersonneController::class, 'createScout']);

    Route::post('/personnes/mails', [PersonneController::class, 'envoyerMail']);
    Route::post('/personnes/{personne}/attributions', [PersonneController::class, 'createAttribution']);
    Route::get('/personnes/{personne}/attributions', [PersonneController::class, 'readAttributions']);
    Route::get('/personnes/{personne}/sanctions', [SanctionController::class, 'index']);
    Route::post('/personnes/{personne}/sanctions', [SanctionController::class, 'store']);
    Route::put('/personnes/{personne}/sanctions/{sanction}', [SanctionController::class, 'update']);
    Route::delete('/personnes/{personne}/sanctions/{sanction}', [SanctionController::class, 'destroy']);
    Route::delete('/personnes/{personne}/attributions', [PersonneController::class, 'deleteAttribution']);
    Route::put('/personnes/{personne}/cloturer_attributions', [PersonneController::class, 'cloturerAttribution']);

    Route::post('/personnes/{personne}/convertir', [PersonneController::class, 'convertir']);
    Route::post('/personnes/{personneId}/cotiser', [PersonneController::class, 'cotiser']);
    Route::get('/personnes/exports/csv', [PersonneController::class, 'exportPersonnes']);
    Route::get('/personnes_sans_fonction', [PersonneController::class, 'readPersonnesSansFonction']);
    Route::get('/personnes/{personne}/carte_membre', [PersonneController::class, 'carteMembre']);

    Route::post('/personnes/{personne}/transferer', [PersonneController::class, 'transferer']);

    Route::apiResource('organisations', OrganisationController::class);
    Route::get('/organisations/{organisationId}/direction', [OrganisationController::class, 'readDirection']);
    Route::apiResource('fonctions', FonctionController::class);
    Route::apiResource('type_organisations', TypeOrganisationController::class);
    Route::apiResource('natures', NatureController::class);
    Route::apiResource('villes', VilleController::class);
    Route::apiResource('ref_formations', RefFormationController::class, []);
    Route::apiResource('fonctions', FonctionController::class);
    Route::apiResource('attributions', AttributionController::class);
    Route::put('/attributions/{attribution}/cloturer', [AttributionController::class, 'cloturer']);
    Route::apiResource('genres', GenreController::class);
    Route::apiResource('messages',  MessageController::class);
    Route::apiResource('instances',  InstanceController::class);
    Route::apiResource('cotisations',  CotisationController::class);
    Route::apiResource('paiements',  PaiementController::class);
    Route::put('/paiements/{paiement}/valider', [PaiementController::class, 'valider']);
    Route::post('/paiements/valider-en-masse', [PaiementController::class, 'validerEnMasse']);
    Route::put('/paiements/{paiement}/rejeter', [PaiementController::class, 'rejeter']);
    Route::get('/paiements/{paiement}/recus', [PaiementController::class, 'telechargerRecu']);

    Route::get('/stats/organisations/regions', [OrganisationStatController::class, 'statByRegion']);
    Route::get('/stats/organisations', [OrganisationStatController::class, 'countAll']);
    Route::get('/stats/organisations/{organisation}/enfants', [OrganisationStatController::class, 'countEnfants']);
    Route::get('/stats/scouts/regions', [PersonneStatController::class, 'statByRegion']);
    Route::get('/stats/effectifs/general', [PersonneStatController::class, 'getEffectifGeneral']);
    Route::get('/stats/scouts/genres', [PersonneStatController::class, 'scoutByGenre']);
    Route::get('/stats/cotisations', [PersonneStatController::class, 'getStatCotisation']);

    Route::get('/stats/cotisations/unites/{unite}', [PersonneStatController::class, 'getCotisationUnite']);
    Route::get('/stats/effectifs/unites/{unite}', [PersonneStatController::class, 'getEffectifUnite']);
    Route::get('/stats/effectifs/organisations/{organisation}', [PersonneStatController::class, 'getEffectifOrganisation']);
    Route::get('/stats/cotisations/organisations/{organisation}', [PersonneStatController::class, 'getCotisationOrganisation']);
    Route::get('/stats/genres/organisations/{organisation}', [PersonneStatController::class, 'getGenreOrganisation']);

    Route::apiResource('users',  UserController::class);
    Route::apiResource('roles',  RoleController::class);
    Route::apiResource('habilitations',  HabilitationController::class);
    Route::apiResource('modules',  ModuleController::class);

    Route::put('/roles/{role}/fonctionnalites',  [RoleController::class, 'updateFonctionnalites']);

    Route::get('/montants_cotisations', [MontantCotisationController::class, 'index']);
    Route::put('/montants_cotisations/{montant_cotisation}',  [MontantCotisationController::class, 'update']);

    Route::get('/activity_logs', [LogActivityController::class, 'index']);
    Route::get('/activity_logs/{activity}', [LogActivityController::class, 'show']);
});
