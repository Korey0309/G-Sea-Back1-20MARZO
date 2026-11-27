<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cobro de suscripción GSEA (ingreso del negocio SaaS).
 */
class SubscriptionPayment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const PROVIDER_STRIPE = 'stripe';

    public const PROVIDER_MANUAL = 'manual';

    public const PROVIDER_SEED = 'seed_demo';

    protected $fillable = [
        'workspace_id',
        'plan_id',
        'provider',
        'external_id',
        'monto',
        'moneda',
        'comision',
        'monto_neto',
        'status',
        'monto_reembolso',
        'is_renewal',
        'attempted_at',
        'paid_at',
        'failed_at',
        'refunded_at',
        'failure_code',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'comision' => 'decimal:2',
            'monto_neto' => 'decimal:2',
            'monto_reembolso' => 'decimal:2',
            'is_renewal' => 'boolean',
            'attempted_at' => 'datetime',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'refunded_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function scopeSuccessful($query)
    {
        return $query->where('status', self::STATUS_SUCCESS);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeRefunded($query)
    {
        return $query->where('status', self::STATUS_REFUNDED);
    }
}
