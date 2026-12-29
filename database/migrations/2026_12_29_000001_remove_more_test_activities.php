<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two more activities typed in while the admin was being tried out, which
 * the first cleanup (titles "test", "testing", "… (copie)") did not catch.
 * Moved to the corbeille like the others. The seeded "Justice et société"
 * round table is "Table ronde : justice et société" and stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();

        DB::table('activities')
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->where('title', 'fjlakfjdla;dfla')
                    ->orWhere(fn ($q) => $q->where('title', 'Justice et société')->where('location', 'UK'));
            })
            ->update(['deleted_at' => $now, 'updated_at' => $now]);
    }

    public function down(): void
    {
        //
    }
};
