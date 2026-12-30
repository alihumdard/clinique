<?php

namespace Tests\Feature\Registre;

use App\Models\Registre\Applicant;
use App\Models\Registre\Dossier;
use App\Models\Registre\DossierAssignment;
use App\Models\Registre\DossierStatus;
use App\Models\Registre\User;
use App\Support\Registre\DossierNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\RefreshesRegistreDatabase;
use Tests\TestCase;

/**
 * The matrice des droits the Clinic approved on 29 December 2026:
 *
 *   Coordinateur: every dossier, creation, changes, every status,
 *   assignments, export.
 *   Encadrant: their dossiers, correction and validation of the analysis,
 *   authorises sending the answer.
 *   Étudiant: their dossiers, writes the analysis, adds documents and
 *   deadlines, sends to the encadrant. No validation, no sending, no
 *   closing, no export.
 *   Administrateur technique: accounts and access log, without the
 *   content of the dossiers.
 */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase, RefreshesRegistreDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DossierStatus::applyApprovedList();
        config(['clinique.registre.donnees_fictives' => false]);
    }

    private function account(string $role, string $name = 'Compte'): User
    {
        return User::create([
            'name' => $name,
            'email' => $role.'-'.uniqid().'@registre.test',
            'password' => 'mot-de-passe-long',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function statusCode(string $code): DossierStatus
    {
        return DossierStatus::where('code', $code)->firstOrFail();
    }

    private function dossier(string $status = 'attribue', string $subject = 'Salaires non versés'): Dossier
    {
        $applicant = Applicant::create(['last_name' => 'Abdou', 'phone' => '+227 90 11 22 33']);

        return Dossier::create([
            'reference' => DossierNumber::next(),
            'applicant_id' => $applicant->id,
            'legal_domain' => 'Droit du travail',
            'subject' => $subject,
            'status_id' => $this->statusCode($status)->id,
            'opened_at' => now(),
        ]);
    }

    private function assign(Dossier $dossier, User $user, string $as): DossierAssignment
    {
        return DossierAssignment::create([
            'dossier_id' => $dossier->id,
            'user_id' => $user->id,
            'role' => $as,
            'assigned_at' => now(),
        ]);
    }

    private function move(User $user, Dossier $dossier, string $code)
    {
        return $this->actingAs($user, 'registre')
            ->from('/registre/dossiers/'.$dossier->reference)
            ->post('/registre/dossiers/'.$dossier->reference.'/statut', ['status_id' => $this->statusCode($code)->id]);
    }

    // ------------------------------------------------------ what is seen

    public function test_a_student_sees_only_the_dossiers_assigned_to_them(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $mine = $this->dossier(subject: 'Mon dossier affecté');
        $other = $this->dossier(subject: 'Dossier d’un autre');
        $this->assign($mine, $student, DossierAssignment::ROLE_STUDENT);

        $this->actingAs($student, 'registre')->get('/registre/dossiers')
            ->assertOk()
            ->assertSee('Mon dossier affecté')
            ->assertDontSee($other->reference);

        $this->actingAs($student, 'registre')->get('/registre/dossiers/'.$mine->reference)->assertOk();
        $this->actingAs($student, 'registre')->get('/registre/dossiers/'.$other->reference)->assertForbidden();
    }

    public function test_an_ended_assignment_closes_the_dossier_to_them(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier();
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT)->update(['ended_at' => now()]);

        $this->actingAs($student, 'registre')->get('/registre/dossiers/'.$dossier->reference)->assertForbidden();
    }

    public function test_an_encadrant_sees_only_their_dossiers(): void
    {
        $supervisor = $this->account(User::ROLE_SUPERVISOR);
        $mine = $this->dossier();
        $other = $this->dossier();
        $this->assign($mine, $supervisor, DossierAssignment::ROLE_SUPERVISOR);

        $this->actingAs($supervisor, 'registre')->get('/registre/dossiers/'.$mine->reference)->assertOk();
        $this->actingAs($supervisor, 'registre')->get('/registre/dossiers/'.$other->reference)->assertForbidden();
    }

    public function test_the_coordinator_sees_every_dossier(): void
    {
        $coordinator = $this->account(User::ROLE_COORDINATOR);
        $dossier = $this->dossier();

        $this->actingAs($coordinator, 'registre')->get('/registre/dossiers')->assertOk()->assertSee($dossier->reference);
        $this->actingAs($coordinator, 'registre')->get('/registre/dossiers/'.$dossier->reference)->assertOk();
    }

    // ------------------------------------------- the coordinateur's screens

    public function test_students_and_encadrants_are_kept_out_of_the_coordinators_screens(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_SUPERVISOR] as $role) {
            $user = $this->account($role);

            foreach (['/registre/demandes', '/registre/dossiers/export', '/registre/dossiers/nouveau', '/registre/comptes', '/registre/journal'] as $url) {
                $this->actingAs($user, 'registre')->get($url)->assertForbidden();
            }
        }
    }

    public function test_a_student_cannot_assign_anyone(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier();
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT);

        $this->actingAs($student, 'registre')
            ->post('/registre/dossiers/'.$dossier->reference.'/affectations', [
                'user_id' => $student->id,
                'role' => DossierAssignment::ROLE_SUPERVISOR,
            ])
            ->assertForbidden();
    }

    public function test_the_technical_administrator_keeps_accounts_and_the_journal(): void
    {
        $it = $this->account(User::ROLE_TECHNICAL);

        $this->actingAs($it, 'registre')->get('/registre/comptes')->assertOk();
        $this->actingAs($it, 'registre')->get('/registre/journal')->assertOk();
        $this->actingAs($it, 'registre')->get('/registre/dossiers')->assertForbidden();
    }

    // ------------------------------------------------------ the analysis

    public function test_a_student_writes_the_analysis_but_does_not_validate_it(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier();
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT);

        $this->actingAs($student, 'registre')
            ->post('/registre/dossiers/'.$dossier->reference.'/analyse', ['analysis' => 'Analyse de l’étudiant.'])
            ->assertRedirect();
        $this->assertNotNull($dossier->fresh()->analysis_submitted_at);

        $this->actingAs($student, 'registre')
            ->post('/registre/dossiers/'.$dossier->reference.'/analyse/valider')
            ->assertForbidden();
        $this->assertNull($dossier->fresh()->analysis_validated_at);

        $this->actingAs($student, 'registre')
            ->get('/registre/dossiers/'.$dossier->reference)
            ->assertDontSee("Valider l'analyse", false);
    }

    public function test_the_encadrant_of_the_dossier_validates_the_analysis(): void
    {
        $supervisor = $this->account(User::ROLE_SUPERVISOR, 'Pr. Moussa');
        $dossier = $this->dossier();
        $this->assign($dossier, $supervisor, DossierAssignment::ROLE_SUPERVISOR);
        $dossier->forceFill(['analysis' => 'Texte', 'analysis_submitted_at' => now()])->save();

        $this->actingAs($supervisor, 'registre')
            ->post('/registre/dossiers/'.$dossier->reference.'/analyse/valider')
            ->assertRedirect();

        $this->assertSame($supervisor->id, $dossier->fresh()->analysis_validated_by);
    }

    public function test_a_student_adds_documents_and_deadlines_to_their_dossier_only(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $mine = $this->dossier();
        $other = $this->dossier();
        $this->assign($mine, $student, DossierAssignment::ROLE_STUDENT);

        $payload = ['label' => 'Rappeler le demandeur', 'due_at' => now()->addWeek()->toDateString()];

        $this->actingAs($student, 'registre')->post('/registre/dossiers/'.$mine->reference.'/echeances', $payload)->assertRedirect();
        $this->actingAs($student, 'registre')->post('/registre/dossiers/'.$other->reference.'/echeances', $payload)->assertForbidden();

        $this->assertSame(1, $mine->deadlines()->count());
        $this->assertSame(0, $other->deadlines()->count());
    }

    // ------------------------------------------------------- the statuses

    public function test_a_student_moves_their_dossier_on_but_never_closes_it(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier('attribue');
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT);

        $this->move($student, $dossier, 'cloture')->assertSessionHasErrors('status_id');
        $this->assertSame('attribue', $dossier->fresh()->status->code);

        $this->move($student, $dossier, 'rendez-vous-fixe')->assertSessionHasNoErrors();
        $this->assertSame('rendez-vous-fixe', $dossier->fresh()->status->code);
    }

    public function test_a_student_cannot_give_the_validated_answer_status(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier('attente-validation');
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT);

        $this->move($student, $dossier, 'reponse-validee')->assertSessionHasErrors('status_id');
        $this->assertSame('attente-validation', $dossier->fresh()->status->code);
    }

    public function test_the_student_is_offered_only_their_moves(): void
    {
        $student = $this->account(User::ROLE_STUDENT);
        $dossier = $this->dossier('attribue');
        $this->assign($dossier, $student, DossierAssignment::ROLE_STUDENT);

        $this->actingAs($student, 'registre')
            ->get('/registre/dossiers/'.$dossier->reference)
            ->assertSee('Rendez-vous fixé')
            ->assertDontSee('<option value="'.$this->statusCode('cloture')->id.'"', false);
    }

    public function test_the_encadrant_validates_the_answer_but_does_not_close(): void
    {
        $supervisor = $this->account(User::ROLE_SUPERVISOR);
        $dossier = $this->dossier('attente-validation');
        $this->assign($dossier, $supervisor, DossierAssignment::ROLE_SUPERVISOR);

        $this->move($supervisor, $dossier, 'reponse-validee')->assertSessionHasNoErrors();
        $this->assertSame('reponse-validee', $dossier->fresh()->status->code);

        $closable = $this->dossier('attribue');
        $this->assign($closable, $supervisor, DossierAssignment::ROLE_SUPERVISOR);
        $this->move($supervisor, $closable, 'cloture')->assertSessionHasErrors('status_id');
    }

    public function test_the_coordinator_closes_a_dossier(): void
    {
        $coordinator = $this->account(User::ROLE_COORDINATOR);
        $dossier = $this->dossier('attribue');

        $this->move($coordinator, $dossier, 'cloture')->assertSessionHasNoErrors();
        $this->assertNotNull($dossier->fresh()->closed_at);
    }

    // ------------------------------------------------------- the screens

    public function test_a_students_dashboard_and_menu_show_only_their_work(): void
    {
        $student = $this->account(User::ROLE_STUDENT);

        $this->actingAs($student, 'registre')->get('/registre')
            ->assertOk()
            ->assertSee('Vous voyez les dossiers qui vous sont affectés')
            ->assertDontSee('Demandes en attente')
            ->assertDontSee('Demandes en ligne')
            ->assertDontSee('Comptes du registre')
            ->assertDontSee('matrice des droits');
    }

    public function test_the_coordinators_dashboard_no_longer_waits_on_the_matrix(): void
    {
        $this->actingAs($this->account(User::ROLE_COORDINATOR), 'registre')->get('/registre')
            ->assertOk()
            ->assertSee('Demandes en attente')
            ->assertDontSee('matrice des droits');
    }

    // ------------------------------------------------ suppression (corbeille)

    public function test_the_coordinator_deletes_a_dossier_to_the_corbeille_and_restores_it(): void
    {
        $coordinator = $this->account(User::ROLE_COORDINATOR);
        $dossier = $this->dossier();

        $this->actingAs($coordinator, 'registre')
            ->get('/registre/dossiers/'.$dossier->reference)
            ->assertOk()
            ->assertSee('Supprimer le dossier');

        $this->actingAs($coordinator, 'registre')
            ->delete('/registre/dossiers/'.$dossier->reference)
            ->assertRedirect('/registre/dossiers');

        $this->assertSoftDeleted($dossier->fresh() ?? Dossier::withTrashed()->find($dossier->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'dossier.deleted', 'subject_id' => $dossier->id], 'registre');

        $this->actingAs($coordinator, 'registre')
            ->get('/registre/dossiers')
            ->assertDontSee(route('registre.dossiers.show', $dossier->reference));

        $this->actingAs($coordinator, 'registre')
            ->get('/registre/dossiers/corbeille')
            ->assertOk()
            ->assertSee($dossier->reference);

        $this->actingAs($coordinator, 'registre')
            ->post('/registre/dossiers/'.$dossier->reference.'/restaurer')
            ->assertRedirect('/registre/dossiers/'.$dossier->reference);

        $this->assertNotSoftDeleted(Dossier::find($dossier->id));
        $this->assertDatabaseHas('audit_logs', ['action' => 'dossier.restored', 'subject_id' => $dossier->id], 'registre');
    }

    public function test_an_encadrant_or_a_student_cannot_delete_or_see_the_corbeille(): void
    {
        $dossier = $this->dossier();

        foreach ([User::ROLE_SUPERVISOR => DossierAssignment::ROLE_SUPERVISOR, User::ROLE_STUDENT => DossierAssignment::ROLE_STUDENT] as $role => $as) {
            $user = $this->account($role);
            $this->assign($dossier, $user, $as);

            $this->actingAs($user, 'registre')
                ->get('/registre/dossiers/'.$dossier->reference)
                ->assertOk()
                ->assertDontSee('Supprimer le dossier');

            $this->actingAs($user, 'registre')->delete('/registre/dossiers/'.$dossier->reference)->assertForbidden();
            $this->actingAs($user, 'registre')->get('/registre/dossiers/corbeille')->assertForbidden();
        }

        $this->assertNotSoftDeleted($dossier);
    }

    public function test_a_deleted_dossier_cannot_be_opened_and_its_reference_is_not_reused(): void
    {
        $coordinator = $this->account(User::ROLE_COORDINATOR);
        $dossier = $this->dossier();
        $dossier->delete();

        $this->actingAs($coordinator, 'registre')
            ->get('/registre/dossiers/'.$dossier->reference)
            ->assertNotFound();

        $this->assertNotSame($dossier->reference, $this->dossier()->reference);
    }
}
