<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A empresa de energia solar: identidade (nome, logotipo, cor), contato e endereço (partida padrão do
 * cálculo de deslocamento). O sistema atende uma empresa só (ver App\Support\Company).
 *
 * O slug identifica a empresa na configuração (COMPANY_SLUG) e no Worker da Cloudflare.
 */
class Business extends Model
{
    use HasFactory;

    protected $fillable = ['owner_id', 'name', 'slug', 'logo_path', 'brand_color', 'phone', 'email', 'address',
        'postal_code', 'street', 'address_number', 'complement', 'district', 'city', 'state', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7'];
    }

    /** Formato aceito para o slug: letras minúsculas, números e hífens simples (ex: sol-energia). */
    public const SLUG_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->hasMany(User::class);
    }

    /** Cor de destaque escolhida na Personalização, ou a padrão. */
    public function accentColor(): string
    {
        return \App\Support\BrandPalette::isValid($this->brand_color) ? strtoupper($this->brand_color) : \App\Support\BrandPalette::DEFAULT;
    }

    /** URL do logotipo, ou null quando não há imagem válida (usa apresentação padrão). */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path || !Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        // Local: arquivo em public/storage. Online: imagem guardada no banco (disco "database")
        return config('filesystems.disks.public.driver') === 'local'
            ? asset('storage/' . $this->logo_path)
            : Storage::disk('public')->url($this->logo_path);
    }
}
