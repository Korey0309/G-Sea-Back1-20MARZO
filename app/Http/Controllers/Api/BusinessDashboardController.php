<?php

namespace App\Http\Controllers\Api;

use App\Models\SubscriptionPayment;
use App\Support\WorkspacePermissions as P;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard del negocio GSEA (ingresos por planes SaaS).
 * Alimenta las gráficas del Excel del proyecto integrador.
 */
class BusinessDashboardController extends BaseApiController
{
    public function index(Request $request)
    {
        $this->requirePermission($request, P::DASHBOARD_VIEW);

        if (! Schema::hasTable('subscription_payments')) {
            return response()->json([
                'message' => 'Falta migrar subscription_payments.',
                'disponible' => false,
            ], 503);
        }

        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);

        $tz = 'America/Mexico_City';
        $to = isset($data['to'])
            ? Carbon::createFromFormat('Y-m-d', $data['to'], $tz)->endOfDay()
            : Carbon::now($tz)->endOfDay();
        $from = isset($data['from'])
            ? Carbon::createFromFormat('Y-m-d', $data['from'], $tz)->startOfDay()
            : $to->copy()->startOfMonth()->subMonths(5)->startOfDay();

        $base = SubscriptionPayment::query()
            ->whereBetween('attempted_at', [$from, $to]);

        $success = (clone $base)->where('status', SubscriptionPayment::STATUS_SUCCESS);
        $failed = (clone $base)->where('status', SubscriptionPayment::STATUS_FAILED);
        $refunded = (clone $base)->where('status', SubscriptionPayment::STATUS_REFUNDED);

        $ingresos = (float) (clone $success)->sum('monto');
        $reembolsos = (float) (clone $refunded)->sum('monto_reembolso');
        $comisiones = (float) (clone $base)->whereIn('status', [
            SubscriptionPayment::STATUS_SUCCESS,
            SubscriptionPayment::STATUS_REFUNDED,
        ])->sum('comision');
        $transacciones = (int) (clone $base)->count();
        $exitosos = (int) (clone $success)->count();
        $fallidos = (int) (clone $failed)->count();
        $reembolsados = (int) (clone $refunded)->count();
        $intentos = $transacciones;
        $ticket = $exitosos > 0 ? round($ingresos / $exitosos, 2) : 0.0;
        $tasaExito = $intentos > 0 ? round(($exitosos / $intentos) * 100, 2) : null;
        $tasaReembolso = $ingresos > 0 ? round(($reembolsos / $ingresos) * 100, 2) : null;
        $tasaConversion = $intentos > 0 ? round(($exitosos / $intentos) * 100, 2) : null;
        $margenBruto = round($ingresos - $comisiones, 2);
        $margenPct = $ingresos > 0 ? round(($margenBruto / $ingresos) * 100, 2) : null;

        $activosConPago = (int) (clone $success)->selectRaw('COUNT(DISTINCT workspace_id) as c')->value('c');

        $nuevos = (int) (clone $success)->where('is_renewal', false)
            ->selectRaw('COUNT(DISTINCT workspace_id) as c')->value('c');
        $recurrentes = (int) (clone $success)->where('is_renewal', true)
            ->selectRaw('COUNT(DISTINCT workspace_id) as c')->value('c');

        $porPlan = (clone $success)
            ->leftJoin('planes', 'subscription_payments.plan_id', '=', 'planes.id')
            ->selectRaw("COALESCE(planes.nombre, 'Sin plan') as name, COALESCE(SUM(subscription_payments.monto), 0) as value, COUNT(*) as pagos")
            ->groupBy('planes.id', 'planes.nombre')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'value' => round((float) $row->value, 2),
                'pagos' => (int) $row->pagos,
            ])
            ->values();

        $driver = DB::connection()->getDriverName();
        $periodExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', attempted_at)"
            : "DATE_FORMAT(attempted_at, '%Y-%m')";

        $monthlyRaw = (clone $base)
            ->selectRaw("{$periodExpr} as periodo")
            ->selectRaw("SUM(CASE WHEN status = 'success' THEN monto ELSE 0 END) as ingresos")
            ->selectRaw("SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as exitosos")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as fallidos")
            ->selectRaw("SUM(CASE WHEN status = 'refunded' THEN monto_reembolso ELSE 0 END) as reembolsos")
            ->selectRaw('COUNT(*) as transacciones')
            ->groupByRaw($periodExpr)
            ->orderBy('periodo')
            ->get()
            ->keyBy('periodo');

        $serie = [];
        $cursor = $from->copy()->startOfMonth();
        $last = $to->copy()->startOfMonth();
        $prevIngresos = null;
        while ($cursor->lte($last)) {
            $key = $cursor->format('Y-m');
            $row = $monthlyRaw->get($key);
            $ing = round((float) ($row->ingresos ?? 0), 2);
            $growth = null;
            if ($prevIngresos !== null && $prevIngresos > 0) {
                $growth = round((($ing - $prevIngresos) / $prevIngresos) * 100, 2);
            } elseif ($prevIngresos !== null && $prevIngresos == 0 && $ing > 0) {
                $growth = 100.0;
            }
            $serie[] = [
                'periodo' => $key,
                'name' => $cursor->locale('es')->translatedFormat('M y'),
                'ingresos' => $ing,
                'exitosos' => (int) ($row->exitosos ?? 0),
                'fallidos' => (int) ($row->fallidos ?? 0),
                'reembolsos' => round((float) ($row->reembolsos ?? 0), 2),
                'transacciones' => (int) ($row->transacciones ?? 0),
                'crecimiento_pct' => $growth,
            ];
            $prevIngresos = $ing;
            $cursor->addMonth();
        }

        // Churn aproximado: workspaces con pago success en periodo anterior y sin success en actual.
        $currentMonthStart = $to->copy()->startOfMonth();
        $prevMonthStart = $currentMonthStart->copy()->subMonth();
        $prevMonthEnd = $currentMonthStart->copy()->subSecond();
        $prevClients = SubscriptionPayment::query()
            ->where('status', SubscriptionPayment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$prevMonthStart, $prevMonthEnd])
            ->distinct('workspace_id')
            ->pluck('workspace_id');
        $currClients = SubscriptionPayment::query()
            ->where('status', SubscriptionPayment::STATUS_SUCCESS)
            ->whereBetween('paid_at', [$currentMonthStart, $to])
            ->distinct('workspace_id')
            ->pluck('workspace_id');
        $prevCount = $prevClients->count();
        $retained = $prevClients->intersect($currClients)->count();
        $churnPct = $prevCount > 0 ? round((($prevCount - $retained) / $prevCount) * 100, 2) : null;

        // LTV aproximado: ingreso success total / workspaces distintos con al menos un success (en el rango).
        $ltv = $activosConPago > 0 ? round($ingresos / $activosConPago, 2) : null;

        return response()->json([
            'disponible' => true,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'timezone' => $tz,
            'financiero' => [
                'ingresos_totales' => round($ingresos, 2),
                'crecimiento_ingresos_pct' => $serie[count($serie) - 1]['crecimiento_pct'] ?? null,
                'ticket_promedio' => $ticket,
                'ingresos_por_plan' => $porPlan,
                'reembolsos_totales' => round($reembolsos, 2),
                'tasa_reembolso_pct' => $tasaReembolso,
            ],
            'operativo' => [
                'transacciones_totales' => $transacciones,
                'pagos_exitosos' => $exitosos,
                'pagos_fallidos' => $fallidos,
                'pagos_reembolsados' => $reembolsados,
                'tasa_exito_pct' => $tasaExito,
                'workspaces_activos_con_pago' => $activosConPago,
            ],
            'conversion' => [
                'tasa_conversion_pct' => $tasaConversion,
                'workspaces_nuevos' => $nuevos,
                'workspaces_recurrentes' => $recurrentes,
                'churn_rate_pct' => $churnPct,
                'ltv' => $ltv,
            ],
            'margenes' => [
                'comisiones_pasarela' => round($comisiones, 2),
                'margen_bruto' => $margenBruto,
                'margen_porcentual_pct' => $margenPct,
            ],
            'series' => [
                'mensual' => $serie,
                'nuevos_vs_recurrentes' => [
                    ['name' => 'Nuevos', 'value' => $nuevos],
                    ['name' => 'Recurrentes', 'value' => $recurrentes],
                ],
                'estado_pagos' => [
                    ['name' => 'Exitosos', 'value' => $exitosos],
                    ['name' => 'Fallidos', 'value' => $fallidos],
                    ['name' => 'Reembolsados', 'value' => $reembolsados],
                ],
            ],
        ]);
    }
}
