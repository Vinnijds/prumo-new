<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Mensagem de uma solicitação, só acrescentada (não há edição nem exclusão):
 * - INTERNAL: anotação entre profissionais envolvidos e a empresa. Nunca aparece para o cliente.
 * - CUSTOMER: atualização publicada para o cliente acompanhar o serviço no app.
 */
class ServiceRequestMessage extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    public const INTERNAL = 'internal';
    public const CUSTOMER = 'customer';

    protected $fillable = ['service_request_id', 'author_id', 'visibility', 'body'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
    }

    public function attachments()
    {
        return $this->hasMany(ServiceRequestAttachment::class)->orderBy('id');
    }

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
