<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Models\Incident;
use App\Models\Speciality;
use App\Models\Technician;
use App\Models\User;
use Database\Seeders\SpecialitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

final class IncidentDetailTest extends TestCase
{
    use RefreshDatabase;

    private Speciality $speciality;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SpecialitySeeder::class);
        $this->speciality = Speciality::firstOrFail();
    }

    private function createTechnician(string $fullName): Technician
    {
        $user = User::factory()->create(['role' => UserRole::Technician]);

        return Technician::create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'speciality_id' => $this->speciality->id,
            'is_available' => true,
        ]);
    }

    private function createIncident(
        User $owner,
        IncidentStatus $status,
        ?Technician $technician = null,
        ?Carbon $serviceDate = null,
    ): Incident {
        $incident = new Incident([
            'speciality_id' => $this->speciality->id,
            'description' => 'Fuga en radiador del salón.',
            'address' => 'Carrer de Balmes 120, Barcelona',
            'service_date' => $serviceDate ?? now()->addDays(4),
            'urgency' => Urgency::Standard,
        ]);
        $incident->reference = 'REP-DET-' . Str::upper(Str::random(6));
        $incident->client_id = $owner->id;
        $incident->technician_id = $technician?->id;
        $incident->status = $status;
        $incident->save();

        return $incident;
    }

    public function test_authorized_users_can_view_incident_detail_and_others_are_forbidden(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $otherCustomer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $assignedTechUser = User::factory()->create(['role' => UserRole::Technician]);
        $assignedTech = Technician::create([
            'user_id' => $assignedTechUser->id,
            'full_name' => 'Técnico Asignado',
            'speciality_id' => $this->speciality->id,
            'is_available' => true,
        ]);

        $otherTechUser = User::factory()->create(['role' => UserRole::Technician]);
        Technician::create([
            'user_id' => $otherTechUser->id,
            'full_name' => 'Otro Técnico',
            'speciality_id' => $this->speciality->id,
            'is_available' => true,
        ]);

        $incident = new Incident([
            'speciality_id' => $this->speciality->id,
            'description' => 'Fuga en radiador del salón.',
            'address' => 'Carrer de Balmes 120, Barcelona',
            'service_date' => now()->addDays(4),
            'urgency' => Urgency::Standard,
        ]);
        $incident->reference = 'REP-DET-' . Str::upper(Str::random(6));
        $incident->client_id = $owner->id;
        $incident->technician_id = $assignedTech->id;
        $incident->status = IncidentStatus::Assigned;
        $incident->save();

        // Autorizados: propietario, técnico asignado y admin
        $this->actingAs($owner)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee($incident->reference);

        $this->actingAs($assignedTechUser)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee($incident->reference);

        $this->actingAs($admin)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee($incident->reference);

        // No autorizados: otro cliente y otro técnico
        $this->actingAs($otherCustomer)
            ->get(route('incidents.show', $incident))
            ->assertForbidden();

        $this->actingAs($otherTechUser)
            ->get(route('incidents.show', $incident))
            ->assertForbidden();
    }

    public function test_forum_is_closed_when_incident_is_finished(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $technician = $this->createTechnician('Técnico Asignado');
        $incident = $this->createIncident($owner, IncidentStatus::Finished, $technician);

        $this->actingAs($owner)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('El foro está cerrado')
            ->assertDontSee('js-incident-comment-form', false);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('El foro está cerrado')
            ->assertDontSee('js-incident-comment-form', false);
    }

    public function test_assigned_technician_sees_advance_status_action_and_owner_does_not(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $technician = $this->createTechnician('Técnico Asignado');
        $incident = $this->createIncident($owner, IncidentStatus::Assigned, $technician);
        $advanceUrl = route('incidents.advance-status', $incident);

        $this->actingAs($technician->user)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee($advanceUrl, false)
            ->assertSee('Pasar a "En curso"', false);

        $this->actingAs($owner)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertDontSee($advanceUrl, false);
    }

    public function test_admin_sees_compatible_technicians_selector_on_pending_incident(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $available = $this->createTechnician('Técnico Disponible');
        $incident = $this->createIncident($owner, IncidentStatus::Pending);

        $this->actingAs($admin)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('id="assign_technician_id"', false)
            ->assertSee($available->user->name);
    }

    public function test_owner_cannot_cancel_within_minimum_advance(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Customer]);
        $lateIncident = $this->createIncident($owner, IncidentStatus::Pending, null, now()->addHours(24));
        $earlyIncident = $this->createIncident($owner, IncidentStatus::Pending, null, now()->addDays(4));

        $this->actingAs($owner)
            ->get(route('incidents.show', $lateIncident))
            ->assertOk()
            ->assertSee('No es posible cancelar con menos de');

        $this->actingAs($owner)
            ->get(route('incidents.show', $earlyIncident))
            ->assertOk()
            ->assertDontSee('No es posible cancelar con menos de');
    }

}
