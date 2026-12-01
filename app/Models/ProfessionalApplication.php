<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/**
 * Pedido de cadastro feito pelo próprio profissional no site da empresa. Não dá acesso a nada:
 * a conta só é criada quando um admin da mesma empresa aprova (ver Admin\ProfessionalApplicationController).
 */
class ProfessionalApplication extends Model
{
    use BelongsToBusiness;

    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';

    protected $fillable = ['name', 'email', 'phone', 'password', 'message', 'referred_by', 'status', 'rejection_reason', 'decided_by', 'decided_at', 'user_id'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'password' => 'hashed'];
    }

    /** Quem indicou o candidato (só informativo para o admin). */
    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by')->withTrashed();
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }
}
