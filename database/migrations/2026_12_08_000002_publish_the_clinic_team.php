<?php

use App\Models\TeamMember;
use Illuminate\Database\Migrations\Migration;

/**
 * The Clinic's real team, from the presentation it sent in December 2026
 * (one photo and one short bio per person). The portraits are under
 * public/images/team.
 *
 * Every other row — the sample team the site was reviewed with, and test
 * entries — is hidden, not deleted: hiding is how this table retires a
 * member, and it keeps the rows if the Clinic wants one back.
 */
return new class extends Migration
{
    /** @var list<array{0: string, 1: string, 2: string, 3: string, 4: ?string}> name, role, department, bio, email */
    private const MEMBERS = [
        ['Dr Souley Mahamadou LAOUALI', 'Coordonnateur de la Clinique Juridique', 'direction',
            "Enseignant-chercheur à la Faculté des Sciences Juridiques et Politiques. Expert en droits de l'Homme.",
            'Souley0138@gmail.com'],

        ['Dr Adamou MOUSSA IBRAHIM', 'Superviseur des opérations de terrain', 'enseignants',
            'Docteur en science politique. Enseignant-chercheur à la FSJP/UAM.', null],
        ['Dr Ibrahim Lawali TASSIOU', 'Encadrant', 'enseignants',
            'Docteur en droit privé et sciences criminelles. Enseignant-chercheur à la FSJP/UAM.', null],
        ['Dr ABOU KOINI Abdoul Kader', 'Encadrant', 'enseignants',
            'Docteur en droit public. Enseignant-chercheur à la FSJP/UAM.', null],
        ['Dr Ibrahim NIANDOU Abdoul Fattayi', 'Formateur', 'enseignants',
            'Docteur en droit public. Enseignant-chercheur à la FSJP/UAM.', null],
        ['Dr Mamoudou BARRY', 'Encadrant', 'enseignants',
            'Docteur en droit public. Magistrat.', null],
        ['Mahaman Yaou NASSIROU', 'Encadrant', 'enseignants',
            'Magistrat.', null],
        ['Maître Tahirou Aouta ISMAËL', 'Encadrant', 'enseignants',
            'Avocat inscrit au Barreau du Niger.', null],

        ['Alissabatou Ayouba SANOUSSI', 'Clinicienne', 'etudiants',
            'Étudiante en Master recherche en droit public', null],
        ['Bilal Ismail MAHAMADOU', 'Clinicien', 'etudiants',
            "Étudiant en Master Droit de l'Homme, de la Paix et de l'Action Humanitaire", null],
        ['Koudoro Omonlatcho A. ELISÉE', 'Clinicienne', 'etudiants',
            'Étudiante en Master Droit notarial', null],
        ['Liyaatou Djibo KIMBA', 'Clinicienne', 'etudiants',
            "Étudiante en Master Droit de l'Homme, de la Paix et de l'Action Humanitaire", null],
        ['Nana Fatchima BOUEY MAIHAWARE', 'Clinicienne', 'etudiants',
            'Étudiante en Master Droit notarial', null],
    ];

    /** Slugs fixed here, not derived: the portrait files are named after them. */
    private const SLUGS = [
        'souley-mahamadou-laouali', 'adamou-moussa-ibrahim', 'ibrahim-lawali-tassiou',
        'abou-koini-abdoul-kader', 'ibrahim-niandou-abdoul-fattayi', 'mamoudou-barry',
        'mahaman-yaou-nassirou', 'tahirou-aouta-ismael', 'alissabatou-ayouba-sanoussi',
        'bilal-ismail-mahamadou', 'koudoro-omonlatcho-elisee', 'liyaatou-djibo-kimba',
        'nana-fatchima-bouey-maihaware',
    ];

    public function up(): void
    {
        // Content, not schema: the tests build their own team.
        if (app()->runningUnitTests()) {
            return;
        }

        TeamMember::withTrashed()
            ->whereNotIn('slug', self::SLUGS)
            ->update(['is_visible' => false]);

        $positions = [];

        foreach (self::MEMBERS as $i => [$name, $role, $department, $bio, $email]) {
            $positions[$department] = ($positions[$department] ?? 0) + 1;
            $slug = self::SLUGS[$i];

            $member = TeamMember::withTrashed()->firstOrNew(['slug' => $slug]);
            $member->fill([
                'name' => $name,
                'role' => $role,
                'department' => $department,
                'bio' => $bio,
                'email' => $email,
                'photo' => "team/{$slug}",
                'status' => TeamMember::STATUS_PUBLISHED,
                'is_visible' => true,
                'position' => $positions[$department],
            ]);
            $member->deleted_at = null;
            $member->save();
        }
    }

    public function down(): void
    {
        // The hidden rows are not told apart from ones hidden by hand, so
        // only the members added here are taken back out.
        TeamMember::withTrashed()->whereIn('slug', self::SLUGS)->forceDelete();
    }
};
