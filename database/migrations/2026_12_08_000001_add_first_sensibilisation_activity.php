<?php

use App\Models\Activity;
use App\Models\ActivityPhoto;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

/**
 * The first real activity, built from the photos the Clinic sent from its
 * Facebook page in December 2026. The files live under public/images/photos,
 * so the row is created here rather than through an upload.
 *
 * The date is the one the camera recorded; the title and text are generic
 * on purpose, for the Clinic to complete in the admin.
 */
return new class extends Migration
{
    private const SLUG = 'seance-de-sensibilisation-juridique';

    private const COVER = 'photos/sensibilisation-03';

    /** @var list<array{0: string, 1: string}> path, caption */
    private const PHOTOS = [
        ['photos/sensibilisation-03', 'Séance de sensibilisation juridique sous la tente'],
        ['photos/sensibilisation-01', 'Le public réuni pour la séance de sensibilisation'],
        ['photos/sensibilisation-05', 'Le public de la séance, à l\'ombre des arbres'],
        ['photos/sensibilisation-12', 'Le public de la séance de sensibilisation'],
        ['photos/sensibilisation-02', 'Échanges entre les cliniciens et le public'],
        ['photos/sensibilisation-06', 'Un clinicien de la Clinique Juridique de la FSJP face au public'],
        ['photos/sensibilisation-11', 'L\'équipe de la Clinique Juridique'],
        ['photos/sensibilisation-07', 'Cliniciens de la Clinique Juridique'],
        ['photos/sensibilisation-08', 'Cliniciens de la Clinique Juridique'],
        ['photos/sensibilisation-10', 'Cliniciens de la Clinique Juridique pendant la séance'],
        ['photos/sensibilisation-09', 'Intervention devant le public'],
        ['photos/sensibilisation-04', 'Invités de la séance de sensibilisation'],
    ];

    public function up(): void
    {
        // Content, not schema: the tests count activities and photos from
        // an empty database, so they must not find this one there.
        if (app()->runningUnitTests() || Activity::withTrashed()->where('slug', self::SLUG)->exists()) {
            return;
        }

        $category = Category::firstOrCreate(
            ['type' => 'activity', 'slug' => 'sensibilisations'],
            ['name' => 'Sensibilisations', 'tone' => 'pink', 'position' => 1]
        );

        $activity = Activity::create([
            'title' => 'Séance de sensibilisation juridique',
            'slug' => self::SLUG,
            'excerpt' => 'Les cliniciens de la Clinique Juridique de la FSJP sont allés à la rencontre '
                .'de la population pour une séance de sensibilisation sur les droits et les recours.',
            // Plain text: the page prints it with its line breaks, not as HTML.
            'body' => 'Les cliniciens de la Clinique Juridique de la FSJP-UAM ont animé une séance de '
                .'sensibilisation juridique auprès de la population : information sur les droits, '
                ."échanges avec le public et orientation vers les services de la Clinique.\n\n"
                .'Les consultations de la Clinique sont entièrement gratuites.',
            'image' => self::COVER,
            'held_on' => '2026-10-13',
            'category_id' => $category->id,
            'status' => Activity::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        foreach (self::PHOTOS as $position => [$path, $caption]) {
            ActivityPhoto::create([
                'activity_id' => $activity->id,
                'path' => $path,
                'caption' => $caption,
                'position' => $position,
            ]);
        }
    }

    public function down(): void
    {
        Activity::withTrashed()->where('slug', self::SLUG)->first()?->forceDelete();
    }
};
