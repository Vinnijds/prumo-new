<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\Setting;
use App\Models\User;
use App\Support\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Instalação: cria a empresa de energia solar e o seu administrador, já pronta para operar
 * (dias de trabalho de segunda a sábado; sem área cadastrada, atende qualquer endereço).
 *
 * Ex: php artisan company:create "Sol Instalações" contato@sol.com
 */
class CreateCompany extends Command
{
    protected $signature = 'company:create
                            {name : Nome público da empresa}
                            {email : E-mail do administrador}
                            {--admin-name= : Nome do administrador (padrão: "Admin <empresa>")}
                            {--slug= : Identificador da empresa (COMPANY_SLUG e Worker; padrão: gerado a partir do nome)}
                            {--password= : Senha do administrador (padrão: gerada e exibida uma vez)}';

    protected $description = 'Cria a empresa e o seu administrador, pronta para operar';

    public function handle(): int
    {
        $name = trim($this->argument('name'));
        $email = Str::lower(trim($this->argument('email')));
        $slug = Str::slug($this->option('slug') ?: $name);
        $password = $this->option('password') ?: Str::password(12, symbols: false);

        $validator = Validator::make(compact('name', 'email', 'slug', 'password'), [
            'name' => ['required', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'slug' => ['required', 'max:60', 'regex:/^' . Business::SLUG_PATTERN . '$/', 'unique:businesses,slug'],
            'password' => ['required', 'min:8'],
        ], ['email.unique' => 'Já existe um usuário com este e-mail.', 'slug.unique' => 'Já existe uma empresa com este identificador.']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $business = DB::transaction(function () use ($name, $email, $slug, $password) {
            $admin = User::forceCreate([
                'name' => $this->option('admin-name') ?: "Admin {$name}",
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
            ]);

            $business = Business::create(['owner_id' => $admin->id, 'name' => $name, 'slug' => $slug]);
            $admin->forceFill(['business_id' => $business->id])->save();
            Setting::forceCreate(['business_id' => $business->id, 'key' => 'workdays', 'value' => '1,2,3,4,5,6', 'type' => 'string']);

            return $business;
        });

        Company::forget();

        $this->info("Empresa \"{$business->name}\" criada.");
        $this->table(['Item', 'Valor'], [
            ['Identificador (COMPANY_SLUG)', $business->slug],
            ['Painel admin', config('app.admin_url') . '/login'],
            ['E-mail do admin', $email],
            ['Senha do admin', $this->option('password') ? '(a informada)' : $password],
        ]);
        if (!$this->option('password')) {
            $this->warn('Anote a senha: ela não será exibida novamente.');
        }
        if (Business::count() > 1) {
            $this->warn('Há mais de uma empresa no banco: defina COMPANY_SLUG=' . $business->slug . ' para usar esta.');
        }

        return self::SUCCESS;
    }
}
