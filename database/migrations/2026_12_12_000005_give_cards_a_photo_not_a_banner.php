<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Some demo entries took a page banner as their picture. The banners are
 * now navy on the left with a photo on the right, which reads as a blank
 * card in a grid; those entries get an ordinary photo instead. The entries
 * themselves stay.
 */
return new class extends Migration
{
    private const BANNERS = [
        'about-hero', 'webtv-hero', 'webtv-show-hero', 'join-hero', 'annual-report-hero',
        'process-hero', 'search-hero', 'fees-hero', 'privacy-security', 'legal-scales-gavel',
        '404-illustration', 'contact-hero', 'eligibility-hero', 'gallery-hero',
    ];

    /** table => [column, photo to use instead] */
    private const TARGETS = [
        'articles' => ['image', 'placeholders/news-partenariat'],
        'videos' => ['cover', 'placeholders/about-presentation'],
        'guides' => ['cover', 'placeholders/guide-admin'],
        'reports' => ['cover', 'placeholders/report-cover-2026'],
        'activities' => ['image', 'placeholders/gallery-caravan-assembly'],
        'activity_photos' => ['path', 'placeholders/gallery-caravan-team'],
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $banners = array_map(fn ($name) => "placeholders/{$name}", self::BANNERS);

        foreach (self::TARGETS as $table => [$column, $photo]) {
            DB::table($table)->whereIn($column, $banners)->update([$column => $photo]);
        }
    }

    public function down(): void
    {
        //
    }
};
