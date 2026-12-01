<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRequestMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Admin e profissionais envolvidos acrescentam mensagens a uma solicitação: anotações internas
 * (dúvidas, riscos, sugestão de valor…) ou atualizações para o cliente, que podem levar fotos.
 * Nada é editado nem apagado (só as fotos, KEEP_DAYS dias depois da conclusão).
 * As fotos só são entregues a quem pode ver a mensagem.
 */
class ServiceRequestMessageController extends Controller
{
    public function store(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorize('collaborate', $serviceRequest);

        $data = $request->validate([
            'visibility' => ['required', Rule::in([ServiceRequestMessage::INTERNAL, ServiceRequestMessage::CUSTOMER])],
            'body' => ['nullable', 'required_without:attachments', 'string', 'max:2000'],
            // Fotos só nas atualizações para o cliente
            'attachments' => [Rule::prohibitedIf($request->input('visibility') !== ServiceRequestMessage::CUSTOMER), 'array', 'max:' . ServiceRequestAttachment::MAX_FILES],
            'attachments.*' => ['bail', 'file', 'mimetypes:' . implode(',', ServiceRequestAttachment::TYPES), 'max:' . ServiceRequestAttachment::MAX_KB],
        ], [
            'body.required_without' => 'Escreva a mensagem ou anexe uma foto.',
            'attachments.max' => 'Envie no máximo ' . ServiceRequestAttachment::MAX_FILES . ' fotos por vez.',
            'attachments.prohibited' => 'Fotos só podem ir nas atualizações para o cliente.',
            'attachments.*.mimetypes' => 'Envie só fotos (JPG, PNG ou WEBP).',
            'attachments.*.max' => 'Cada foto pode ter no máximo ' . intdiv(ServiceRequestAttachment::MAX_KB, 1024) . ' MB.',
            'attachments.*.uploaded' => 'Não foi possível enviar a foto (tamanho acima do permitido?).',
        ], ['body' => 'mensagem']);

        $message = ServiceRequestMessage::create([
            'service_request_id' => $serviceRequest->id,
            'author_id' => $request->user()->id,
            'visibility' => $data['visibility'],
            'body' => trim($data['body'] ?? ''),
        ]);

        foreach ($request->file('attachments', []) as $file) {
            $message->attachments()->create([
                'path' => $file->store("solicitacoes/{$serviceRequest->id}", ServiceRequestAttachment::DISK),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        $internal = $data['visibility'] === ServiceRequestMessage::INTERNAL;

        return redirect()->to(url()->previous() . ($internal ? '#anotacoes' : '#atualizacoes'))
            ->with('success', $internal ? 'Anotação registrada.' : 'Atualização publicada para o cliente.');
    }

    /** Entrega a foto a quem pode ver a mensagem: a equipe envolvida ou o cliente dono da solicitação. */
    public function attachment(ServiceRequestAttachment $attachment)
    {
        $message = $attachment->message;
        $serviceRequest = $message?->serviceRequest;
        $allowed = $serviceRequest && (Gate::allows('collaborate', $serviceRequest)
            || ($message->visibility === ServiceRequestMessage::CUSTOMER && Gate::allows('view', $serviceRequest)));
        abort_unless($allowed, 404);

        $content = Storage::disk(ServiceRequestAttachment::DISK)->get($attachment->path);
        abort_if($content === null, 404);

        return response($content, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Length' => strlen($content),
            'Cache-Control' => 'private, max-age=86400',
            'Content-Disposition' => 'inline; filename="foto-' . $attachment->id . '.' . pathinfo($attachment->path, PATHINFO_EXTENSION) . '"',
        ]);
    }
}
