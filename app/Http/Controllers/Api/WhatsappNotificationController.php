<?php

namespace App\Http\Controllers\Api;

use App\Models\WhatsappNotification;
use App\Support\AseguradoraPagoLinks;
use App\Support\WorkspacePermissions as P;
use Illuminate\Http\Request;

/**
 * Panel interno de mensajes WhatsApp enviados / programados.
 * Ruta API (sin entrada de menú en el front): GET /api/whatsapp/notifications
 */
class WhatsappNotificationController extends BaseApiController
{
    public function index(Request $request)
    {
        $this->requirePermission($request, P::POLIZAS_VIEW);
        $workspaceId = $this->resolveWorkspaceId($request);

        $data = $request->validate([
            'estatus' => 'nullable|string|in:pendiente,enviado,fallido,cancelado',
            'tipo' => 'nullable|string|max:40',
            'telefono' => 'nullable|string|max:30',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = WhatsappNotification::query()
            ->with([
                'poliza:id,numero_poliza,aseguradora_id,contratante_id',
                'poliza.aseguradora:id,nombre',
                'poliza.contratante:id,nombre',
            ])
            ->where('workspace_id', $workspaceId)
            ->orderByDesc('id');

        if (! empty($data['estatus'])) {
            $query->where('estatus', $data['estatus']);
        }
        if (! empty($data['tipo'])) {
            $query->where('tipo', $data['tipo']);
        }
        if (! empty($data['telefono'])) {
            $digits = preg_replace('/\D+/', '', $data['telefono']) ?? '';
            if ($digits !== '') {
                $query->where('telefono', 'like', '%'.$digits.'%');
            }
        }
        if (! empty($data['from'])) {
            $query->whereDate('programado_para', '>=', $data['from']);
        }
        if (! empty($data['to'])) {
            $query->whereDate('programado_para', '<=', $data['to']);
        }

        $page = $query->paginate($data['per_page'] ?? 30);

        $page->getCollection()->transform(function (WhatsappNotification $n) {
            $asegNombre = $n->poliza?->aseguradora?->nombre;
            $computed = AseguradoraPagoLinks::slugFor($asegNombre);
            $esPagoConBoton = $n->tipo === WhatsappNotification::TIPO_ALTA
                || filled($n->pago_slug);
            // Solo alta lleva botón URL en WhatsApp. vigencia_* no; no inventar link enviado.
            $slug = $esPagoConBoton
                ? ($n->pago_slug ?: $computed)
                : null;

            return [
                'id' => $n->id,
                'tipo' => $n->tipo,
                'telefono' => $n->telefono,
                'mensaje' => $n->mensaje,
                'estatus' => $n->estatus,
                'programado_para' => optional($n->programado_para)?->toDateString(),
                'enviado_en' => optional($n->enviado_en)?->toIso8601String(),
                'error_detalle' => $n->error_detalle,
                'pago_slug' => $slug,
                'pago_slug_sugerido' => $computed,
                'tiene_boton_pago' => $esPagoConBoton,
                'pago_url' => $slug ? 'https://gsea.company/pagar/'.$slug : null,
                'portal_url' => $slug ? AseguradoraPagoLinks::urlForSlug($slug) : null,
                'poliza' => $n->poliza ? [
                    'id' => $n->poliza->id,
                    'numero' => $n->poliza->numero_poliza,
                ] : null,
                'contratante' => $n->poliza?->contratante?->nombre,
                'aseguradora' => $asegNombre,
            ];
        });

        return response()->json($page);
    }
}
