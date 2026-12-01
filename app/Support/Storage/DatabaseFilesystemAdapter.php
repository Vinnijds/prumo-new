<?php

namespace App\Support\Storage;

use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;

/**
 * Disco de arquivos que grava na tabela stored_files (conteúdo em base64).
 *
 * Usado online (PUBLIC_DISK_DRIVER=database): a hospedagem gratuita apaga o disco do servidor
 * a cada reinício, então logotipos e fotos precisam ficar no banco. Os arquivos são servidos
 * em /arquivos/{caminho} (App\Http\Controllers\StoredFileController).
 */
class DatabaseFilesystemAdapter implements FilesystemAdapter
{
    private const TABLE = 'stored_files';

    private function query()
    {
        return DB::table(self::TABLE);
    }

    private function row(string $path): ?object
    {
        return $this->query()->where('path', $this->normalize($path))->first();
    }

    private function normalize(string $path): string
    {
        return trim(str_replace('\\', '/', $path), '/');
    }

    public function getUrl(string $path): string
    {
        return url('arquivos/' . $this->normalize($path));
    }

    public function fileExists(string $path): bool
    {
        return $this->query()->where('path', $this->normalize($path))->exists();
    }

    public function directoryExists(string $path): bool
    {
        return $this->query()->where('path', 'like', $this->normalize($path) . '/%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        $this->query()->updateOrInsert(['path' => $this->normalize($path)], [
            'mime_type' => $config->get('mimetype') ?? ($finfo->buffer($contents) ?: 'application/octet-stream'),
            'size' => strlen($contents),
            'contents' => base64_encode($contents),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $row = $this->row($path);
        if (!$row) {
            throw UnableToReadFile::fromLocation($path, 'Arquivo não encontrado.');
        }

        return base64_decode($row->contents);
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->query()->where('path', $this->normalize($path))->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $this->query()->where('path', 'like', $this->normalize($path) . '/%')->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Pastas não existem de fato: são só o prefixo do caminho
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Todos os arquivos deste disco são públicos (logotipos e fotos de perfil)
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        $row = $this->row($path) ?? throw UnableToRetrieveMetadata::mimeType($path);

        return new FileAttributes($path, null, null, null, $row->mime_type);
    }

    public function lastModified(string $path): FileAttributes
    {
        $row = $this->row($path) ?? throw UnableToRetrieveMetadata::lastModified($path);

        return new FileAttributes($path, null, null, strtotime((string) $row->updated_at));
    }

    public function fileSize(string $path): FileAttributes
    {
        $row = $this->row($path) ?? throw UnableToRetrieveMetadata::fileSize($path);

        return new FileAttributes($path, (int) $row->size);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $this->normalize($path);
        $rows = $this->query()->select('path', 'size', 'mime_type', 'updated_at')
            ->when($prefix !== '', fn ($q) => $q->where('path', 'like', $prefix . '/%'))
            ->orderBy('path')->get();
        $dirs = [];

        foreach ($rows as $row) {
            $relative = $prefix === '' ? $row->path : substr($row->path, strlen($prefix) + 1);
            if (!$deep && str_contains($relative, '/')) {
                $dir = ($prefix === '' ? '' : $prefix . '/') . strstr($relative, '/', true);
                if (!isset($dirs[$dir])) {
                    $dirs[$dir] = true;
                    yield new DirectoryAttributes($dir);
                }
                continue;
            }

            yield new FileAttributes($row->path, (int) $row->size, 'public', strtotime((string) $row->updated_at), $row->mime_type);
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->query()->where('path', $this->normalize($destination))->delete();
        $this->query()->where('path', $this->normalize($source))->update(['path' => $this->normalize($destination), 'updated_at' => now()]);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }
}
