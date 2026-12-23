<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * URL pública de archivos del disk `public`.
 * Usa APP_URL (p. ej. https://api.rorisafe.com/gestion) y no la raíz del request proxied.
 */
final class PublicStorageUrl
{
    public static function make(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim($path);

        if (preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'storage/')) {
            $relative = substr($relative, strlen('storage/'));
        }

        return Storage::disk('public')->url($relative);
    }

    /**
     * URL del logo de la empresa. Omite rutas de foto de perfil del usuario.
     */
    public static function companyLogo(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $normalized = strtolower(str_replace('\\', '/', trim($path)));
        if (
            str_contains($normalized, 'logo_user_')
            || str_contains($normalized, 'uploads/')
            || str_contains($normalized, 'default-avatar')
            || str_contains($normalized, 'googleusercontent.com')
        ) {
            return null;
        }

        return self::make($path);
    }
}
