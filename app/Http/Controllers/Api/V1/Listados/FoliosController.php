<?php

namespace App\Http\Controllers\Api\V1\Listados;

use App\Http\Controllers\Controller;
use App\Models\Tramite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Listado externo del catálogo de FOLIOS (trámites) de G-SEA.
 * Autenticación: X-API-Key (middleware api.key:listados.folios).
 */
class FoliosController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $workspaceId = (int) $request->attributes->get('integration_workspace_id');

        $rows = Tramite::query()
            ->where('workspace_id', $workspaceId)
            ->orderByDesc('fecha_ultima_modificacion')
            ->orderByDesc('id')
            ->get([
                'folio',
                'tipo',
                'tipo_tramite',
                'etapa',
                'estado',
                'semaforo',
                'nombre_agente',
                'ramo',
                'subramo',
                'poliza_referencia',
                'aseguradora',
                'fecha_alta',
                'fecha_ultima_modificacion',
                'centro_emisor',
                'dias_fecha_alta',
                'dias_etapa_actual',
            ]);

        $data = $rows->map(static function (Tramite $t): array {
            return [
                'folio' => $t->folio,
                'tipo' => $t->tipo,
                'tipo_tramite' => $t->tipo_tramite,
                'etapa' => $t->etapa,
                'estado' => $t->estado,
                'semaforo' => $t->semaforo,
                'nombre_agente' => $t->nombre_agente,
                'ramo' => $t->ramo,
                'subramo' => $t->subramo,
                'poliza_referencia' => $t->poliza_referencia,
                'aseguradora' => $t->aseguradora,
                'fecha_alta' => optional($t->fecha_alta)?->toDateString(),
                'fecha_ultima_modificacion' => optional($t->fecha_ultima_modificacion)?->toIso8601String(),
                'centro_emisor' => $t->centro_emisor,
                'dias_fecha_alta' => $t->dias_fecha_alta,
                'dias_etapa_actual' => $t->dias_etapa_actual,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'total' => count($data),
            'data' => $data,
            'consultado_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
