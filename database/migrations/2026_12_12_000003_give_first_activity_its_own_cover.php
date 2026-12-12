<?php

use App\Models\Activity;
use App\Models\ActivityPhoto;
use Illuminate\Database\Migrations\Migration;

/**
 * Two photos of the first activity (sensibilisation-01 and -03, its cover)
 * turned out to be from the Lossogougou days, which now have their own page.
 * The first activity keeps its other photos and takes one of them as cover,
 * so the two cards side by side no longer show the same picture.
 */
return new class extends Migration
{
    private const SLUG = 'seance-de-sensibilisation-juridique';

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $activity = Activity::withTrashed()->where('slug', self::SLUG)->first();

        if (! $activity) {
            return;
        }

        // Only if the Clinic has not picked another cover in the admin.
        if ($activity->image === 'photos/sensibilisation-03') {
            $activity->update(['image' => 'photos/sensibilisation-05']);
        }

        ActivityPhoto::where('activity_id', $activity->id)
            ->whereIn('path', ['photos/sensibilisation-01', 'photos/sensibilisation-03'])
            ->delete();
    }

    public function down(): void
    {
        //
    }
};
