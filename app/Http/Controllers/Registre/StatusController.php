<?php

namespace App\Http\Controllers\Registre;

use App\Http\Controllers\Controller;
use App\Models\Registre\Dossier;
use App\Models\Registre\DossierStatus;
use App\Services\Registre\DossierWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Changing a dossier's status.
 *
 * Who may make which move is the matrice des droits (December 2026), on
 * the account; the workflow adds its own rules: only a declared
 * transition, never past the supervisor's validation, always recorded.
 */
class StatusController extends Controller
{
    use Concerns\ChecksDossierAccess;

    public function __construct(private DossierWorkflow $workflow) {}

    public function update(Request $request, Dossier $dossier): RedirectResponse
    {
        $data = $request->validate([
            'status_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'status_id' => 'statut',
            'note' => 'note',
        ]);

        $target = DossierStatus::find($data['status_id']);

        if (! $target) {
            return back()->withErrors(['status_id' => "Ce statut n'existe pas."]);
        }

        $this->authorizeDossier($dossier);

        // Matrice des droits: closing is the coordinateur's; validating
        // and sending the answer are the encadrant's.
        if (! $this->agent()->mayMoveTo($dossier, $target)) {
            return back()->withErrors(['status_id' => "Votre profil ne permet pas de passer ce dossier à ce statut."]);
        }

        try {
            $this->workflow->moveTo($dossier, $target, Auth::guard('registre')->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status_id' => $e->getMessage()]);
        }

        return back()->with('registre_message', "Le dossier est passé au statut « {$target->label} ».");
    }
}
