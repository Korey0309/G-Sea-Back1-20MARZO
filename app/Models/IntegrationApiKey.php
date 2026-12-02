<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class IntegrationApiKey extends Model
{
    public const ABILITY_LISTADOS_FOLIOS = 'listados.folios';

    protected $fillable = [
        'workspace_id',
        'name',
        'key_prefix',
        'key_hash',
        'abilities',
        'revoked_at',
        'expires_at',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'revoked_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasAbility(string $ability): bool
    {
        $abilities = $this->abilities;
        if (! is_array($abilities) || $abilities === []) {
            return false;
        }

        return in_array($ability, $abilities, true) || in_array('*', $abilities, true);
    }

    /**
     * @return array{plain: string, model: self}
     */
    public static function issue(int $workspaceId, string $name, array $abilities = [self::ABILITY_LISTADOS_FOLIOS]): array
    {
        $plain = 'gsea_live_'.Str::random(40);
        $prefix = substr($plain, 0, 12);

        $model = static::query()->create([
            'workspace_id' => $workspaceId,
            'name' => $name,
            'key_prefix' => $prefix,
            'key_hash' => hash('sha256', $plain),
            'abilities' => array_values($abilities),
        ]);

        return ['plain' => $plain, 'model' => $model];
    }

    public static function findByPlainKey(string $plain): ?self
    {
        $plain = trim($plain);
        if ($plain === '') {
            return null;
        }

        $prefix = substr($plain, 0, 12);

        return static::query()
            ->where('key_prefix', $prefix)
            ->where('key_hash', hash('sha256', $plain))
            ->first();
    }
}
