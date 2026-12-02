<?php

namespace App\Http\Middleware;

use App\Models\IntegrationApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticación por header X-API-Key para APIs de listados externos (estilo BalamCore).
 */
class AuthenticateIntegrationApiKey
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $plain = (string) $request->header('X-API-Key', '');

        if ($plain === '') {
            return response()->json([
                'success' => false,
                'message' => 'Falta la API key.',
            ], 401);
        }

        $apiKey = IntegrationApiKey::findByPlainKey($plain);

        if (! $apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'API key incorrecta, revocada o inexistente.',
            ], 401);
        }

        if (! $apiKey->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'API key revocada o expirada.',
            ], 401);
        }

        if ($ability !== null && $ability !== '' && ! $apiKey->hasAbility($ability)) {
            return response()->json([
                'success' => false,
                'message' => 'La key no tiene permiso para este listado o no tiene workspace asociado.',
            ], 403);
        }

        if (! $apiKey->workspace_id) {
            return response()->json([
                'success' => false,
                'message' => 'La key no tiene permiso para este listado o no tiene workspace asociado.',
            ], 403);
        }

        $apiKey->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->attributes->set('integration_api_key', $apiKey);
        $request->attributes->set('integration_workspace_id', (int) $apiKey->workspace_id);

        return $next($request);
    }
}
