<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveStudent
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'No has iniciado sesión.',
            ], 401);
        }

        if (
            !$user->enable ||
            (int) $user->id_rol !== 6 ||
            !$user->student ||
            !$user->tokenCan('student')
        ) {
            return response()->json([
                'message' => 'No tienes acceso a este recurso.',
            ], 403);
        }

        return $next($request);
    }
}
