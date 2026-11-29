<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MobilePasswordController extends Controller
{
    // Solicitar recuperación de contraseña.
    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            Password::broker('users')->sendResetLink(
                [
                    'email' => $validated['email'],
                    'enable' => true,
                    'id_rol' => 6,
                    fn ($query) => $query->whereHas('student'),
                ],
                function (User $user, string $token) {

                    $url = rtrim(config('app.url'), '/') .
                        route('password.reset', [
                            'token' => $token,
                            'email' => $user->email,
                        ], false);

                    Mail::raw(
                        "Recibimos una solicitud para restablecer tu contraseña de Kanvu.\n\n" .
                        "Abre el siguiente enlace:\n" .
                        $url . "\n\n" .
                        "El enlace expirará en 60 minutos.\n\n" .
                        "Si no solicitaste este cambio, ignora este correo.",
                        function ($message) use ($user) {
                            $message->to($user->email)
                                ->subject('Recuperación de contraseña - Kanvu');
                        }
                    );
                }
            );
        } catch (\Throwable $error) {
            Log::error('Error al procesar recuperación de contraseña.', [
                'type' => get_class($error),
            ]);
        }

        return response()->json([
            'message' => 'Si el correo está registrado y la cuenta está activa, recibirás un enlace para restablecer tu contraseña.',
        ]);
    }

    // Mostrar formulario de recuperación.
    public function showResetForm(Request $request, string $token)
    {
        $email = $request->query('email', '');

        abort_unless(is_string($email), 400);

        return response()->view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ])->header('Cache-Control', 'no-store')
          ->header('Referrer-Policy', 'no-referrer');
    }

    // Restablecer la contraseña.
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('La contraseña es demasiado larga.');
                    }
                },
            ],
        ], [
            'password.required' => 'Introduce una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $status = DB::transaction(function () use ($validated) {

            // Evitar que el mismo token se utilice simultáneamente.
            $resetToken = DB::table('password_reset_tokens')
                ->where('email', $validated['email'])
                ->lockForUpdate()
                ->first();

            if (!$resetToken) {
                return Password::INVALID_TOKEN;
            }

            return Password::broker('users')->reset(
                [
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'token' => $validated['token'],
                    'enable' => true,
                    'id_rol' => 6,
                    fn ($query) => $query->whereHas('student'),
                ],
                function (User $user, string $password) {

                    // El modelo User ya cifra la contraseña.
                    $user->password = $password;

                    $user->setRememberToken(Str::random(60));

                    $user->save();

                    // Invalidar las sesiones móviles anteriores.
                    $user->tokens()->delete();

                    event(new PasswordReset($user));
                }
            );
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => 'El enlace no es válido o ha expirado. Solicita uno nuevo.',
            ]);
        }

        return response()->view('auth.reset-password', [
            'success' => true,
        ])->header('Cache-Control', 'no-store')
          ->header('Referrer-Policy', 'no-referrer');
    }
}