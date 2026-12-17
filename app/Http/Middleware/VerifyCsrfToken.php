<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     * Sanctum SPA doit appeler /sanctum/csrf-cookie puis envoyer le token.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Aucune exception large: login/register et API stateful passent par le cookie CSRF.
    ];
}
