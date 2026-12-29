<?php

namespace App\Http\Controllers\Registre;

use App\Http\Controllers\Controller;
use App\Models\Registre\Dossier;
use App\Models\Registre\PresaisineSubmission;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The Registre's landing screen.
 *
 * It carries the figures that say what needs attention now — requests
 * waiting, dossiers open, dossiers late — and says plainly what the rest
 * of module 3 is still waiting on from the Clinic.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::guard('registre')->user();

        // An encadrant or a student sees the figures of their own
        // dossiers, and nothing of the online requests (matrice des droits).
        return view('registre.dashboard', [
            'user' => $user,
            'manages' => $user->managesRegistre(),
            'pendingSubmissions' => PresaisineSubmission::pending()->count(),
            'totalSubmissions' => PresaisineSubmission::count(),
            'openDossiers' => Dossier::visibleTo($user)->open()->count(),
            'overdueDossiers' => Dossier::visibleTo($user)->overdue()->count(),
            'recentDossiers' => Dossier::visibleTo($user)->with(['status', 'applicant'])
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
