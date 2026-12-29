<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * With the matrice des droits (December 2026) a student sees only the
 * dossiers assigned to them. The demo dossiers had been given to the
 * disabled "Ancien étudiant clinicien" account, so the review student
 * (etudiant@registre.test) would have signed in to an empty list.
 *
 * Touches only the seeded demo dossiers (presaisine_reference DEMO-…)
 * and only adds an assignment: nothing is removed, and a real dossier
 * is never touched.
 */
return new class extends Migration
{
    protected $connection = 'registre';

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $db = DB::connection('registre');

        $student = $db->table('registre_users')
            ->where('email', 'etudiant@registre.test')
            ->where('is_active', true)
            ->first();

        if (! $student) {
            return;
        }

        $coordinator = $db->table('registre_users')->where('email', 'coordination@registre.test')->value('id');

        $dossiers = $db->table('dossiers')
            ->where('presaisine_reference', 'like', 'DEMO-%')
            ->whereNull('deleted_at')
            ->get(['id', 'opened_at']);

        foreach ($dossiers as $dossier) {
            $exists = $db->table('dossier_assignments')
                ->where('dossier_id', $dossier->id)
                ->where('user_id', $student->id)
                ->whereNull('ended_at')
                ->exists();

            if ($exists) {
                continue;
            }

            $db->table('dossier_assignments')->insert([
                'dossier_id' => $dossier->id,
                'user_id' => $student->id,
                'role' => 'etudiant',
                'assigned_by' => $coordinator,
                'assigned_at' => $dossier->opened_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // An assignment is history; it is ended, not deleted.
    }
};
