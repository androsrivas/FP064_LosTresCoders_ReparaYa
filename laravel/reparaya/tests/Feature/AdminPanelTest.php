<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Enums\Urgency;
use App\Enums\UserRole;
use App\Models\Commission;
use App\Models\Community;
use App\Models\Incident;
use App\Models\ManagementCompany;
use App\Models\Speciality;
use App\Models\Technician;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_admin_can_render_unified_panel_with_kpis_and_tab_resolution(): void
    {
        $speciality = $this->createSpeciality();
        $client = User::factory()->create(['role' => UserRole::Customer]);

        $this->createIncident($client, $speciality, IncidentStatus::Pending, Urgency::Urgent);
        $this->createIncident($client, $speciality, IncidentStatus::Finished, Urgency::Standard);

        $this->actingAs($this->admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertViewIs('admin.panel')
            ->assertViewHas('activeTab', 'incidencias')
            ->assertViewHas('kpis', function (array $kpis): bool {
                return $kpis['open_incidents'] === 1
                    && $kpis['urgent_incidents'] === 1;
            });

        $this->actingAs($this->admin)
            ->get(route('admin.home', ['tab' => 'tecnicos']))
            ->assertOk()
            ->assertViewHas('activeTab', 'tecnicos');

        $this->actingAs($this->admin)
            ->get(route('admin.home', ['tab' => 'pestana_inexistente']))
            ->assertOk()
            ->assertViewHas('activeTab', 'incidencias');

        // Tras un CRUD, la pestaña flasheada en sesión se mantiene activa
        $this->actingAs($this->admin)
            ->withSession(['active_tab' => 'zonas'])
            ->get(route('admin.home'))
            ->assertOk()
            ->assertViewHas('activeTab', 'zonas');
    }

    public function test_admin_can_create_soft_delete_and_restore_management_company_with_user(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.companies.store'), [
                'name'            => 'Fincas Mediterráneo S.L.',
                'tax_id'          => 'b12345678',
                'contact_email'   => 'contacto@mediterraneo.test',
                'contact_phone'   => '934001122',
                'commission_rate' => 12.50,
                'password'        => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'gestoras')
            ->assertSessionHasNoErrors();

        $company = ManagementCompany::where('tax_id', 'B12345678')->firstOrFail();
        $managerUser = User::findOrFail($company->user_id);

        $this->assertSame(UserRole::PropertyManager, $managerUser->role);

        // Baja lógica en cascada (gestora + usuario)
        $this->actingAs($this->admin)
            ->delete(route('admin.companies.destroy', $company))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'gestoras')
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($company);
        $this->assertSoftDeleted($managerUser);

        // Restauración en cascada (gestora + usuario)
        $this->actingAs($this->admin)
            ->patch(route('admin.companies.restore', $company))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'gestoras')
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted($company);
        $this->assertNotSoftDeleted($managerUser);
    }

    public function test_updating_management_company_syncs_user_contact_data(): void
    {
        $manager = User::factory()->create([
            'role' => UserRole::PropertyManager,
            'phone' => '600000000',
        ]);
        $company = ManagementCompany::create([
            'user_id' => $manager->id,
            'name' => 'Gestora Antigua S.L.',
            'tax_id' => 'B55554444',
            'contact_email' => $manager->email,
            'contact_phone' => '600000000',
            'commission_rate' => 10.00,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.companies.update', $company), [
                'name' => 'Gestora Renovada S.L.',
                'tax_id' => 'B55554444',
                'contact_email' => 'renovada@reparaya.test',
                'contact_phone' => '611222333',
                'commission_rate' => 12.00,
            ])
            ->assertRedirect(route('admin.home'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $manager->id,
            'name' => 'Gestora Renovada S.L.',
            'email' => 'renovada@reparaya.test',
            'phone' => '611222333',
        ]);

        $this->assertDatabaseHas('management_companies', [
            'id' => $company->id,
            'contact_phone' => '611222333',
        ]);
    }

    public function test_management_company_with_communities_or_commissions_cannot_be_deleted(): void
    {
        $manager = User::factory()->create(['role' => UserRole::PropertyManager]);
        $company = ManagementCompany::create([
            'user_id'         => $manager->id,
            'name'            => 'Gestora Protegida S.A.',
            'tax_id'          => 'A87654321',
            'contact_email'   => 'info@protegida.test',
            'commission_rate' => 10.00,
        ]);

        $zone = Zone::create(['name' => 'Eixample']);
        $community = Community::create([
            'management_company_id' => $company->id,
            'zone_id'               => $zone->id,
            'name'                  => 'Comunidad Aragón 210',
            'address'               => 'Carrer d\'Aragó 210, Barcelona',
            'cadastral_ref'         => '1234567DF3813S0001WX',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.companies.destroy', $company))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHasErrors('general');

        $this->assertNotSoftDeleted($company);

        // También se bloquea el borrado de una zona con comunidades asignadas
        $this->actingAs($this->admin)
            ->delete(route('admin.zones.destroy', $zone))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHasErrors('general');

        // Y el panel muestra ese error al administrador
        $this->actingAs($this->admin)
            ->followingRedirects()
            ->delete(route('admin.zones.destroy', $zone))
            ->assertOk()
            ->assertSee('No se puede eliminar la zona porque tiene comunidades asignadas.');

        $this->assertDatabaseHas('zones', ['id' => $zone->id]);
        $this->assertDatabaseHas('communities', ['id' => $community->id]);
    }

    public function test_admin_can_crud_zones_and_communities(): void
    {
        $manager = User::factory()->create(['role' => UserRole::PropertyManager]);
        $company = ManagementCompany::create([
            'user_id'         => $manager->id,
            'name'            => 'Gestora Norte',
            'tax_id'          => 'B11223344',
            'contact_email'   => 'norte@gestora.test',
            'commission_rate' => 15.00,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.zones.store'), ['name' => 'Gràcia'])
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'zonas')
            ->assertSessionHasNoErrors();

        $zone = Zone::where('name', 'Gràcia')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.communities.store'), [
                'management_company_id' => $company->id,
                'zone_id'               => $zone->id,
                'name'                  => 'Comunidad Verdi 45',
                'address'               => 'Carrer de Verdi 45, Barcelona',
                'cadastral_ref'         => '9876543DF3897N0001AB',
            ])
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'comunidades')
            ->assertSessionHasNoErrors();

        $community = Community::where('name', 'Comunidad Verdi 45')->firstOrFail();

        // Si no tiene incidencias asociadas, se puede eliminar comunidad y después su zona
        $this->actingAs($this->admin)
            ->delete(route('admin.communities.destroy', $community))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->delete(route('admin.zones.destroy', $zone))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('communities', ['id' => $community->id]);
        $this->assertDatabaseMissing('zones', ['id' => $zone->id]);
    }

    public function test_admin_cannot_assign_community_to_soft_deleted_management_company(): void
    {
        $manager = User::factory()->create(['role' => UserRole::PropertyManager]);
        $company = ManagementCompany::create([
            'user_id' => $manager->id,
            'name' => 'Gestora de Baja S.L.',
            'tax_id' => 'B99887766',
            'contact_email' => 'baja@gestora.test',
            'commission_rate' => 10.00,
        ]);
        $company->delete();

        $zone = Zone::create(['name' => 'Sants']);

        $this->actingAs($this->admin)
            ->post(route('admin.communities.store'), [
                'management_company_id' => $company->id,
                'zone_id' => $zone->id,
                'name' => 'Comunidad Sants 12',
                'address' => 'Carrer de Sants 12, Barcelona',
                'cadastral_ref' => '1111111DF2811S0001AA',
            ])
            ->assertSessionHasErrors('management_company_id');

        $this->assertDatabaseCount('communities', 0);
    }

    public function test_admin_can_soft_delete_and_restore_technician_with_user(): void
    {
        $speciality = $this->createSpeciality();
        $techUser = User::factory()->create(['role' => UserRole::Technician]);

        $technician = Technician::create([
            'user_id'       => $techUser->id,
            'speciality_id' => $speciality->id,
            'full_name'     => 'Javier Navarro',
            'is_available'  => true,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.technicians.destroy', $technician))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'tecnicos')
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($technician);
        $this->assertSoftDeleted($techUser);

        $this->actingAs($this->admin)
            ->patch(route('admin.technicians.restore', $technician))
            ->assertRedirect(route('admin.home'))
            ->assertSessionHas('active_tab', 'tecnicos')
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted($technician);
        $this->assertNotSoftDeleted($techUser);
    }

    public function test_admin_can_register_incident_for_customer_from_panel_modal(): void
    {
        $speciality = $this->createSpeciality();
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        // El modal del panel debe enviar el NOMBRE de ruta, no la URL
        $this->actingAs($this->admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('name="redirect_to" value="admin.home"', false);

        $this->actingAs($this->admin)
            ->post(route('incidents.store'), [
                'client_id' => $customer->id,
                'speciality_id' => $speciality->id,
                'description' => 'Fuga de agua en la cocina del cliente.',
                'urgency' => Urgency::Standard->value,
                'service_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
                'address' => 'Carrer Balmes 50, Barcelona',
                'redirect_to' => 'admin.home',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.home'));

        $this->assertDatabaseHas('incidents', [
            'client_id' => $customer->id,
            'speciality_id' => $speciality->id,
        ]);
    }

    public function test_admin_must_register_incident_for_an_active_customer_or_property_manager(): void
    {
        $speciality = $this->createSpeciality();
        $technicianUser = User::factory()->create(['role' => UserRole::Technician]);

        $payload = [
            'speciality_id' => $speciality->id,
            'description' => 'Fuga de agua en la cocina del cliente.',
            'urgency' => Urgency::Standard->value,
            'service_date' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'address' => 'Carrer Balmes 50, Barcelona',
            'redirect_to' => 'admin.home',
        ];

        // Sin cliente: no puede registrarse a nombre del propio admin
        $this->actingAs($this->admin)
            ->post(route('incidents.store'), $payload)
            ->assertSessionHasErrors('client_id');

        // Un técnico (o un admin) no es un cliente válido
        $this->actingAs($this->admin)
            ->post(route('incidents.store'), $payload + ['client_id' => $technicianUser->id])
            ->assertSessionHasErrors('client_id');

        $this->assertDatabaseCount('incidents', 0);
    }

    private function createSpeciality(): Speciality
    {
        return Speciality::create([
            'name'             => 'Fontanería ' . Str::random(4),
            'description'      => 'Reparaciones hidráulicas.',
            'responsibilities' => 'Tuberías y grifería.',
            'base_salary'      => 1600.00,
            'base_price'       => 60.00,
        ]);
    }

    private function createIncident(
        User $client,
        Speciality $speciality,
        IncidentStatus $status,
        Urgency $urgency
    ): Incident {
        $incident = new Incident([
            'speciality_id' => $speciality->id,
            'description'   => 'Incidencia de prueba panel admin.',
            'address'       => 'Calle Balmes 50, Barcelona',
            'service_date'  => '2026-12-22 11:00:00',
            'urgency'       => $urgency,
        ]);

        $incident->reference = 'INC-PNL-' . Str::upper(Str::random(6));
        $incident->client_id = $client->id;
        $incident->status = $status;
        $incident->save();

        return $incident;
    }
}