<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Dossiers and online pré-saisines entered while the forms were being
 * tested (QA-TEST, "Client Démonstration", lorem-ipsum names, "ali / ok"),
 * removed at the developer's request (December 2026). Each one is matched
 * on its reference AND its subject or name, so nothing else can be caught.
 * The seeded demonstration dossiers stay.
 *
 * Dossiers have no corbeille; their notes, deadlines, assignments, status
 * history and documents go with them (cascade), and the files on disk are
 * removed too.
 */
return new class extends Migration
{
    public function getConnection(): string
    {
        return 'registre';
    }

    /** reference => subject */
    private const DOSSIERS = [
        'CJ-2026-0012' => 'ok',
        'CJ-2026-0011' => 'Alias totam laborum',
        'CJ-2026-0010' => 'QA-TEST licenciement',
        'CJ-2026-0009' => 'Essai du parcours de pré-saisine',
        'CJ-2014-0001' => 'Aspernatur est nihil',
        'CJ-2002-0001' => 'Velit qui delectus',
    ];

    /** reference => phone, as shown in the list */
    private const SUBMISSIONS = [
        'PS-2026-0003' => '+1 (587) 119-3137',
        'PS-2026-0002' => '+227 90 00 00 00',
        'PS-2026-0001' => '+227 90 12 34 56',
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $db = DB::connection('registre');
        $files = [];

        $db->transaction(function () use ($db, &$files) {
            $applicants = [];

            foreach (self::DOSSIERS as $reference => $subject) {
                $dossier = $db->table('dossiers')->where('reference', $reference)->where('subject', $subject)->first();
                if (! $dossier) {
                    continue;
                }

                $files = array_merge($files, $db->table('dossier_documents')->where('dossier_id', $dossier->id)->pluck('path')->all());
                $applicants[] = $dossier->applicant_id;
                $db->table('dossiers')->where('id', $dossier->id)->delete();
            }

            foreach (self::SUBMISSIONS as $reference => $phone) {
                $submission = $db->table('presaisine_submissions')->where('reference', $reference)->where('phone', $phone)->first();
                if (! $submission) {
                    continue;
                }

                $files = array_merge($files, $db->table('presaisine_attachments')->where('submission_id', $submission->id)->pluck('path')->all());
                $db->table('presaisine_submissions')->where('id', $submission->id)->delete();
            }

            // An applicant left without any dossier was only ever a test entry.
            foreach (array_unique($applicants) as $applicantId) {
                if (! $db->table('dossiers')->where('applicant_id', $applicantId)->exists()) {
                    $db->table('applicants')->where('id', $applicantId)->delete();
                }
            }
        });

        foreach ($files as $path) {
            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
