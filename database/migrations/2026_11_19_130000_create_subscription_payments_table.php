<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobros del negocio GSEA (planes SaaS por promotoría).
 * Alimenta el dashboard financiero/operativo del proyecto integrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('planes')->nullOnDelete();

            /** stripe | manual | seed_demo */
            $table->string('provider', 32)->default('stripe');
            $table->string('external_id', 191)->nullable()->index();

            $table->decimal('monto', 12, 2);
            $table->char('moneda', 3)->default('MXN');
            $table->decimal('comision', 12, 2)->default(0);
            $table->decimal('monto_neto', 12, 2)->default(0);

            /** pending | success | failed | refunded */
            $table->string('status', 20)->index();

            /** Monto reembolsado (0 si no aplica; = monto si status=refunded completo). */
            $table->decimal('monto_reembolso', 12, 2)->default(0);

            $table->boolean('is_renewal')->default(false);
            $table->timestamp('attempted_at')->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->string('failure_code', 64)->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['workspace_id', 'status', 'attempted_at']);
            $table->index(['plan_id', 'status', 'paid_at']);
            $table->unique(['provider', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
