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
}