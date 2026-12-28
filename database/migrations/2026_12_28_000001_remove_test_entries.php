<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * While the admin was being tried out, entries called "Test", "testing",
 * "Testing Video", copies made with the Dupliquer button ("… (copie)")
 * and so on were published, and the Clinic asked for them to go
 * (December 2026). They are moved to the corbeille rather than erased:
 * an administrator can still restore one or delete it for good from the
 * admin, and their files stay where they are until then.
 *
 * The seeded demo entries are not touched; none of them carries such a
 * title or a summary that just reads "testing".
 */
return new class extends Migration
{
    /** table => its short-text column (excerpt, summary, description). */
    private const TABLES = [
        'articles' => 'excerpt',
        'videos' => 'summary',
        'guides' => 'description',
        'reports' => 'description',
        'activities' => 'excerpt',
    ];

    private const TITLES = ['test', 'testing', 'testing data', 'testing video'];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();

        foreach (self::TABLES as $table => $summary) {
            DB::table($table)
                ->whereNull('deleted_at')
                ->where(function ($query) use ($summary) {
                    $query->whereIn(DB::raw('LOWER(TRIM(title))'), self::TITLES)
                        ->orWhere('title', 'like', '%(copie)')
                        // "Sami" in the Web TV: a test video whose only text is "testing".
                        ->orWhere(DB::raw("LOWER(TRIM(COALESCE({$summary}, '')))"), 'testing');
                })
                ->update(['deleted_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        //
    }
};
