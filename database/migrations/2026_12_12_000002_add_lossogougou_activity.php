<?php

use App\Models\Activity;
use App\Models\ActivityPhoto;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

/**
 * The Lossogougou days of 21 and 22 November 2026, copied from the Clinic's
 * Facebook post of 25 November 2026 at its request, with the photos it sent.
 */
return new class extends Migration
{
    private const SLUG = 'lossogougou-la-clinique-juridique-au-coeur-des-communautes';

    private const COVER = 'photos/lossogougou-01';

    /** @var list<array{0: string, 1: string}> path, caption */
    private const PHOTOS = [
        ['photos/lossogougou-01', 'Les habitants de Lossogougou réunis pour la sensibilisation'],
        ['photos/lossogougou-02', 'Le public sous la tente'],
        ['photos/lossogougou-03', 'Les intervenants face au public'],
        ['photos/lossogougou-04', 'Une étudiante-clinicienne parmi le public'],
        ['photos/lossogougou-05', 'Intervention lors des journées d\'assistance juridique de proximité'],
        ['photos/lossogougou-06', 'Une participante prend la parole'],
        ['photos/lossogougou-07', 'Un participant pose sa question'],
        ['photos/lossogougou-08', 'Une habitante du quartier prend la parole'],
        ['photos/lossogougou-09', 'Un habitant du quartier prend la parole'],
        ['photos/lossogougou-10', 'Échanges avec le public'],
        ['photos/lossogougou-11', 'Un participant prend la parole'],
    ];

    public function up(): void
    {
        if (app()->runningUnitTests() || Activity::withTrashed()->where('slug', self::SLUG)->exists()) {
            return;
        }

        $category = Category::firstOrCreate(
            ['type' => 'activity', 'slug' => 'sensibilisations'],
            ['name' => 'Sensibilisations', 'tone' => 'pink', 'position' => 1]
        );

        $activity = Activity::create([
            'title' => 'Lossogougou | La Clinique Juridique au cœur des communautés',
            'slug' => self::SLUG,
            'excerpt' => 'Deux journées d\'assistance juridique de proximité au quartier Lossogougou, à Niamey : '
                .'plus de 379 habitants sensibilisés et 11 consultations juridiques gratuites et confidentielles.',
            // Plain text: the page prints it with its line breaks, not as HTML.
            'body' => 'Les 21 et 22 novembre 2026, la Clinique juridique de l\'Université Abdou Moumouni, '
                .'avec l\'appui du Fonds canadien d\'initiatives locales (FCIL), était au rendez-vous au '
                ."quartier Lossogougou pour deux journées d'assistance juridique de proximité.\n\n"
                .'Cette activité a mobilisé plus de 379 habitants autour de séances de sensibilisation '
                .'portant notamment sur le droit de la famille, le foncier, l\'état civil, les droits des '
                .'femmes et des filles, la prévention des violences basées sur le genre et l\'accès à la '
                ."justice.\n\n"
                .'Aux côtés de magistrats, d\'avocats et d\'enseignants-chercheurs, les étudiants-cliniciens '
                .'ont pris une part active à cette initiative. 11 consultations juridiques individuelles, '
                ."gratuites et confidentielles ont également été réalisées.\n\n"
                .'Au-delà des chiffres, cette action illustre la mission de la Clinique juridique : écouter, '
                .'informer, conseiller et orienter les citoyens, en faisant du droit un outil accessible et '
                ."concret au service de tous.\n\n"
                .'La Clinique juridique, pour des droits accessibles à tous !',
            'image' => self::COVER,
            'location' => 'Quartier Lossogougou, Niamey',
            'held_on' => '2026-11-21',
            'category_id' => $category->id,
            'status' => Activity::STATUS_PUBLISHED,
            'published_at' => '2026-11-25 22:46:00',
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
