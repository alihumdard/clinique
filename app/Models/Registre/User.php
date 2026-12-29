<?php

namespace App\Models\Registre;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An account of the Registre numérique.
 *
 * Deliberately not App\Models\User: the two are different people in
 * different databases, and a single model would be one refactor away from
 * letting a CMS account sign in here.
 */
class User extends Authenticatable
{
    protected $connection = 'registre';

    protected $table = 'registre_users';

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /*
    | The four profiles named in the plan, and the "matrice des droits"
    | the Clinic approved on 29 December 2026:
    |
    |   Coordinateur: every dossier, creation, changes, every status,
    |   assignments, export.
    |   Encadrant: their dossiers, correction and validation of the
    |   analysis, authorises sending the answer.
    |   Étudiant: their dossiers, writes the analysis, adds documents and
    |   deadlines, sends to the encadrant. No validation, no sending, no
    |   closing, no export.
    |   Administrateur technique: accounts and access log, without the
    |   content of the dossiers.
    |
    | "Their dossiers" are the ones they are currently assigned to. The
    | earlier approved access level still holds for the IT administrator:
    | full access on the test database, none to real dossiers.
    */
    public const ROLE_COORDINATOR = 'coordinateur';
    public const ROLE_SUPERVISOR = 'encadrant';
    public const ROLE_STUDENT = 'etudiant';
    public const ROLE_TECHNICAL = 'administrateur_technique';

    /** @return array<string, string> */
    public static function roles(): array
    {
        return [
            self::ROLE_COORDINATOR => 'Coordinateur',
            self::ROLE_SUPERVISOR => 'Superviseur / Encadrant',
            self::ROLE_STUDENT => 'Étudiant clinicien',
            self::ROLE_TECHNICAL => 'Administrateur technique',
        ];
    }

    /** The IT administrator reads dossiers on the test database only. */
    public function mayReadDossiers(): bool
    {
        return $this->role !== self::ROLE_TECHNICAL || self::onFictitiousData();
    }

    public function isCoordinator(): bool
    {
        return $this->role === self::ROLE_COORDINATOR;
    }

    public function isTechnical(): bool
    {
        return $this->role === self::ROLE_TECHNICAL;
    }

    /**
     * Runs the Registre: every dossier, the online requests, opening a
     * dossier, assignments, every status, the export.
     */
    public function managesRegistre(): bool
    {
        return $this->isCoordinator() || ($this->isTechnical() && self::onFictitiousData());
    }

    /** Accounts and the access log. */
    public function administersRegistre(): bool
    {
        return $this->isCoordinator() || $this->isTechnical();
    }

    /** Currently assigned to the dossier, in the given part if one is named. */
    public function isAssignedTo(Dossier $dossier, ?string $as = null): bool
    {
        return $dossier->assignments()
            ->current()
            ->where('user_id', $this->id)
            ->when($as, fn ($query) => $query->where('role', $as))
            ->exists();
    }

    public function mayOpen(Dossier $dossier): bool
    {
        return $this->managesRegistre()
            || ($this->mayReadDossiers() && $this->isAssignedTo($dossier));
    }

    /** The encadrant of this dossier, or whoever runs the Registre. */
    public function mayValidate(Dossier $dossier): bool
    {
        return $this->managesRegistre()
            || $this->isAssignedTo($dossier, DossierAssignment::ROLE_SUPERVISOR);
    }

    /**
     * A move the workflow allows still has to be this person's to make.
     * Closing is the coordinator's; validating the answer and sending it
     * are the encadrant's, never the student's.
     */
    public function mayMoveTo(Dossier $dossier, DossierStatus $target): bool
    {
        if ($this->managesRegistre()) {
            return true;
        }

        if (! $this->mayOpen($dossier) || $target->is_terminal) {
            return false;
        }

        if ($this->mayValidate($dossier)) {
            return true;
        }

        return ! $target->requires_supervisor_validation
            && ! in_array($target->code, self::SUPERVISOR_STATUSES, true);
    }

    /** Statuses only the encadrant (or the coordinator) gives. */
    public const SUPERVISOR_STATUSES = ['reponse-validee', 'reponse-transmise'];

    public static function onFictitiousData(): bool
    {
        return (bool) config('clinique.registre.donnees_fictives');
    }

    public function roleLabel(): string
    {
        return self::roles()[$this->role] ?? $this->role;
    }

    /** A disabled account must not be able to sign in. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
