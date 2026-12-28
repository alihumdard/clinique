<?php

namespace App\Models\Registre;

use App\Models\Registre\Concerns\OnRegistreConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One of the thirteen dossier statuses.
 *
 * The labels are the Clinic's and are not yet approved; until they are,
 * every row carries is_provisional and the screens say so. No code
 * anywhere names a status by its label.
 */
class DossierStatus extends Model
{
    use OnRegistreConnection;

    protected $fillable = [
        'code', 'label', 'position', 'is_terminal',
        'requires_supervisor_validation', 'is_provisional',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_terminal' => 'boolean',
            'requires_supervisor_validation' => 'boolean',
            'is_provisional' => 'boolean',
        ];
    }

    /** The statuses a dossier in this one may move to. */
    public function allowedNext(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'dossier_status_transitions',
            'from_status_id',
            'to_status_id'
        );
    }

    /**
     * The status a dossier opens in: the first of the approved list.
     *
     * Which one that is belongs to the Clinic's ordering, so it is read
     * from the rows rather than named in the code. Null while no status
     * has been recorded at all, which callers must handle — opening a
     * dossier under an invented status is not an option.
     */
    public static function opening(): ?self
    {
        return static::query()->orderBy('position')->first();
    }

    /**
     * The thirteen statuses approved by the Clinic (December 2026), by
     * position: [code, label, closes the dossier, needs the supervisor's
     * validation first].
     */
    public const APPROVED = [
        1 => ['recu', 'Reçu', false, false],
        2 => ['en-verification', 'En vérification', false, false],
        3 => ['incomplet', 'Incomplet', false, false],
        4 => ['non-recevable', 'Non recevable', true, false],
        5 => ['recevable', 'Recevable', false, false],
        6 => ['attribue', 'Attribué à un étudiant', false, false],
        7 => ['rendez-vous-fixe', 'Rendez-vous fixé', false, false],
        8 => ['analyse-juridique', 'En analyse juridique', false, false],
        9 => ['reponse-en-redaction', 'Réponse en rédaction', false, false],
        10 => ['attente-validation', 'En attente de validation', false, false],
        11 => ['reponse-validee', 'Réponse validée', false, false],
        // The answer cannot reach the applicant before the encadrant has validated it.
        12 => ['reponse-transmise', 'Réponse transmise', false, true],
        13 => ['cloture', 'Clôturé', true, false],
    ];

    /**
     * The moves allowed from each status, by position. Forward along the
     * path, back one step where work has to be redone, and a dossier
     * closed by mistake can be reopened.
     */
    public const APPROVED_TRANSITIONS = [
        1 => [2],
        2 => [3, 4, 5],
        3 => [2, 4],
        4 => [2],
        5 => [6, 13],
        6 => [7, 8, 13],
        7 => [8, 13],
        8 => [7, 9, 13],
        9 => [8, 10, 13],
        10 => [9, 11],
        11 => [9, 12],
        12 => [13],
        13 => [12],
    ];

    /**
     * Writes the approved list. A row already at a position (one of the
     * provisional ones) is renamed in place, so the dossiers sitting in it
     * keep their status; the transitions are replaced as a whole.
     */
    public static function applyApprovedList(): void
    {
        $db = (new static)->getConnection();

        $db->transaction(function () use ($db) {
            $ids = [];

            foreach (self::APPROVED as $position => [$code, $label, $terminal, $gated]) {
                $status = static::where('position', $position)->first()
                    ?? static::where('code', $code)->first()
                    ?? new static;

                $status->fill([
                    'code' => $code,
                    'label' => $label,
                    'position' => $position,
                    'is_terminal' => $terminal,
                    'requires_supervisor_validation' => $gated,
                    'is_provisional' => false,
                ])->save();

                $ids[$position] = $status->id;
            }

            $db->table('dossier_status_transitions')->delete();

            foreach (self::APPROVED_TRANSITIONS as $from => $targets) {
                foreach ($targets as $to) {
                    $db->table('dossier_status_transitions')->insert([
                        'from_status_id' => $ids[$from],
                        'to_status_id' => $ids[$to],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    /**
     * True while no transition at all has been approved. The Clinic has
     * not supplied them yet, and a screen that offers "any status to any
     * status" would be inventing the workflow, so it is asked rather
     * than assumed.
     */
    public static function transitionsAreUndefined(): bool
    {
        return ! static::query()->getConnection()->table('dossier_status_transitions')->exists();
    }
}
