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

final class IncidentCommentsTest extends TestCase
{
    use RefreshDatabase;

    private Speciality $speciality;

    private User $client;

    private User $techUser;

    private Technician $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SpecialitySeeder::class);
        $this->speciality = Speciality::firstOrFail();

        $this->client = User::factory()->create([
            'name' => 'Laura Cliente',
            'role' => UserRole::Customer,
        ]);

        $this->techUser = User::factory()->create([
            'name' => 'Javier Técnico',
            'role' => UserRole::Technician,
        ]);

        $this->technician = Technician::create([
            'user_id' => $this->techUser->id,
            'full_name' => 'Javier Técnico',
            'speciality_id' => $this->speciality->id,
            'is_available' => true,
        ]);
    }

    public function test_authorized_participants_can_post_comments_via_json(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Central',
            'role' => UserRole::Admin,
        ]);

        $incident = $this->createIncident([
            'client_id' => $this->client->id,
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        // 1. Cliente propietario
        $this->actingAs($this->client)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'El timbre del portal falla por las tardes.',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Mensaje enviado.')
            ->assertJsonPath('comment.body', 'El timbre del portal falla por las tardes.')
            ->assertJsonPath('comment.author', 'Laura Cliente');

        // 2. Técnico asignado
        $this->actingAs($this->techUser)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'De acuerdo, llevaré repuesto mañana a las 10:00.',
            ])
            ->assertCreated()
            ->assertJsonPath('comment.author', 'Javier Técnico');

        // 3. Administrador
        $this->actingAs($admin)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'Confirmada la visita con el técnico.',
            ])
            ->assertCreated()
            ->assertJsonPath('comment.author', 'Admin Central');

        $this->assertDatabaseCount('incident_comments', 3);
    }

    public function test_property_manager_owner_can_comment_but_non_owner_cannot(): void
    {
        $ownerManager = User::factory()->create([
            'name' => 'Gestora Propietaria',
            'role' => UserRole::PropertyManager,
        ]);
        $otherManager = User::factory()->create([
            'name' => 'Otra Gestora',
            'role' => UserRole::PropertyManager,
        ]);

        $company = ManagementCompany::create([
            'user_id' => $ownerManager->id,
            'name' => 'Fincas Norte SL',
            'tax_id' => 'B11223344',
            'contact_email' => 'norte@reparaya.test',
            'contact_phone' => '931002030',
            'commission_rate' => 12.00,
        ]);
        $zone = Zone::create(['name' => 'Norte']);
        $community = Community::create([
            'management_company_id' => $company->id,
            'zone_id' => $zone->id,
            'name' => 'Comunidad Meridiana 50',
            'address' => 'Avinguda Meridiana 50, Barcelona',
        ]);

        $incident = $this->createIncident([
            'client_id' => $ownerManager->id,
            'community_id' => $community->id,
            'status' => IncidentStatus::Pending,
        ]);

        // Gestora creadora -> permitido
        $this->actingAs($ownerManager)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'El conserje abrirá el cuarto técnico.',
            ])
            ->assertCreated()
            ->assertJsonPath('comment.body', 'El conserje abrirá el cuarto técnico.');

        // Otra gestora ajena -> prohibido
        $this->actingAs($otherManager)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'No soy la creadora de esta incidencia.',
            ])
            ->assertForbidden();
    }

    public function test_unrelated_users_cannot_comment_on_incident(): void
    {
        $strangerCustomer = User::factory()->create(['role' => UserRole::Customer]);

        $otherTechUser = User::factory()->create(['role' => UserRole::Technician]);
        Technician::create([
            'user_id' => $otherTechUser->id,
            'full_name' => 'Técnico No Asignado',
            'speciality_id' => $this->speciality->id,
            'is_available' => true,
        ]);

        $incident = $this->createIncident([
            'client_id' => $this->client->id,
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Assigned,
        ]);

        $this->actingAs($strangerCustomer)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'Intento de acceso ajeno.',
            ])
            ->assertForbidden();

        $this->actingAs($otherTechUser)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => 'No estoy asignado a esta incidencia.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('incident_comments', 0);
    }

    public function test_cannot_comment_on_finished_or_cancelled_incident(): void
    {
        $finishedIncident = $this->createIncident([
            'client_id' => $this->client->id,
            'technician_id' => $this->technician->id,
            'status' => IncidentStatus::Finished,
            'finished_at' => now(),
        ]);

        $cancelledIncident = $this->createIncident([
            'client_id' => $this->client->id,
            'status' => IncidentStatus::Cancelled,
        ]);

        $this->actingAs($this->client)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $finishedIncident), [
                '_token' => 'test-token',
                'body' => 'Mensaje tras finalizar.',
            ])
            ->assertForbidden();

        $this->actingAs($this->client)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $cancelledIncident), [
                '_token' => 'test-token',
                'body' => 'Mensaje tras cancelar.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('incident_comments', 0);
    }

    public function test_comment_body_is_validated(): void
    {
        $incident = $this->createIncident([
            'client_id' => $this->client->id,
            'status' => IncidentStatus::Pending,
        ]);

        $this->actingAs($this->client)
            ->withSession(['_token' => 'test-token'])
            ->postJson(route('incidents.comments.store', $incident), [
                '_token' => 'test-token',
                'body' => '   ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createIncident(array $overrides = []): Incident
    {
        $incident = new Incident([
            'speciality_id' => $overrides['speciality_id'] ?? $this->speciality->id,
            'community_id' => $overrides['community_id'] ?? null,
            'description' => $overrides['description'] ?? 'Incidencia para prueba de comentarios.',
            'address' => $overrides['address'] ?? 'Calle Valencia 250, Barcelona',
            'service_date' => $overrides['service_date'] ?? now()->addDays(4),
            'urgency' => $overrides['urgency'] ?? Urgency::Standard,
        ]);

        $incident->reference = 'REP-COM-' . Str::upper(Str::random(6));
        $incident->client_id = $overrides['client_id'] ?? $this->client->id;
        $incident->technician_id = $overrides['technician_id'] ?? null;
        $incident->status = $overrides['status'] ?? IncidentStatus::Pending;
        $incident->finished_at = $overrides['finished_at'] ?? null;
        $incident->save();

        return $incident;
    }
}