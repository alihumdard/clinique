<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A few images were uploaded through the admin while testing it (a
 * screenshot, an AI-generated picture, a stock web-page mock-up). The demo
 * entries that carry them stay; only their image changes, to one of the
 * Clinic's own photos, and the test file is removed from the public disk.
 */
return new class extends Migration
{
    /** table => [column, photo to use instead] */
    private const TARGETS = [
        'articles' => ['image', 'placeholders/news-2'],
        'videos' => ['cover', 'placeholders/about-story'],
        'guides' => ['cover', 'placeholders/guide-family'],
        'reports' => ['cover', 'placeholders/report-cover-2026'],
    ];

    /** Name stems of the test uploads seen on the site in December 2026. */
    private const STEMS = [
        'images/actualites/screenshot-1-',
        'images/actualites/gemini-generated-image-',
        'images/web-tv/gemini-generated-image-',
        'images/fiches-pratiques/alejandra-png-',
        'images/rapports-annuels/editables-pagina-web-dralejandra-',
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (self::TARGETS as $table => [$column, $replacement]) {
            $rows = DB::table($table)->where(function ($query) use ($column) {
                foreach (self::STEMS as $stem) {
                    $query->orWhere($column, 'like', $stem.'%');
                }
            })->get(['id', $column]);

            foreach ($rows as $row) {
                $path = $row->{$column};

                DB::table($table)->where('id', $row->id)->update([$column => $replacement]);

                // Another row may still point at the same file.
                if (! DB::table($table)->where($column, $path)->exists()
                    && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }
    }

    public function down(): void
    {
        //
    }
};
