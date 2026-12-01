<?php

namespace Tests\Feature\Platform;

use App\Models\Business;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Garantias do núcleo: empresa do sistema que falha fechado, campos protegidos, instalação pelo comando
 * e a migração que remove a barbearia sem perder dados.
 */
class PlatformIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function usesDefaultBusiness(): bool
    {
        return false;
    }

    public function test_without_company_data_is_invisible_and_nothing_is_created()
    {
        $this->assertNull(Company::id());
        $this->assertSame(0, Service::count());

        $this->expectException(\LogicException::class);
        Service::create(['name' => 'Órfão', 'price' => 1]);
    }

    public function test_the_only_company_is_the_system_company_and_another_needs_company_slug()
    {
        $company = Business::factory()->create(['slug' => 'sol']);
        $this->assertSame($company->id, Company::id());

        Business::factory()->create(['slug' => 'antiga']);
        Company::forget();
        $this->assertNull(Company::id()); // duas empresas e nenhuma escolhida: falha fechado

        config(['app.company_slug' => 'sol']);
        Company::forget();
        $this->assertSame($company->id, Company::id());
    }

    public function test_company_is_read_again_on_each_request()
    {
        $company = Business::factory()->create(['name' => 'Antes']);
        $admin = User::factory()->create(['role' => 'admin', 'business_id' => $company->id]);
        $this->assertSame('Antes', Company::business()->name);

        DB::table('businesses')->where('id', $company->id)->update(['name' => 'Depois']);
        $this->actingAs($admin)->get(route('admin.services.index'))->assertOk()->assertSee('Depois');
    }

    public function test_profile_form_cannot_change_role_business_or_status()
    {
        $company = Business::factory()->create(['slug' => 'sol']);
        $other = Business::factory()->create();
        $this->useCompany($company);
        $admin = User::factory()->create(['role' => 'admin', 'business_id' => $company->id, 'email' => 'admin@teste.local']);

        $this->actingAs($admin)->patch(route('profile.update'), [
            'name' => 'Novo Nome', 'email' => 'admin@teste.local',
            'role' => 'customer', 'business_id' => $other->id, 'status' => 'inactive',
        ])->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('Novo Nome', $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertSame($company->id, $admin->business_id);
        $this->assertSame('active', $admin->status);
    }

    public function test_company_from_the_command_is_ready_to_operate()
    {
        $this->artisan('company:create', ['name' => 'Sol Novo', 'email' => 'novo@teste.local', '--password' => 'Senha12345'])->assertSuccessful();
        $company = Business::where('slug', 'sol-novo')->sole();

        $this->assertSame($company->id, Company::id());
        $this->assertSame('1,2,3,4,5,6', Setting::getVal('workdays'));
        $admin = User::where('email', 'novo@teste.local')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame($company->id, $admin->business_id);

        $this->post('/login', ['email' => 'novo@teste.local', 'password' => 'Senha12345'])->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk()->assertSee('Sol Novo');
    }

    public function test_barbershop_tables_and_columns_are_gone()
    {
        foreach (['appointments', 'attendances', 'commissions', 'cash_registers', 'cash_movements', 'barber_weekly_blocks',
            'blocked_times', 'barber_service_commissions', 'business_hours', 'business_hour_templates'] as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertFalse(Schema::hasColumn('users', 'commission_value'));
        $this->assertFalse(Schema::hasColumn('services', 'duration_minutes'));
        $this->assertFalse(Schema::hasColumn('businesses', 'type'));
    }

    public function test_barbershop_removal_refuses_to_run_while_a_barbershop_exists()
    {
        $migration = require database_path('migrations/2026_11_07_000100_remove_barbershop_schema.php');
        $migration->down(); // volta ao esquema de antes, com o tipo de empresa
        DB::table('businesses')->insert(['name' => 'Cortexa', 'slug' => 'cortexa', 'type' => 'barbershop', 'created_at' => now(), 'updated_at' => now()]);

        try {
            $migration->up();
            $this->fail('A migração deveria recusar rodar com barbearia no banco.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cortexa', $e->getMessage());
        }

        // Nada foi alterado
        $this->assertTrue(Schema::hasTable('appointments'));
        $this->assertTrue(Schema::hasColumn('businesses', 'type'));

        DB::table('businesses')->where('slug', 'cortexa')->delete();
        $migration->up();
        $this->assertFalse(Schema::hasTable('appointments'));
    }

    public function test_schema_guard_blocks_migrating_over_the_old_schema()
    {
        $this->artisan('schema:guard')->assertSuccessful();

        DB::statement('create table barbershops (id integer primary key)');
        DB::statement('alter table businesses rename to businesses_tmp');
        $this->artisan('schema:guard')->assertFailed();
    }
}
