<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMethodPermission
{
    public function handle(Request $request, Closure $next, string $metodo): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $matrizPermisos = [
            'administrador' => [
                'registrarInsumo',
                'consultarReporteCostos',
                'pagarInsumo',
                'verificarAutorizacionCierre',
            ],
            'tecnico' => [
                'registrarInsumo',
                'consultarReporteCostos',
            ],
            'analista_financiero' => [
                'pagarInsumo',
                'verificarAutorizacionCierre',
            ],
            'supervisor_mantenimiento' => [
                'consultarReporteCostos',
                'verificarAutorizacionCierre',
            ],
        ];

        $permitidos = $matrizPermisos[$user->role] ?? [];

        if (!in_array($metodo, $permitidos, true)) {
            return response()->json([
                'error' => 'Permisos insuficientes para ejecutar este método'
            ], 403);
        }

        return $next($request);
    }
}
