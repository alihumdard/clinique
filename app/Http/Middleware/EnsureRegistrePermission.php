<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The matrice des droits approved by the Clinic (December 2026), for the
 * screens that belong to one profile as a whole:
 *
 *   manage     the online requests, opening a dossier, assignments and
 *              the export: the coordinateur's;
 *   administer the accounts and the access log: the administrateur
 *              technique's and the coordinateur's.
 *
 * What depends on a particular dossier (opening it, its analysis, its
 * status) is checked against that dossier in the controllers.
 */
class EnsureRegistrePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user('registre');

        $allowed = match ($permission) {
            'manage' => $user?->managesRegistre(),
            'administer' => $user?->administersRegistre(),
            default => false,
        };

        abort_unless($allowed, 403, "Votre profil n'a pas accès à cette page.");

        return $next($request);
    }
}
