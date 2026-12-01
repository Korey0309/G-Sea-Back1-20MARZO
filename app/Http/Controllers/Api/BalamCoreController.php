<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BalamCore\BalamCoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BalamCoreController extends Controller
{
    public function index(
        Request $request,
        BalamCoreService $balamCoreService
    ): JsonResponse {
        $workspaceId = (int) $request->user()?->current_workspace_id;
        $allowedWorkspaceId = (int) config('services.balamcore.workspace_id');

        if ($allowedWorkspaceId <= 0 || $workspaceId !== $allowedWorkspaceId) {
            return response()->json([
                'success' => false,
                'message' => 'Este workspace no tiene acceso a BalamCore.',
            ], 403);
        }

        try {
            $polizas = $balamCoreService->getPolizas();

            return response()->json([
                'success' => true,
                'total' => count($polizas),
                'data' => $polizas,
                'consultado_at' => now()->toIso8601String(),
            ])->header('Cache-Control', 'private, no-store');

        } catch (Throwable $e) {
            Log::warning('Error al consultar BalamCore', [
                'exception_type' => get_class($e),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible consultar las pólizas de BalamCore.',
            ], 502);
        }
    }
}
