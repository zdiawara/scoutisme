<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Services\StatPubliqueService;
use Illuminate\Http\JsonResponse;

class StatPubliqueController extends Controller
{
    public function effectifs(StatPubliqueService $statPubliqueService): JsonResponse
    {
        // Données publiques : lisibles depuis le navigateur par n'importe quel site, dont celui de l'ASBF.
        return response()
            ->json(['data' => $statPubliqueService->getEffectifs()])
            ->header('Access-Control-Allow-Origin', '*');
    }
}
