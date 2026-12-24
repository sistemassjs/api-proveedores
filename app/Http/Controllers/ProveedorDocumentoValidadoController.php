<?php

namespace App\Http\Controllers;

use App\Http\Requests\ValidacionDocumentos\StoreDocumentoValidadoRequest;
use App\Http\Requests\ValidacionDocumentos\UpdateDocumentoValidadoRequest;
use App\Http\Resources\ValidacionDocumentos\DocumentoValidadoResource;
use App\Models\DocumentoValidado;
use App\Models\Proveedor;
use App\Support\DocumentoValidadoQrPng;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ProveedorDocumentoValidadoController extends Controller
{
    public function index(Request $request, Proveedor $proveedor): JsonResponse
    {
        if ($denied = $this->denyIfNoAccess($request, $proveedor)) {
            return $denied;
        }

        $filters = $request->only(DocumentoValidado::getFilters());

        $items = DocumentoValidado::query()
            ->where('proveedor_id', $proveedor->id)
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate((int) $request->integer('per_page', 50));

        return $this->paginated(
            $items->through(fn (DocumentoValidado $doc) => (new DocumentoValidadoResource($doc))->resolve()),
            'Documentos certificados obtenidos correctamente.'
        );
    }

    public function store(StoreDocumentoValidadoRequest $request, Proveedor $proveedor): JsonResponse
    {
        if ($denied = $this->denyIfNoAccess($request, $proveedor)) {
            return $denied;
        }

        $archivo = $request->file('archivo');
        $nombreOriginal = $archivo?->getClientOriginalName() ?: 'documento.pdf';
        $ruta = $archivo->store('documentos-validados/'.$proveedor->id, 'public');

        if (! is_string($ruta) || $ruta === '') {
            return $this->error('No se pudo guardar el PDF.', null, 500);
        }

        do {
            $token = bin2hex(random_bytes(20));
        } while (DocumentoValidado::query()->where('token', $token)->exists());

        $titulo = trim((string) $request->validated('titulo'));
        if ($titulo === '') {
            $titulo = pathinfo($nombreOriginal, PATHINFO_FILENAME) ?: 'Documento certificado';
        }
        $empresa = trim((string) ($proveedor->nombre_comercial ?: $proveedor->razon_social ?: 'Empresa'));

        $documento = DocumentoValidado::query()->create([
            'proveedor_id' => $proveedor->id,
            'token' => $token,
            'titulo' => Str::limit($titulo, 180, ''),
            'folio' => null,
            'tipo' => 'Presupuesto',
            'empresa_nombre' => Str::limit($empresa, 180, ''),
            'destinatario' => null,
            'fecha_documento' => now()->toDateString(),
            'lugar' => null,
            'estatus' => DocumentoValidado::ESTATUS_VALIDO,
            'archivo_nombre' => Str::limit($nombreOriginal, 255, ''),
            'archivo_ruta' => $ruta,
            'archivo_mime' => $archivo->getMimeType() ?: 'application/pdf',
            'created_by_user_id' => $request->user()?->id,
        ]);

        return $this->success(
            new DocumentoValidadoResource($documento),
            'Certificado generado correctamente.',
            201
        );
    }

    public function update(
        UpdateDocumentoValidadoRequest $request,
        Proveedor $proveedor,
        DocumentoValidado $documentoValidado
    ): JsonResponse {
        if ($denied = $this->denyIfNoAccess($request, $proveedor)) {
            return $denied;
        }

        if ((int) $documentoValidado->proveedor_id !== (int) $proveedor->id) {
            return $this->error('El documento no pertenece a esta empresa.', null, 404);
        }

        $documentoValidado->titulo = Str::limit(trim((string) $request->validated('titulo')), 180, '');
        $documentoValidado->save();

        return $this->success(
            new DocumentoValidadoResource($documentoValidado->fresh()),
            'Nombre del certificado actualizado correctamente.'
        );
    }

    public function qr(Request $request, Proveedor $proveedor, DocumentoValidado $documentoValidado): Response|JsonResponse
    {
        if ($denied = $this->denyIfNoAccess($request, $proveedor)) {
            return $denied;
        }

        if ((int) $documentoValidado->proveedor_id !== (int) $proveedor->id) {
            return $this->error('El documento no pertenece a esta empresa.', null, 404);
        }

        try {
            $png = DocumentoValidadoQrPng::generar($documentoValidado);
        } catch (Throwable $e) {
            return $this->error('No se pudo generar la imagen del QR.', [$e->getMessage()], 500);
        }

        $filename = 'certificado-gestion-plus-'.$documentoValidado->id.'.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function destroy(Request $request, Proveedor $proveedor, DocumentoValidado $documentoValidado): JsonResponse
    {
        if ($denied = $this->denyIfNoAccess($request, $proveedor)) {
            return $denied;
        }

        if ((int) $documentoValidado->proveedor_id !== (int) $proveedor->id) {
            return $this->error('El documento no pertenece a esta empresa.', null, 404);
        }

        $ruta = trim((string) $documentoValidado->archivo_ruta);
        if ($ruta !== '' && Storage::disk('public')->exists($ruta)) {
            Storage::disk('public')->delete($ruta);
        }

        $documentoValidado->delete();

        return $this->success(null, 'Documento eliminado correctamente.');
    }

    private function denyIfNoAccess(Request $request, Proveedor $proveedor): ?JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->tieneAccesoAProveedor((int) $proveedor->id)) {
            return $this->error(
                'El usuario autenticado no tiene acceso al proveedor indicado.',
                null,
                403
            );
        }

        return null;
    }
}
