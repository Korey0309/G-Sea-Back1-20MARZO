<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceSubscription;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Datos semilla del negocio SaaS GSEA (ago 2026 → hoy) para dashboards del Excel.
 *
 * KPIs soportados:
 * - Ingresos / crecimiento / ticket / por plan
 * - Reembolsos y tasa de reembolso
 * - Transacciones, éxitos, fallidos, tasa de éxito
 * - Usuarios (workspaces) activos con pago
 * - Nuevos vs recurrentes (is_renewal)
 * - Comisiones y margen
 */
class SubscriptionPaymentDemoSeeder extends Seeder
{
    private const COMMISSION_RATE = 0.036;

    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $plans = Plan::query()->whereIn('slug', ['simple', 'crm', 'pro'])->get()->keyBy('slug');
        if ($plans->count() < 3) {
            $this->command?->error('Faltan planes simple/crm/pro. Corre PlanSeeder primero.');

            return;
        }

        $owner = User::query()->orderBy('id')->first();
        if (! $owner) {
            $this->command?->error('No hay usuarios. Crea al menos un usuario antes del seeder.');

            return;
        }

        // Limpia solo filas de demo (idempotente).
        SubscriptionPayment::query()->where('provider', SubscriptionPayment::PROVIDER_SEED)->delete();
        Workspace::query()->where('slug', 'like', 'demo-dash-%')->each(function (Workspace $ws) {
            $ws->subscription()?->delete();
            $ws->delete();
        });

        $start = Carbon::create(2026, 8, 1, 10, 0, 0, 'America/Mexico_City')->startOfDay();
        $end = Carbon::now('America/Mexico_City')->endOfDay();
        if ($end->lt($start)) {
            $end = $start->copy()->addMonths(3)->endOfMonth();
        }

        $demoWorkspaces = $this->createDemoWorkspaces($owner, $plans);
        $allWorkspaces = Workspace::query()->with('subscription')->orderBy('id')->get();
        if ($allWorkspaces->isEmpty()) {
            $allWorkspaces = collect($demoWorkspaces);
        }

        $planCycle = ['simple', 'crm', 'pro', 'simple', 'crm', 'pro', 'crm', 'simple'];
        $created = 0;
        $seq = 1;

        foreach ($allWorkspaces as $index => $workspace) {
            $planSlug = $planCycle[$index % count($planCycle)];
            $plan = $plans[$planSlug];
            $this->ensureSubscription($workspace, $plan, $start);

            // Alta: primer cobro en un mes aleatorio cercano al inicio o al created_at.
            $join = $start->copy()->addDays(($index * 5) % 40);
            if ($join->gt($end)) {
                $join = $start->copy()->addDays(3);
            }

            $monthCursor = $join->copy()->startOfMonth();
            $isFirst = true;

            while ($monthCursor->lte($end)) {
                $attemptDay = min(28, 5 + ($index % 10));
                $attempted = $monthCursor->copy()->day($attemptDay)->setTime(11 + ($index % 6), 15, 0);
                if ($attempted->lt($join->copy()->startOfDay())) {
                    $monthCursor->addMonth();
                    continue;
                }
                if ($attempted->gt($end)) {
                    break;
                }

                $roll = ($seq * 17 + $index * 3) % 100;
                // ~82% success, ~12% failed, ~6% refunded (sobre intentos)
                if ($roll < 82) {
                    $status = SubscriptionPayment::STATUS_SUCCESS;
                } elseif ($roll < 94) {
                    $status = SubscriptionPayment::STATUS_FAILED;
                } else {
                    $status = SubscriptionPayment::STATUS_REFUNDED;
                }

                $monto = (float) $plan->precio_mensual;
                // Variación leve de “upgrade mid-cycle” ocasional
                if ($status === SubscriptionPayment::STATUS_SUCCESS && $roll % 23 === 0) {
                    $upgrade = $plans['pro'];
                    $monto = (float) $upgrade->precio_mensual;
                    $planForRow = $upgrade;
                } else {
                    $planForRow = $plan;
                }

                $comision = round($monto * self::COMMISSION_RATE, 2);
                $neto = round($monto - $comision, 2);
                $externalId = sprintf('seed_pay_%s_%04d', $attempted->format('Ym'), $seq);

                $row = [
                    'workspace_id' => $workspace->id,
                    'plan_id' => $planForRow->id,
                    'provider' => SubscriptionPayment::PROVIDER_SEED,
                    'external_id' => $externalId,
                    'monto' => $monto,
                    'moneda' => 'MXN',
                    'comision' => $status === SubscriptionPayment::STATUS_FAILED ? 0 : $comision,
                    'monto_neto' => $status === SubscriptionPayment::STATUS_FAILED ? 0 : $neto,
                    'status' => $status,
                    'monto_reembolso' => $status === SubscriptionPayment::STATUS_REFUNDED ? $monto : 0,
                    'is_renewal' => ! $isFirst,
                    'attempted_at' => $attempted,
                    'paid_at' => in_array($status, [SubscriptionPayment::STATUS_SUCCESS, SubscriptionPayment::STATUS_REFUNDED], true)
                        ? $attempted->copy()->addMinutes(2)
                        : null,
                    'failed_at' => $status === SubscriptionPayment::STATUS_FAILED
                        ? $attempted->copy()->addMinutes(1)
                        : null,
                    'refunded_at' => $status === SubscriptionPayment::STATUS_REFUNDED
                        ? $attempted->copy()->addDays(4)
                        : null,
                    'failure_code' => $status === SubscriptionPayment::STATUS_FAILED ? 'card_declined' : null,
                    'meta' => [
                        'seed' => true,
                        'period' => $attempted->format('Y-m'),
                        'plan_slug' => $planForRow->slug,
                    ],
                ];

                SubscriptionPayment::query()->create($row);
                $created++;
                $seq++;
                $isFirst = false;
                $monthCursor->addMonth();
            }
        }

        $this->command?->info("SubscriptionPaymentDemoSeeder: {$created} cobros demo ({$start->toDateString()} → {$end->toDateString()}).");
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Plan>  $plans
     * @return list<Workspace>
     */
    private function createDemoWorkspaces(User $owner, $plans): array
    {
        $names = [
            ['Demo Norte Seguros', 'demo-dash-norte'],
            ['Demo Península Brokers', 'demo-dash-peninsula'],
            ['Demo Centro Agentes', 'demo-dash-centro'],
            ['Demo Pacífico Promo', 'demo-dash-pacifico'],
            ['Demo Sureste CRM', 'demo-dash-sureste'],
            ['Demo Bajío Pro', 'demo-dash-bajio'],
            ['Demo Valle Simple', 'demo-dash-valle'],
            ['Demo Costa Operativo', 'demo-dash-costa'],
        ];

        $slugs = ['simple', 'crm', 'pro', 'crm', 'simple', 'pro', 'simple', 'crm'];
        $out = [];

        foreach ($names as $i => [$nombre, $slug]) {
            $plan = $plans[$slugs[$i]];
            $ws = Workspace::query()->create([
                'nombre' => $nombre,
                'slug' => $slug,
                'plan_id' => $plan->id,
                'owner_id' => $owner->id,
            ]);
            $out[] = $ws;
        }

        return $out;
    }

    private function ensureSubscription(Workspace $workspace, Plan $plan, Carbon $start): void
    {
        WorkspaceSubscription::query()->updateOrCreate(
            ['workspace_id' => $workspace->id],
            [
                'plan_id' => $plan->id,
                'status' => WorkspaceSubscription::STATUS_ACTIVE,
                'renewal_mode' => WorkspaceSubscription::RENEWAL_MANUAL,
                'trial_ends_at' => $start->copy()->subDays(1),
                'current_period_ends_at' => Carbon::now('America/Mexico_City')->addDays(20),
                'locked_at' => null,
                'payment_failed_at' => null,
            ]
        );

        if (! $workspace->plan_id) {
            $workspace->update(['plan_id' => $plan->id]);
        }
    }
}
