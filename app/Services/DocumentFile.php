<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class DocumentFile
{
    public static function disk()
    {
        return Storage::build(['driver' => 'local', 'root' => storage_path('app/sfm-private'),
            'visibility' => 'private', 'directory_visibility' => 'private', 'throw' => true]);
    }

    public static function inspect(UploadedFile $file): array
    {
        if ($file->getSize() < 1 || $file->getSize() > 20971520) {
            throw ValidationException::withMessages(['file' => 'Usa un archivo de 1 byte a 20 MiB.']);
        }
        $name = $file->getClientOriginalName();
        $mime = $file->getMimeType();
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getPathname();
        $valid = match ($ext) {
            'jpg', 'jpeg', 'png' => ($ext === 'png' ? 'image/png' : 'image/jpeg') === $mime
                && (@getimagesize($path)['mime'] ?? '') === $mime,
            'pdf' => $mime === 'application/pdf' && file_get_contents($path, false, null, 0, 5) === '%PDF-'
                && str_contains(file_get_contents($path, false, null, max(0, $file->getSize() - 1024)), '%%EOF'),
            'txt' => $mime === 'text/plain' && mb_check_encoding(file_get_contents($path), 'UTF-8'),
            default => false,
        };
        if (! $valid || ! preg_match('/\A[\pL\pN][\pL\pM\pN _().-]{0,159}\z/u', $name)) {
            throw ValidationException::withMessages(['file' => 'Revisa el contenido, la extensión y el nombre (máximo 160 caracteres). Usa PDF, PNG, JPG o TXT UTF-8.']);
        }

        return ['original_name' => $name, 'mime_type' => $mime, 'size' => $file->getSize()];
    }
}
