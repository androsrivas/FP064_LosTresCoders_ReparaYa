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
use App\Models\User;
use App\Models\Zone;
use Database\Seeders\SpecialitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CommunityCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $managerUser;

    private ManagementCompany $company;

    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SpecialitySeeder::class);

        $this->zone = Zone::create([
            'name' => 'Centro',
        ]);

        [$this->managerUser, $this->company] = $this->createPropertyManagerWithCompany(
            'Fincas Mediterráneo SL',
            'B12345678',
            'mediterraneo@reparaya.test',
        );
    }

    public function test_non_property_manager_cannot_access_communities_crud(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $community = $this->createCommunity($this->company, $this->zone);

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->post(route('communities.store'), [
                '_token' => 'test-token',
                'name' => 'Comunidad Intrusa',
                'address' => 'Calle Falsa 123',
                'zone_id' => $this->zone->id,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->put(route('communities.update', $community), [
                '_token' => 'test-token',
                'name' => 'Comunidad Modificada',
                'address' => 'Calle Falsa 123',
                'zone_id' => $this->zone->id,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession(['_token' => 'test-token'])
            ->delete(route('communities.destroy', $community), [
                '_token' => 'test-token',
            ])
            ->assertForbidden();
    }

    public function test_property_manager_can_create_community(): void
    {
        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->post(route('communities.store'), [
                '_token' => 'test-token',
                'name' => 'Comunidad Residencial Sol',
                'address' => 'Avenida Diagonal 450, Barcelona',
                'zone_id' => $this->zone->id,
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('active_tab', 'comunidades')
            ->assertSessionHas('success', 'Comunidad registrada correctamente.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('communities', [
            'management_company_id' => $this->company->id,
            'zone_id' => $this->zone->id,
            'name' => 'Comunidad Residencial Sol',
            'address' => 'Avenida Diagonal 450, Barcelona',
        ]);
    }

    public function test_create_community_validation_errors_are_stored_in_create_error_bag(): void
    {
        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->post(route('communities.store'), [
                '_token' => 'test-token',
                'name' => 'A',
                'address' => 'C/ 1',
                'zone_id' => 99999,
            ])
            ->assertSessionHasErrorsIn('createCommunity', ['name', 'address', 'zone_id']);

        $this->assertDatabaseCount('communities', 0);
    }

    public function test_update_community_validation_errors_are_stored_in_update_error_bag(): void
    {
        $community = $this->createCommunity($this->company, $this->zone);

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->put(route('communities.update', $community), [
                '_token' => 'test-token',
                'name' => 'A',
                'address' => 'C/ 1',
                'zone_id' => 99999,
            ])
            ->assertSessionHasErrorsIn('updateCommunity', ['name', 'address', 'zone_id']);

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => $community->name,
        ]);
    }

    public function test_property_manager_can_update_own_community(): void
    {
        $newZone = Zone::create(['name' => 'Norte']);
        $community = $this->createCommunity($this->company, $this->zone);

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->put(route('communities.update', $community), [
                '_token' => 'test-token',
                'name' => 'Comunidad Actualizada SL',
                'address' => 'Calle Balmes 120, Barcelona',
                'zone_id' => $newZone->id,
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('active_tab', 'comunidades')
            ->assertSessionHas('success', 'Comunidad actualizada correctamente.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'management_company_id' => $this->company->id,
            'zone_id' => $newZone->id,
            'name' => 'Comunidad Actualizada SL',
            'address' => 'Calle Balmes 120, Barcelona',
        ]);
    }

    public function test_property_manager_cannot_update_another_companys_community(): void
    {
        [, $otherCompany] = $this->createPropertyManagerWithCompany(
            'Administraciones Rambla SL',
            'B87654321',
            'rambla@reparaya.test',
        );
        $otherCommunity = $this->createCommunity($otherCompany, $this->zone, 'Comunidad Ajena');

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->put(route('communities.update', $otherCommunity), [
                '_token' => 'test-token',
                'name' => 'Intento de Robo',
                'address' => 'Calle Nueva 99, Barcelona',
                'zone_id' => $this->zone->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('communities', [
            'id' => $otherCommunity->id,
            'name' => 'Comunidad Ajena',
        ]);
    }

    public function test_property_manager_can_delete_own_community_without_incidents(): void
    {
        $community = $this->createCommunity($this->company, $this->zone);

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->delete(route('communities.destroy', $community), [
                '_token' => 'test-token',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('active_tab', 'comunidades')
            ->assertSessionHas('success', 'Comunidad eliminada correctamente.');

        $this->assertDatabaseMissing('communities', [
            'id' => $community->id,
        ]);
    }

    public function test_property_manager_cannot_delete_another_companys_community(): void
    {
        [, $otherCompany] = $this->createPropertyManagerWithCompany(
            'Gestión Integral Diagonal SL',
            'B23456789',
            'diagonal@reparaya.test',
        );
        $otherCommunity = $this->createCommunity($otherCompany, $this->zone);

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->delete(route('communities.destroy', $otherCommunity), [
                '_token' => 'test-token',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('communities', [
            'id' => $otherCommunity->id,
        ]);
    }

    public function test_community_with_incidents_cannot_be_deleted(): void
    {
        $community = $this->createCommunity($this->company, $this->zone);
        $speciality = Speciality::firstOrFail();

        $incident = new Incident([
            'speciality_id' => $speciality->id,
            'community_id' => $community->id,
            'description' => 'Fuga de agua en el cuarto de contadores.',
            'address' => $community->address,
            'service_date' => '2026-12-20 10:00:00',
            'urgency' => Urgency::Standard,
        ]);
        $incident->reference = 'INC-TEST-' . Str::upper(Str::random(6));
        $incident->client_id = $this->managerUser->id;
        $incident->status = IncidentStatus::Pending;
        $incident->save();

        $this->actingAs($this->managerUser)
            ->withSession(['_token' => 'test-token'])
            ->delete(route('communities.destroy', $community), [
                '_token' => 'test-token',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('active_tab', 'comunidades')
            ->assertSessionHasErrors(['general']);

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
        ]);
    }

    /**
     * @return array{0: User, 1: ManagementCompany}
     */
    private function createPropertyManagerWithCompany(string $name, string $taxId, string $email): array
    {
        $user = User::factory()->create([
            'role' => UserRole::PropertyManager,
        ]);

        $company = ManagementCompany::create([
            'user_id' => $user->id,
            'name' => $name,
            'tax_id' => $taxId,
            'contact_email' => $email,
            'contact_phone' => '931112233',
            'commission_rate' => 10.00,
        ]);

        return [$user, $company];
    }

    private function createCommunity(
        ManagementCompany $company,
        Zone $zone,
        string $name = 'Comunidad Parque Güell',
    ): Community {
        return Community::create([
            'management_company_id' => $company->id,
            'zone_id' => $zone->id,
            'name' => $name,
            'address' => 'Calle Olot 15, Barcelona',
        ]);
    }
}