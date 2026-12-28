<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiModuleAccess
{
    public function handle(Request $request, Closure $next, string $modules): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Authentification requise.',
            ], 401);
        }

        $keys = array_values(array_filter(array_map('trim', explode(',', $modules))));

        foreach ($keys as $module) {
            if ($user->canAccessModule($module)) {
                return $next($request);
            }
        }

        return response()->json([
            'ok' => false,
            'message' => 'Vous n\'avez pas accès à ce module.',
        ], 403);
    }
}
