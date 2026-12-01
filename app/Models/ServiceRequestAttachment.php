<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/**
 * Foto de uma atualização para o cliente (arquivo no disco privado "attachments").
 * É apagada KEEP_DAYS dias depois de o serviço ser concluído (photos:prune).
 */
class ServiceRequestAttachment extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    public const DISK = 'attachments';

    public const TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    public const MAX_KB = 8 * 1024;
    public const MAX_FILES = 5;

    /** Dias que as fotos ficam guardadas depois de o serviço ser concluído. */
    public const KEEP_DAYS = 5;

    protected $fillable = ['service_request_message_id', 'path', 'original_name', 'mime_type', 'size'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function message()
    {
        return $this->belongsTo(ServiceRequestMessage::class, 'service_request_message_id');
    }
}
