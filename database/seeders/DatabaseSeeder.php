<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\Setting;
use App\Models\User;
use App\Support\Address;
use App\Support\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dados de desenvolvimento: uma empresa de energia solar de exemplo ("Sol Nobre Energia").
 * Em produção não há seed: a empresa é criada com php artisan company:create.
 *
 * Acessos (senha "password"): admin@solnobre.com; instaladores carlos@ e marina@solnobre.com;
 * cliente pelo telefone (11) 99999-0002.
 *
 * Vitrine com solicitações e visitas em todas as situações (instalador Carlos):
 *   php artisan db:seed --class=ShowcaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'development', 'testing')) {
            return;
        }

        $admin = User::where('email', 'admin@solnobre.com')->first() ?? User::forceCreate([
            'name' => 'Admin Sol Nobre', 'email' => 'admin@solnobre.com', 'password' => Hash::make('password'),
            'role' => 'admin', 'status' => 'active',
        ]);
        $business = Business::firstOrCreate(['slug' => 'solnobre'], ['owner_id' => $admin->id, 'name' => 'Sol Nobre Energia']);
        $admin->forceFill(['business_id' => $business->id])->save();
        Company::forget();

        if ($business->id !== Company::id()) {
            $this->command?->warn('Há outras empresas no banco: defina COMPANY_SLUG=solnobre para usar a de exemplo.');

            return;
        }

        Setting::firstOrCreate(['key' => 'workdays'], ['value' => '1,2,3,4,5,6', 'type' => 'string']);

        Service::firstOrCreate(['name' => 'Instalação de painéis solares'], [
            'description' => 'Instalação completa do sistema fotovoltaico.', 'price' => 0, 'duration_days' => 2,
        ]);
        Service::firstOrCreate(['name' => 'Vistoria técnica'], [
            'description' => 'Avaliação do telhado e da instalação elétrica.', 'price' => 0, 'duration_days' => null,
        ]);
        Service::firstOrCreate(['name' => 'Manutenção preventiva'], [
            'description' => 'Limpeza e verificação dos painéis e do inversor.', 'price' => 0, 'duration_days' => null,
        ]);

        foreach ([['São Paulo', 'SP'], ['Guarulhos', 'SP'], ['Osasco', 'SP']] as [$city, $state]) {
            ServiceArea::firstOrCreate(['state' => $state, 'city_key' => Address::cityKey($city)], ['city' => $city]);
        }

        $this->staff($business, ['name' => 'Carlos Instalador', 'email' => 'carlos@solnobre.com', 'job_title' => 'Instalador']);
        $this->staff($business, ['name' => 'Marina Instaladora', 'email' => 'marina@solnobre.com', 'job_title' => 'Instaladora']);

        User::factory()->count(5)->create(['role' => 'customer', 'business_id' => $business->id]);
        User::where('email', 'cliente@solnobre.com')->first() ?? User::forceCreate([
            'name' => 'Cliente Solar', 'email' => 'cliente@solnobre.com', 'phone' => '11999990002', 'password' => Hash::make('password'),
            'role' => 'customer', 'business_id' => $business->id,
        ]);
    }

    private function staff(Business $business, array $data): User
    {
        return User::where('email', $data['email'])->first() ?? User::forceCreate($data + [
            'password' => Hash::make('password'), 'role' => 'professional', 'status' => 'active', 'business_id' => $business->id,
        ]);
    }
}
