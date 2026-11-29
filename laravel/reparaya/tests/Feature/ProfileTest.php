<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ManagementCompany;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_profile_page(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Customer,
            'name' => 'Laura Gómez',
            'phone' => '600111222',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Laura Gómez');
    }

    public function test_customer_updating_profile_updates_users_phone(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Customer,
            'name' => 'Carlos Ruiz',
            'email' => 'carlos@reparaya.test',
            'phone' => '600000111',
        ]);

        $this->actingAs($user)
            ->withSession(['_token' => 'test-token'])
            ->put(route('profile.update'), [
                '_token' => 'test-token',
                'name' => 'Carlos Ruiz López',
                'email' => 'carlos@reparaya.test',
                'phone' => '699888777',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success', 'Perfil actualizado.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Carlos Ruiz López',
            'phone' => '699888777',
        ]);
    }

    public function test_property_manager_updating_profile_updates_company_contact_phone_and_keeps_users_phone_unchanged(): void
    {
        $managerUser = User::factory()->create([
            'role' => UserRole::PropertyManager,
            'name' => 'Ana Gestora',
            'email' => 'ana.gestora@reparaya.test',
            'phone' => '611222333',
        ]);

        $company = ManagementCompany::create([
            'user_id' => $managerUser->id,
            'name' => 'Fincas Mediterráneo SL',
            'tax_id' => 'B12345678',
            'contact_email' => 'mediterraneo@reparaya.test',
            'contact_phone' => '931112233',
            'commission_rate' => 10.00,
        ]);

        $this->actingAs($managerUser)
            ->withSession(['_token' => 'test-token'])
            ->put(route('profile.update'), [
                '_token' => 'test-token',
                'name' => 'Ana Gestora Actualizada',
                'email' => 'ana.gestora@reparaya.test',
                'phone' => '934445566',
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success', 'Perfil actualizado.')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('management_companies', [
            'id' => $company->id,
            'contact_phone' => '934445566',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $managerUser->id,
            'name' => 'Ana Gestora Actualizada',
            'phone' => '611222333',
        ]);
    }

    public function test_create_community_validation_failure_does_not_overwrite_profile_name_input(): void
    {
        $zone = Zone::create(['name' => 'Centro']);

        $managerUser = User::factory()->create([
            'role' => UserRole::PropertyManager,
            'name' => 'Marta Soler',
        ]);

        ManagementCompany::create([
            'user_id' => $managerUser->id,
            'name' => 'Fincas Eixample SL',
            'tax_id' => 'B99887766',
            'contact_email' => 'eixample@reparaya.test',
            'contact_phone' => '932223344',
            'commission_rate' => 10.00,
        ]);

        $this->actingAs($managerUser)
            ->withSession(['_token' => 'test-token'])
            ->from(route('profile.show'))
            ->post(route('communities.store'), [
                '_token' => 'test-token',
                'name' => 'Comunidad Fallida',
                'address' => 'C/ 1',
                'zone_id' => 99999,
            ])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrorsIn('createCommunity');

        $this->actingAs($managerUser)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('value="Marta Soler"', false);
    }
}