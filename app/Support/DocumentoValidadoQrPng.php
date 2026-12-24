<?php

namespace App\Support;

use App\Models\DocumentoValidado;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use RuntimeException;

final class DocumentoValidadoQrPng
{
    public const LEYENDA = 'Certificado Gestión Plus';

    public static function urlConsulta(DocumentoValidado $documento): string
    {
        $base = rtrim((string) config('app.frontend_url', config('app.url')), '/');
        $token = (string) $documento->token;

        return $base.'/public/documento/'.$token;
    }

    /**
     * PNG con el QR arriba y la leyenda debajo, en la misma imagen.
     */
    public static function generar(DocumentoValidado $documento): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('La extensión GD no está disponible para generar el QR.');
        }

        $url = self::urlConsulta($documento);
        $renderer = new GDLibRenderer(360);
        $writer = new Writer($renderer);
        $qrPng = $writer->writeString($url);

        $qr = imagecreatefromstring($qrPng);
        if ($qr === false) {
            throw new RuntimeException('No se pudo generar la imagen del QR.');
        }

        $qrW = imagesx($qr);
        $qrH = imagesy($qr);
        $padding = 28;
        $captionH = 56;
        $width = $qrW + ($padding * 2);
        $height = $qrH + ($padding * 2) + $captionH;

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            imagedestroy($qr);
            throw new RuntimeException('No se pudo crear la imagen del certificado.');
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $black = imagecolorallocate($canvas, 34, 36, 40);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $white);
        imagecopy($canvas, $qr, $padding, $padding, 0, 0, $qrW, $qrH);

        $font = resource_path('fonts/DejaVuSans.ttf');
        $caption = self::LEYENDA;
        if (is_file($font) && function_exists('imagettftext')) {
            $size = 16;
            $box = imagettfbbox($size, 0, $font, $caption);
            $textW = abs(($box[2] ?? 0) - ($box[0] ?? 0));
            $x = (int) max(8, ($width - $textW) / 2);
            $y = $qrH + $padding + 34;
            imagettftext($canvas, $size, 0, $x, $y, $black, $font, $caption);
        } else {
            $fontId = 5;
            $textW = imagefontwidth($fontId) * strlen($caption);
            $x = (int) max(8, ($width - $textW) / 2);
            $y = $qrH + $padding + 18;
            imagestring($canvas, $fontId, $x, $y, $caption, $black);
        }

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();

        imagedestroy($qr);
        imagedestroy($canvas);

        if ($png === '') {
            throw new RuntimeException('No se pudo exportar el PNG del certificado.');
        }

        return $png;
    }
}
