<?php

namespace App\Equipe;

final class FormatsDocument
{
    public const int TAILLE_MAX = 100 * 1024 * 1024;
    public const int TAILLE_ORIGINALE_MAX = 1024 * 1024 * 1024;
    public const int TAILLE_MORCEAU = 3 * 1024 * 1024;

    private const array TYPES = [
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
        'md' => 'text/markdown',
        'csv' => 'text/csv',
        'json' => 'application/json',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'odp' => 'application/vnd.oasis.opendocument.presentation',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'bmp' => 'image/bmp',
        'svg' => 'image/svg+xml',
        'psd' => 'image/vnd.adobe.photoshop',
        'ase' => 'application/octet-stream',
        'aseprite' => 'application/octet-stream',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'flac' => 'audio/flac',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'mov' => 'video/quicktime',
        'blend' => 'application/octet-stream',
        'fbx' => 'application/octet-stream',
        'obj' => 'text/plain',
        'glb' => 'model/gltf-binary',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'zip' => 'application/zip',
        '7z' => 'application/x-7z-compressed',
        'rar' => 'application/vnd.rar',
    ];

    public const array COMPRESSIBLES = ['pdf', 'txt', 'md', 'csv', 'json', 'doc', 'xls', 'ppt', 'bmp', 'svg', 'psd', 'ase', 'aseprite', 'wav', 'blend', 'fbx', 'obj', 'glb', 'ttf', 'otf'];

    public const array IMAGES_CONVERTIBLES = ['png', 'jpg', 'jpeg', 'webp', 'bmp'];

    public static function extensions(): array
    {
        return array_keys(self::TYPES);
    }

    public static function estAccepte(string $extension): bool
    {
        return \array_key_exists(mb_strtolower($extension), self::TYPES);
    }

    public static function typeMime(string $extension): string
    {
        return self::TYPES[mb_strtolower($extension)] ?? 'application/octet-stream';
    }
}
