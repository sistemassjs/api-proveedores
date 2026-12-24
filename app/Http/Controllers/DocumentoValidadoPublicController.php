<?php

namespace App\Http\Controllers;

use App\Http\Resources\ValidacionDocumentos\DocumentoValidadoPublicResource;
use App\Models\DocumentoValidado;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DocumentoValidadoPublicController extends Controller
{
    use ApiResponse;

    /**
     * Consulta pública del sello de un documento (sin autenticación).
     */
    public function show(string $token): JsonResponse
    {
        $documento = DocumentoValidado::query()
            ->where('token', $token)
            ->first();

        if (! $documento) {
            return $this->error('Documento no encontrado o enlace inválido.', null, 404);
        }

        return $this->success(
            new DocumentoValidadoPublicResource($documento),
            $documento->estaValido()
                ? 'Documento certificado por Gestión Plus.'
                : 'El sello de este documento ya no es válido.'
        );
    }

    /**
     * PDF original del documento certificado (sin el QR añadido después).
     */
    public function pdf(string $token): Response|JsonResponse
    {
        $documento = DocumentoValidado::query()
            ->where('token', $token)
            ->first();

        if (! $documento || ! $documento->estaValido()) {
            return $this->error('Documento no encontrado o enlace inválido.', null, 404);
        }

        $ruta = trim((string) $documento->archivo_ruta);
        if ($ruta === '' || ! Storage::disk('public')->exists($ruta)) {
            return $this->error('El PDF original no está disponible.', null, 404);
        }

        $nombre = str_replace(['"', "\r", "\n"], '', $documento->archivo_nombre ?: 'documento.pdf');

        return response()->file(Storage::disk('public')->path($ruta), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nombre.'"',
        ]);
    }
}
