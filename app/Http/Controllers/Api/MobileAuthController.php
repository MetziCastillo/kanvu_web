<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MobileAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $credentials['email'])
            ->first();

        // Verificar correo y contraseña
        if (!$user || !Hash::check(
            $credentials['password'],
            $user->password
        )) {
            return response()->json([
                'message' => 'Correo o contraseña incorrectos.',
            ], 401);
        }

        // Verificar que la cuenta esté habilitada
        if (!$user->enable) {
            return response()->json([
                'message' => 'Tu cuenta está deshabilitada.',
            ], 403);
        }

        // Permitir únicamente estudiantes
        if ((int) $user->id_rol !== 6 || !$user->student) {
            return response()->json([
                'message' => 'No tienes acceso a la aplicación móvil.',
            ], 403);
        }

        // Generar token válido durante 7 días
        $token = $user->createToken(
            $credentials['device_name'],
            ['student'],
            now()->addDays(7)
        )->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userData($user),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'id_rol' => $user->id_rol,
            'role' => $user->role?->name,
            'student' => [
                'id' => $user->student?->id,
                'matricula' => $user->student?->matricula,
            ],
        ];
    }
}