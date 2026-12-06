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

final class TechnicianAgendaAndStatusTest extends TestCase
{
    use RefreshDatabase;

    private Speciality $speciality;

    private User $techUser;

    private Technician $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SpecialitySeeder::class);
        $this->speciality = Speciality::firstOrFail();

        [$this->techUser, $this->technician] = $this->createTechnicianUser(
            $this->speciality,
            'Carlos Fontanero',
        );
    }

    public function test_non_technician_cannot_access_technician_agenda(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($customer)
            ->get(route('technician.home'))
            ->assertForbidden();
    }

    public function test_technician_sees_only_own_incidents_grouped_in_agenda(): void
    {
        [, $otherTechnician] = $this->createTechnicianUser($this->speciality, 'Otro Técnico');

        $assigned = $this->createIncident([
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Assigned,
            'service_date' => now()->addHours(2),
        ]);

        $inProgress = $this->createIncident([
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::InProgress,
            'service_date' => now()->addDay(),
        ]);

        $finished = $this->createIncident([
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Finished,
            'service_date' => now()->subDay(),
            'finished_at' => now()->subHours(20),
        ]);

        $otherTechIncident = $this->createIncident([
            'technician_id' => $otherTechnician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $response = $this->actingAs($this->techUser)
            ->get(route('technician.home'))
            ->assertOk()
            ->assertViewIs('technician.agenda');

        $activeIncidents = $response->viewData('activeIncidents');
        $completedIncidents = $response->viewData('completedIncidents');
        $stats = $response->viewData('stats');

        $this->assertEqualsCanonicalizing(
            [$assigned->id, $inProgress->id],
            $activeIncidents->pluck('id')->all(),
        );
        $this->assertFalse($activeIncidents->contains('id', $otherTechIncident->id));

        $this->assertEquals([$finished->id], $completedIncidents->pluck('id')->all());

        $this->assertSame([
            'pending' => 0,
            'assigned' => 1,
            'in_progress' => 1,
            'today' => 1,
            'finished' => 1,
        ], $stats);
    }

    public function test_technician_can_advance_assigned_to_in_progress_and_then_finished(): void
    {
        $incident = $this->createIncident([
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        // Paso 1: Asignada -> En curso
        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('incidents.advance-status', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::InProgress->value,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::InProgress->value,
            'finished_at' => null,
        ]);

        // Paso 2: En curso -> Finalizada
        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('incidents.advance-status', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $incident->refresh();
        $this->assertSame(IncidentStatus::Finished, $incident->status);
        $this->assertNotNull($incident->finished_at);
        $this->assertDatabaseCount('commissions', 0);

        $this->assertDatabaseHas('incident_status_logs', [
            'incident_id' => $incident->id,
            'user_id' => $this->techUser->id,
            'previous_status' => IncidentStatus::InProgress->value,
            'new_status' => IncidentStatus::Finished->value,
        ]);
    }

    public function test_technician_cannot_skip_directly_from_assigned_to_finished(): void
    {
        $incident = $this->createIncident([
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('incidents.advance-status', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('incidents', [
            'id' => $incident->id,
            'status' => IncidentStatus::Assigned->value,
        ]);
    }

    public function test_technician_cannot_advance_status_of_another_technicians_incident(): void
    {
        [, $otherTechnician] = $this->createTechnicianUser($this->speciality, 'Técnico Ajeno');
        $incident = $this->createIncident([
            'technician_id' => $otherTechnician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('incidents.advance-status', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::InProgress->value,
            ])
            ->assertForbidden();
    }

    public function test_finishing_community_incident_automatically_records_commission(): void
    {
        $this->speciality->update(['base_price' => 120.00]);

        $manager = User::factory()->create(['role' => UserRole::PropertyManager]);
        $company = ManagementCompany::create([
            'user_id' => $manager->id,
            'name' => 'Gestora Eixample SL',
            'tax_id' => 'B99887766',
            'contact_email' => 'eixample@reparaya.test',
            'contact_phone' => '931234567',
            'commission_rate' => 15.00,
        ]);
        $zone = Zone::create(['name' => 'Eixample']);
        $community = Community::create([
            'management_company_id' => $company->id,
            'zone_id' => $zone->id,
            'name' => 'Comunidad Mallorca 210',
            'address' => 'Carrer de Mallorca 210, Barcelona',
        ]);

        $incident = $this->createIncident([
            'client_id' => $manager->id,
            'community_id' => $community->id,
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::InProgress,
        ]);

        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->patch(route('incidents.advance-status', $incident), [
                '_token' => 'test-token',
                'status' => IncidentStatus::Finished->value,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 15% de 120.00 € = 18.00 €
        $this->assertDatabaseHas('commissions', [
            'incident_id' => $incident->id,
            'management_company_id' => $company->id,
            'base_price' => 120.00,
            'commission_rate' => 15.00,
            'amount' => 18.00,
        ]);
    }

    /**
     * @return array{0: User, 1: Technician}
     */
    private function createTechnicianUser(Speciality $speciality, string $fullName): array
    {
        $user = User::factory()->create([
            'name' => $fullName,
            'role' => UserRole::Technician,
        ]);

        $technician = Technician::create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'speciality_id' => $speciality->id,
            'is_available' => true,
        ]);

        return [$user, $technician];
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createIncident(array $overrides = []): Incident
    {
        $client = $overrides['client_id'] ?? User::factory()->create(['role' => UserRole::Customer])->id;

        $incident = new Incident([
            'speciality_id' => $overrides['speciality_id'] ?? $this->speciality->id,
            'community_id' => $overrides['community_id'] ?? null,
            'description' => $overrides['description'] ?? 'Avería de prueba en instalación.',
            'address' => $overrides['address'] ?? 'Calle Aragó 100, Barcelona',
            'service_date' => $overrides['service_date'] ?? now()->addDays(3),
            'urgency' => $overrides['urgency'] ?? Urgency::Standard,
        ]);

        $incident->reference = 'REP-TEST-' . Str::upper(Str::random(6));
        $incident->client_id = $client;
        $incident->technician_id = $overrides['technician_id'] ?? null;
        $incident->status = $overrides['status'] ?? IncidentStatus::Pending;
        $incident->finished_at = $overrides['finished_at'] ?? null;
        $incident->save();

        return $incident;
    }
}