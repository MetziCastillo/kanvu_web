<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RecoveryCodeMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordRecoveryController extends Controller
{
    public function sendCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['success' => true, 'email' => $request->email]);
        }

        if (!$user->enable) {
            return response()->json([
                'errors' => ['email' => ['Tu cuenta está deshabilitada. Contacta a soporte.']]
            ], 422);
        }

        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'recovery_code' => $code,
            'recovery_code_expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($user->email)->send(new RecoveryCodeMail($code));

        return response()->json(['success' => true, 'email' => $user->email]);
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (
            !$user ||
            $user->recovery_code !== $request->code ||
            !$user->recovery_code_expires_at ||
            $user->recovery_code_expires_at->isPast()
        ) {
            return response()->json([
                'errors' => ['code' => ['Código inválido o expirado.']]
            ], 422);
        }

        session(['verified_recovery_email' => $user->email, 'verified_code' => $request->code]);

        return response()->json(['success' => true]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $email = session('verified_recovery_email');
        $code = session('verified_code');

        if (!$email || !$code) {
            return response()->json([
                'errors' => ['general' => ['Sesión expirada. Vuelve a empezar.']]
            ], 422);
        }

        $user = User::where('email', $email)->first();

        if (
            !$user ||
            $user->recovery_code !== $code ||
            !$user->recovery_code_expires_at ||
            $user->recovery_code_expires_at->isPast()
        ) {
            return response()->json([
                'errors' => ['general' => ['Código inválido o expirado.']]
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
            'recovery_code' => null,
            'recovery_code_expires_at' => null,
        ]);

        session()->forget(['verified_recovery_email', 'verified_code']);

        return response()->json(['success' => true]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'errors' => ['current_password' => ['La contraseña actual no es correcta.']]
            ], 422);
        }

        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'errors' => ['new_password' => ['La nueva contraseña debe ser diferente a la actual.']]
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json(['success' => true]);
    }
}
