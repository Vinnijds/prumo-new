<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pedido de um profissional para ficar com uma solicitação. O admin libera para um dos que pediram (ASSIGNED);
 * os outros ficam DECLINED. Liberado, o próprio profissional escolhe o dia da visita.
 */
class ServiceRequestInterest extends Model
{
    use BelongsToBusiness;

    public const PENDING = 'pending';
    public const ASSIGNED = 'assigned';
    public const DECLINED = 'declined';

    protected $fillable = ['service_request_id', 'professional_id', 'status'];

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function professional()
    {
        return $this->belongsTo(User::class, 'professional_id')->withTrashed();
    }

    public function label(): string
    {
        return match ($this->status) {
            self::ASSIGNED => 'Liberada para você',
            self::DECLINED => 'Liberada para outro profissional',
            default => 'Aguardando liberação da empresa',
        };
    }
}
