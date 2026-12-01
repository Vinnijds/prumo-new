<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\Company;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuário do sistema: admin (gestor da empresa), professional (instalador) ou customer (cliente).
 *
 * role e business_id não são preenchíveis em massa: só mudam por código explícito
 * (forceFill/forceCreate), nunca a partir de dados enviados em formulários.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'status',
        'job_title',
        'gender',
        'birthday',
        'postal_code',
        'street',
        'address_number',
        'complement',
        'district',
        'city',
        'state',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pin_set_at' => 'datetime',
            'password' => 'hashed',
            'birthday' => 'date',
            'dark_mode' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /** Foto do perfil (opcional). Local: public/storage; online: guardada no banco (disco "database"). */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar || !\Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar)) {
            return null;
        }

        return config('filesystems.disks.public.driver') === 'local'
            ? asset('storage/' . $this->avatar)
            : \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN->value;
    }

    public function isProfessional(): bool
    {
        return $this->role === UserRole::PROFESSIONAL->value;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::CUSTOMER->value;
    }

    /** Empresa da conta (o banco de produção ainda guarda contas de outras empresas, ver docs/DATABASE.md). */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /** O profissional/admin trabalha na empresa informada? */
    public function worksAt(?int $businessId): bool
    {
        return $businessId !== null && !$this->isCustomer() && (int) $this->business_id === $businessId;
    }

    /** Usuários da empresa do sistema. Sem empresa definida, nenhum. */
    public function scopeInCurrentBusiness($query)
    {
        return ($id = Company::id()) ? $query->where('users.business_id', $id) : $query->whereRaw('1 = 0');
    }

    /** Instaladores (ativos ou não) da empresa. */
    public function scopeProfessionals($query)
    {
        return $query->where('role', UserRole::PROFESSIONAL->value)->inCurrentBusiness();
    }

    /** Clientes da empresa. */
    public function scopeCustomersOfCurrentBusiness($query)
    {
        return $query->where('role', UserRole::CUSTOMER->value)->inCurrentBusiness();
    }

    /** Endereço cadastral em uma linha (vazio quando não informado). */
    public function getFullAddressAttribute(): string
    {
        $line = trim(implode(', ', array_filter([$this->street, $this->address_number, $this->complement])));
        $place = trim(implode(' - ', array_filter([$this->district, trim(implode('/', array_filter([$this->city, $this->state])))])));

        return trim(implode(' · ', array_filter([$line, $place])));
    }
}
