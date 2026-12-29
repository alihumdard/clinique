<?php

namespace App\Http\Controllers\Registre\Concerns;

use App\Models\Registre\Dossier;
use App\Models\Registre\User;
use Illuminate\Support\Facades\Auth;

/**
 * Matrice des droits (December 2026): an encadrant or a student works
 * only on the dossiers they are currently assigned to. Asked at the top
 * of every action on one dossier, so a reference typed in the address
 * bar opens nothing the list would not have shown.
 */
trait ChecksDossierAccess
{
    protected function agent(): User
    {
        return Auth::guard('registre')->user();
    }

    protected function authorizeDossier(Dossier $dossier): void
    {
        abort_unless(
            $this->agent()->mayOpen($dossier),
            403,
            "Ce dossier ne vous est pas affecté."
        );
    }
}
