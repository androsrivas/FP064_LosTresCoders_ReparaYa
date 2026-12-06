<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Incident;
use App\Models\ManagementCompany;
use App\Models\Speciality;
use App\Models\Technician;
use App\Models\User;
use App\Models\Zone;
use Database\Seeders\SpecialitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminIncidentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Speciality $speciality;

    private Speciality $otherSpeciality;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SpecialitySeeder::class);

        $specialities = Speciality::take(2)->get();
        $this->speciality = $specialities[0];
        $this->otherSpeciality = $specialities[1];

        $this->admin = User::factory()->create([
            'name' => 'Administrador General',
            'role' => UserRole::Admin,
        ]);
    }

    public function test_non_admin_cannot_access_admin_incident_endpoints(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $technician = $this->createTechnician($this->speciality, 'Técnico Válido');
        $incident = $this->createIncident();

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.assign-technician', $incident), [
                '_token' => 'test-token',
                'technician_id' => $technician->id,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'address' => 'Calle Nueva 123',
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.cancel', $incident), [
                '_token' => 'test-token',
                'reason' => 'Intento no autorizado.',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_assign_compatible_and_available_technician(): void
    {
        $technician = $this->createTechnician($this->speciality, 'Marta Electricista', true);
        $incident = $this->createIncident(['status' => IncidentStatus::Pending]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.assign-technician', $incident), [
                '_token' => 'test-token',
                'technician_id' => $technician->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'technician_id' => $technician->id,
            'status' => IncidentStatus::Assigned->value,
        ]);

        $this->assertDatabaseHas('incident_status_logs', [
            'incident_id' => $incident->id,
            'user_id' => $this->admin->id,
            'previous_status' => IncidentStatus::Pending->value,
            'new_status' => IncidentStatus::Assigned->value,
        ]);
    }

    public function test_admin_cannot_assign_incompatible_or_unavailable_technician(): void
    {
        $wrongSpecialityTech = $this->createTechnician($this->otherSpeciality, 'Técnico Otra Especialidad', true);
        $unavailableTech = $this->createTechnician($this->speciality, 'Técnico De Baja', false);
        $incident = $this->createIncident(['status' => IncidentStatus::Pending]);

        // Especialidad distinta
        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.assign-technician', $incident), [
                '_token' => 'test-token',
                'technician_id' => $wrongSpecialityTech->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        // Técnico no disponible
        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.assign-technician', $incident), [
                '_token' => 'test-token',
                'technician_id' => $unavailableTech->id,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'technician_id' => null,
            'status' => IncidentStatus::Pending->value,
        ]);
    }

    public function test_admin_cannot_set_incident_status_to_in_progress(): void
    {
        $technician = $this->createTechnician($this->speciality, 'Técnico Asignado', true);
        $incident = $this->createIncident([
            'technician_id' => $technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::InProgress->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::Assigned->value,
        ]);
    }

    public function test_admin_can_update_incident_and_mark_as_finished_with_commission(): void
    {
        $this->speciality->update(['base_price' => 200.00]);

        $manager = User::factory()->create(['role' => UserRole::PropertyManager]);
        $company = ManagementCompany::create([
            'user_id' => $manager->id,
            'name' => 'Administraciones Gràcia SL',
            'tax_id' => 'B55443322',
            'contact_email' => 'gracia@reparaya.test',
            'contact_phone' => '932223344',
            'commission_rate' => 10.00,
        ]);
        $zone = Zone::create(['name' => 'Gràcia']);
        $community = Community::create([
            'management_company_id' => $company->id,
            'zone_id' => $zone->id,
            'name' => 'Comunidad Torrent de l’Olla 80',
            'address' => 'Carrer del Torrent de l’Olla 80, Barcelona',
        ]);

        $technician = $this->createTechnician($this->speciality, 'Técnico Finalizador', true);
        $incident = $this->createIncident([
            'client_id' => $manager->id,
            'community_id' => $community->id,
            'technician_id' => $technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'urgency' => Urgency::Urgent->value,
                'status' => IncidentStatus::Finished->value,
                'note' => 'Cerrada administrativamente tras confirmar ejecución.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $incident->refresh();
        $this->assertSame(Urgency::Urgent, $incident->urgency);
        $this->assertSame(IncidentStatus::Finished, $incident->status);
        $this->assertNotNull($incident->finished_at);

        // 10% de 200.00 € = 20.00 €
        $this->assertDatabaseHas('commissions', [
            'incident_id' => $incident->id,
            'management_company_id' => $company->id,
            'base_price' => 200.00,
            'commission_rate' => 10.00,
            'amount' => 20.00,
        ]);
    }

    public function test_admin_cannot_mark_incident_as_finished_without_technician(): void
    {
        $incident = $this->createIncident([
            'technician_id' => null,
            'status' => IncidentStatus::Pending,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::Pending->value,
            'finished_at' => null,
        ]);
    }

    public function test_admin_can_cancel_pending_or_assigned_incident_with_reason(): void
    {
        $incident = $this->createIncident(['status' => IncidentStatus::Pending]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.cancel', $incident), [
                '_token' => 'test-token',
                'reason' => 'Duplicada por error del cliente.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::Cancelled->value,
        ]);

        $this->assertDatabaseHas('incident_status_logs', [
            'incident_id' => $incident->id,
            'user_id' => $this->admin->id,
            'previous_status' => IncidentStatus::Pending->value,
            'new_status' => IncidentStatus::Cancelled->value,
            'note' => 'Duplicada por error del cliente.',
        ]);
    }

    private function createTechnician(
        Speciality $speciality,
        string $fullName,
        bool $isAvailable = true,
    ): Technician {
        $user = User::factory()->create([
            'name' => $fullName,
            'role' => UserRole::Technician,
        ]);

        return Technician::create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'speciality_id' => $speciality->id,
            'is_available' => $isAvailable,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createIncident(array $overrides = []): Incident
    {
        $clientId = $overrides['client_id'] ?? User::factory()->create(['role' => UserRole::Customer])->id;

        $incident = new Incident([
            'speciality_id' => $overrides['speciality_id'] ?? $this->speciality->id,
            'community_id' => $overrides['community_id'] ?? null,
            'description' => $overrides['description'] ?? 'Incidencia de prueba administración.',
            'address' => $overrides['address'] ?? 'Gran Via de les Corts Catalanes 500, Barcelona',
            'service_date' => $overrides['service_date'] ?? now()->addDays(5),
            'urgency' => $overrides['urgency'] ?? Urgency::Standard,
        ]);

        $incident->reference = 'REP-ADM-' . Str::upper(Str::random(6));
        $incident->client_id = $clientId;
        $incident->technician_id = $overrides['technician_id'] ?? null;
        $incident->status = $overrides['status'] ?? IncidentStatus::Pending;
        $incident->finished_at = $overrides['finished_at'] ?? null;
        $incident->save();

        return $incident;
    }

    public function test_admin_cannot_mark_pending_incident_directly_as_finished(): void
    {
        $technician = $this->createTechnician($this->speciality, 'Técnico Válido', true);
        $incident = $this->createIncident([
            'technician_id' => null,
            'status' => IncidentStatus::Pending,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'technician_id' => $technician->id,
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'technician_id' => null,
            'status' => IncidentStatus::Pending->value,
            'finished_at' => null,
        ]);

        $this->assertDatabaseMissing('commissions', [
            'incident_id' => $incident->id,
        ]);
    }

    public function test_admin_cannot_mark_incident_as_finished_with_incompatible_or_unavailable_technician(): void
    {
        $validTechnician = $this->createTechnician($this->speciality, 'Técnico Inicial', true);
        $wrongSpecialityTech = $this->createTechnician($this->otherSpeciality, 'Técnico Otra Especialidad', true);
        $unavailableTech = $this->createTechnician($this->speciality, 'Técnico No Disponible', false);

        $incident = $this->createIncident([
            'technician_id' => $validTechnician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        // Especialidad distinta al finalizar
        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'technician_id' => $wrongSpecialityTech->id,
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        // Técnico no disponible al finalizar
        $this->actingAs($this->admin)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('admin.incidents.update', $incident), [
                '_token' => 'test-token',
                'technician_id' => $unavailableTech->id,
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'technician_id' => $validTechnician->id,
            'status' => IncidentStatus::Assigned->value,
            'finished_at' => null,
        ]);

        $this->assertDatabaseMissing('commissions', [
            'incident_id' => $incident->id,
        ]);
    }
}