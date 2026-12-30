<?php

use App\Http\Controllers\Registre\AnalysisController;
use App\Http\Controllers\Registre\AccountController;
use App\Http\Controllers\Registre\AssignmentController;
use App\Http\Controllers\Registre\AuditLogController;
use App\Http\Controllers\Registre\AuthController;
use App\Http\Controllers\Registre\DeadlineController;
use App\Http\Controllers\Registre\DocumentController;
use App\Http\Controllers\Registre\DossierController;
use App\Http\Controllers\Registre\ProfileController;
use App\Http\Controllers\Registre\StatusController;
use App\Http\Controllers\Registre\DashboardController;
use App\Http\Controllers\Registre\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Registre numérique — module 3
|--------------------------------------------------------------------------
|
| A separate application area: its own guard, its own database, its own
| accounts. It answers under /registre for now; the plan reserves a
| distinct subdomain for it, which the UAM IT department still has to
| confirm, and moving there means setting a domain on this group and
| nothing else.
|
| Nothing here may read the public site's tables, and the public site
| must never read this one's.
|
*/

Route::prefix('registre')->name('registre.')->group(function () {

    Route::middleware('guest:registre')->group(function () {
        Route::get('/connexion', [AuthController::class, 'show'])->name('login');
        Route::post('/connexion', [AuthController::class, 'store'])->name('login.attempt');
    });

    Route::middleware('auth:registre')->group(function () {
        Route::post('/deconnexion', [AuthController::class, 'destroy'])->name('logout');

        /*
        | Everything that carries a person's matter. On real data the
        | administrateur technique is kept out of it (approved access
        | levels); on the test database they test it like anyone else.
        */
        Route::middleware('registre.dossiers')->group(function () {

        Route::get('/', DashboardController::class)->name('dashboard');

        /*
        | Online requests, and what becomes of them: accepted, which opens
        | a dossier and moves the attachments to it, or refused, which
        | removes them. Both are recorded in the access log.
        */
        // Matrice des droits: the coordinateur's, like opening a dossier,
        // the assignments and the export below.
        Route::middleware('registre.can:manage')->group(function () {
            Route::get('/demandes', [SubmissionController::class, 'index'])->name('submissions');
            Route::get('/demandes/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
            Route::post('/demandes/{submission}/accepter', [SubmissionController::class, 'accept'])->name('submissions.accept');
            Route::post('/demandes/{submission}/refuser', [SubmissionController::class, 'refuse'])->name('submissions.refuse');
            Route::get('/demandes/{submission}/piece/{attachment}', [SubmissionController::class, 'attachment'])->name('submissions.attachment');
        });

        /*
        | Dossiers. The export is declared before the {dossier} route so
        | "export" is not read as a reference. An encadrant or a student
        | sees the list and the dossiers they are assigned to; the
        | controllers check that dossier by dossier.
        */
        Route::get('/dossiers', [DossierController::class, 'index'])->name('dossiers');
        Route::get('/dossiers/export', [DossierController::class, 'export'])->middleware('registre.can:manage')->name('dossiers.export');
        // Walk-in: declared before {dossier} so "nouveau" is not read as
        // a reference.
        Route::get('/dossiers/nouveau', [DossierController::class, 'create'])->middleware('registre.can:manage')->name('dossiers.create');
        Route::post('/dossiers', [DossierController::class, 'store'])->middleware('registre.can:manage')->name('dossiers.store');
        // Corbeille: a deleted dossier is soft-deleted and can be restored;
        // the coordinateur's (matrice des droits, suppression asked by the
        // Clinic, December 2026). Declared before {dossier} so "corbeille"
        // is not read as a reference.
        Route::get('/dossiers/corbeille', [DossierController::class, 'trash'])->middleware('registre.can:manage')->name('dossiers.trash');
        Route::post('/dossiers/{dossier}/restaurer', [DossierController::class, 'restore'])->middleware('registre.can:manage')->withTrashed()->name('dossiers.restore');
        Route::delete('/dossiers/{dossier}', [DossierController::class, 'destroy'])->middleware('registre.can:manage')->name('dossiers.destroy');
        Route::get('/dossiers/{dossier}', [DossierController::class, 'show'])->name('dossiers.show');
        Route::get('/dossiers/{dossier}/document/{document}', [DossierController::class, 'document'])->name('dossiers.document');

        Route::post('/dossiers/{dossier}/affectations', [AssignmentController::class, 'store'])->middleware('registre.can:manage')->name('assignments.store');
        Route::post('/dossiers/{dossier}/affectations/{assignment}/terminer', [AssignmentController::class, 'end'])->middleware('registre.can:manage')->name('assignments.end');

        Route::post('/dossiers/{dossier}/echeances', [DeadlineController::class, 'store'])->name('deadlines.store');
        Route::post('/dossiers/{dossier}/echeances/{deadline}/faite', [DeadlineController::class, 'complete'])->name('deadlines.complete');

        Route::post('/dossiers/{dossier}/documents', [DocumentController::class, 'store'])->name('documents.store');

        // Only a declared transition, and never past the supervisor's
        // validation: the rules live in the workflow service.
        Route::post('/dossiers/{dossier}/statut', [StatusController::class, 'update'])->name('status.update');

        Route::post('/dossiers/{dossier}/analyse', [AnalysisController::class, 'save'])->name('analysis.save');
        Route::post('/dossiers/{dossier}/analyse/valider', [AnalysisController::class, 'validateAnalysis'])->name('analysis.validate');

        });

        // Accounts and the access log: the administrateur technique's and
        // the coordinateur's (matrice des droits).
        Route::middleware('registre.can:administer')->group(function () {

        // Read-only, by design: nothing edits or deletes a line.
        Route::get('/journal', [AuditLogController::class, 'index'])->name('journal');

        /*
        | Comptes du registre. Its own accounts, in its own database:
        | nothing here touches a CMS account. An account is disabled, not
        | deleted — a dossier keeps its assignments and the journal keeps
        | pointing at a row that exists.
        */
        Route::get('/comptes', [AccountController::class, 'index'])->name('accounts');
        Route::post('/comptes', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/comptes/{account}', [AccountController::class, 'update'])->name('accounts.update');
        Route::put('/comptes/{account}/mot-de-passe', [AccountController::class, 'password'])->name('accounts.password');
        Route::post('/comptes/{account}/activation', [AccountController::class, 'toggle'])->name('accounts.toggle');

        });

        // Your own account, which every profile needs.
        Route::get('/mon-compte', [ProfileController::class, 'edit'])->name('profile');
        Route::put('/mon-compte', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/mon-compte/mot-de-passe', [ProfileController::class, 'password'])->name('profile.password');
    });
});
