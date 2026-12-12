<?php

use App\Models\Activity;
use App\Models\ActivityPhoto;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;

/**
 * The Boukoki days of 28 and 29 November 2026, copied from the Clinic's
 * Facebook post of 4 December 2026 at its request, with the photos it sent.
 */
return new class extends Migration
{
    private const SLUG = 'boukoki-le-droit-au-plus-pres-des-citoyens';

    private const COVER = 'photos/boukoki-01';

    /** @var list<array{0: string, 1: string}> path, caption */
    private const PHOTOS = [
        ['photos/boukoki-01', 'Les habitants de Boukoki réunis sous la tente'],
        ['photos/boukoki-02', 'Séance de sensibilisation devant le public de Boukoki'],
        ['photos/boukoki-03', 'Intervention lors des journées d\'assistance juridique de proximité'],
        ['photos/boukoki-04', 'Les intervenants de la journée'],
        ['photos/boukoki-05', 'Échanges avec le public'],
        ['photos/boukoki-06', 'Une participante prend la parole'],
        ['photos/boukoki-07', 'Un habitant du quartier prend la parole'],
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
            'title' => 'Boukoki | Le droit au plus près des citoyens : la Clinique Juridique poursuit son engagement',
            'slug' => self::SLUG,
            'excerpt' => 'Deux journées d\'assistance juridique de proximité au quartier Boukoki, à Niamey : '
                .'197 personnes sensibilisées et 19 consultations juridiques gratuites et confidentielles.',
            // Plain text: the page prints it with its line breaks, not as HTML.
            'body' => 'Les 28 et 29 novembre 2026, la Clinique juridique de l\'Université Abdou Moumouni, '
                .'avec l\'appui du Fonds canadien d\'initiatives locales (FCIL), a organisé deux journées '
                ."d'assistance juridique de proximité au quartier Boukoki, à Niamey.\n\n"
                .'Cette initiative a permis de sensibiliser 197 personnes sur des thématiques essentielles '
                .'de la vie quotidienne, notamment le droit de la famille, les questions foncières, l\'état '
                .'civil, les droits des femmes et des filles, la prévention des violences basées sur le genre '
                ."et l'accès à la justice.\n\n"
                .'Dans le cadre de cette activité, 19 consultations juridiques individuelles, gratuites et '
                .'confidentielles ont également été assurées, permettant aux bénéficiaires de bénéficier '
                .'d\'une écoute attentive, de conseils juridiques et d\'orientations adaptées à leurs '
                ."préoccupations.\n\n"
                .'Aux côtés des magistrats, avocats et enseignants-chercheurs, les étudiants-cliniciens ont '
                .'pleinement contribué à la réussite de cette initiative. Cette mobilisation illustre également '
                .'la vocation pédagogique de la Clinique : associer formation pratique des futurs juristes et '
                ."engagement au service de la société.\n\n"
                .'Au-delà de ces résultats, cette action traduit une conviction forte : l\'accès au droit ne '
                .'doit pas être un privilège, mais une réalité pour chaque citoyen.',
            'image' => self::COVER,
            'location' => 'Quartier Boukoki, Niamey',
            'held_on' => '2026-11-28',
            'category_id' => $category->id,
            'status' => Activity::STATUS_PUBLISHED,
            'published_at' => '2026-12-04 12:00:00',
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
