<?php

namespace App\Console\Commands;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRequestMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Apaga as fotos das atualizações de serviços concluídos há mais de KEEP_DAYS dias (todas as empresas).
 * O texto das mensagens continua no histórico. Roda todo dia pelo agendador (routes/console.php).
 */
class PruneCompletedPhotos extends Command
{
    protected $signature = 'photos:prune';

    protected $description = 'Apaga as fotos de serviços concluídos há mais de ' . ServiceRequestAttachment::KEEP_DAYS . ' dias';

    public function handle(): int
    {
        $requests = ServiceRequest::withoutGlobalScopes()
            ->where('status', ServiceRequestStatus::Completed)
            ->where('closed_at', '<=', now()->subDays(ServiceRequestAttachment::KEEP_DAYS))
            ->select('id');
        $messages = ServiceRequestMessage::withoutGlobalScopes()->whereIn('service_request_id', $requests)->select('id');

        $deleted = 0;
        ServiceRequestAttachment::withoutGlobalScopes()->whereIn('service_request_message_id', $messages)
            ->chunkById(100, function ($files) use (&$deleted) {
                foreach ($files as $file) {
                    // Arquivo antes do registro: se a exclusão do arquivo falhar, a próxima execução tenta de novo
                    Storage::disk(ServiceRequestAttachment::DISK)->delete($file->path);
                    $file->delete();
                    $deleted++;
                }
            });

        $this->info("Fotos apagadas: {$deleted}");

        return self::SUCCESS;
    }
}
