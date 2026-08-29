<?php

namespace App\Http\Controllers\Auth;
use Illuminate\Support\Str; 
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Mail\LoginOtpMail;

class OtpController extends Controller
{
    // Paso 1: Generar código y enviar correo
    public function requestOtp(Request $request)
    {
        $request->validate([
            // AQUÍ ESTÁ EL CAMBIO: Le decimos que busque en la columna institutional_email
            'email' => 'required|email|exists:users,institutional_email'
        ], [
            'email.exists' => 'Este correo institucional no está registrado en el sistema.'
        ]);

        // Generar un código de 6 caracteres (letras mayúsculas y números)
        $code = strtoupper(Str::random(6));

        // Guardar en caché por 5 minutos
        Cache::put('otp_' . $request->email, $code, now()->addMinutes(5));

        Mail::to($request->email)->send(new LoginOtpMail($code));

        return back()->with('status', 'Código enviado a tu correo institucional.');
    }

    // Paso 2: Verificar e Iniciar Sesión
  public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6' 
        ]);

        $cachedCode = Cache::get('otp_' . $request->email);

        // --- MODO DESARROLLO: Código maestro para el equipo ---
        // Verifica si están en local y si el código ingresado es 123456
        $isMasterCode = app()->environment('local') && $request->code === '123456';

        // Si NO es el código maestro, hace la validación normal estricta
        if (!$isMasterCode && (!$cachedCode || strtoupper($cachedCode) !== strtoupper($request->code))) {
            return back()->withErrors([
                'code' => 'El código de seguridad es incorrecto o ha expirado.'
            ]);
        }
        // ------------------------------------------------------

        $user = User::where('institutional_email', $request->email)->first();
        Auth::login($user);

        Cache::forget('otp_' . $request->email);

        if ($user->hasRole('admin') || $user->hasRole('librarian')) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('dashboard');
    }
}