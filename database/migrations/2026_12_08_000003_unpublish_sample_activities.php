<?php

use App\Models\Activity;
use Illuminate\Database\Migrations\Migration;

/**
 * Before delivery, only the Clinic's real activity stays on the public
 * site. The others — the sample activities the site was reviewed with and
 * entries typed while testing — go back to draft rather than being
 * deleted, so the Clinic can still open, reuse or republish them.
 */
return new class extends Migration
{
    /** The activities that stay published: the Clinic's own. */
    private const KEEP = ['seance-de-sensibilisation-juridique'];

    public function up(): void
    {
        // Content, not schema: the tests publish their own activities.
        if (app()->runningUnitTests()) {
            return;
        }

        Activity::query()
            ->where('status', Activity::STATUS_PUBLISHED)
            ->whereNotIn('slug', self::KEEP)
            ->update(['status' => Activity::STATUS_DRAFT]);
    }

    public function down(): void
    {
        // Which rows were published before is not recorded; the Clinic
        // republishes from the admin the ones it wants back.
    }
};
