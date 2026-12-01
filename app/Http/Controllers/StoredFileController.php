<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Entrega os arquivos do disco "database" (logotipos e fotos), usado online.
 */
class StoredFileController extends Controller
{
    public function show(string $path)
    {
        abort_unless(config('filesystems.disks.public.driver') === 'database', 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return response($disk->get($path), 200, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
