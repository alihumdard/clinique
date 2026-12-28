<?php

use App\Models\Registre\DossierStatus;
use Illuminate\Database\Migrations\Migration;

/**
 * The Clinic approved the thirteen statuses (December 2026). The numbered
 * placeholders are renamed in place, so a dossier already in "Statut
 * provisoire 05" is now in "Recevable", and the provisional path is
 * replaced by the approved one. The list itself lives on DossierStatus.
 */
return new class extends Migration
{
    public function getConnection(): string
    {
        return 'registre';
    }

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        DossierStatus::applyApprovedList();
    }

    public function down(): void
    {
        //
    }
};
