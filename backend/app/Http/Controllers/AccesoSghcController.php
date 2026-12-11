<?php

namespace App\Http\Controllers;

use App\Models\CuentaUsuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AccesoSghcController extends Controller
{
    public function entrar(Request $request)
    {
        $datos = $request->validate(['correo' => 'required|email|max:255', 'contrasena' => 'required|string|max:255']);

        if (! Auth::attemptWhen([
            'correo_electronico' => mb_strtolower(trim($datos['correo'])),
            'password' => $datos['contrasena'],
        ], fn (CuentaUsuario $cuenta) => in_array($cuenta->estado_cuenta, ['ACTIVA', 'PENDIENTE_VERIFICACION'], true))) {
            return back()->withErrors(['correo' => 'No se pudo iniciar sesión con esos datos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('sghc.inicio'));
    }

    public function inicio(Request $request)
    {
        $cuenta = $request->user();
        abort_if($cuenta->estado_cuenta === 'INACTIVA', 403);

        return view('acceso-sghc', ['cuenta' => $cuenta]);
    }

    public function enviar(Request $request)
    {
        $usuario = $request->user();
        $token = bin2hex(random_bytes(32));

        $correo = DB::transaction(function () use ($usuario, $token) {
            $cuenta = CuentaUsuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            abort_unless($cuenta->estado_cuenta === 'PENDIENTE_VERIFICACION', 403);

            $pendientes = DB::table('token_verificacion_correo')
                ->where('id_usuario', $cuenta->getKey())
                ->whereNull('fecha_utilizacion')
                ->where('fecha_expiracion', '>', now());

            $anterior = (clone $pendientes)->orderByDesc('id_verificacion')->first();
            $pendientes->update(['fecha_expiracion' => now()]);

            DB::table('token_verificacion_correo')->insert([
                'id_usuario' => $cuenta->getKey(),
                'correo_destino' => $cuenta->correo_electronico,
                'token_hash' => hash('sha256', $token),
                'fecha_expiracion' => now()->addMinutes(30),
                'intentos_reenvio' => $anterior ? $anterior->intentos_reenvio + 1 : 0,
            ]);

            return $cuenta->correo_electronico;
        });

        $enlace = route('sghc.verificacion.formulario', ['token' => $token]);

        Mail::raw("Abre este enlace e inicia sesión si se te solicita. Luego confirma tu correo. El enlace vence en 30 minutos.\n\n".$enlace,
            fn ($mensaje) => $mensaje->to($correo)->subject('Verifica tu correo del SGHC'));

        return back()->with('estado', 'Se generó el correo de verificación.');
    }

    public function confirmar(Request $request, string $token)
    {
        $activada = DB::transaction(function () use ($request, $token) {
            $cuenta = CuentaUsuario::query()->lockForUpdate()->findOrFail($request->user()->getKey());

            if ($cuenta->estado_cuenta === 'ACTIVA' && $cuenta->correo_verificado) {
                return false;
            }

            abort_unless($cuenta->estado_cuenta === 'PENDIENTE_VERIFICACION', 403, 'Esta cuenta no está pendiente de verificación.');

            $ahora = now();
            $actualizado = DB::table('token_verificacion_correo')
                ->where('id_usuario', $cuenta->getKey())
                ->where('correo_destino', $cuenta->correo_electronico)
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('fecha_utilizacion')
                ->where('fecha_expiracion', '>', $ahora)
                ->update(['fecha_utilizacion' => $ahora]);

            abort_unless($actualizado === 1, 422, 'El enlace no es válido o ya venció.');

            $cuenta->correo_verificado = true;
            $cuenta->fecha_verificacion_correo = $ahora;
            $cuenta->estado_cuenta = 'ACTIVA';
            $cuenta->save();

            DB::table('accion')->insertOrIgnore(['nombre_accion' => 'VERIFICAR_CORREO']);
            DB::table('auditoria')->insert([
                'id_usuario' => $cuenta->getKey(),
                'id_modulo' => DB::table('modulo')->where('codigo_modulo', 'M01')->value('id_modulo'),
                'id_accion' => DB::table('accion')->where('nombre_accion', 'VERIFICAR_CORREO')->value('id_accion'),
                'detalle_accion' => 'Verificación del correo de acceso al SGHC',
                'entidad_afectada' => 'cuenta_usuario',
                'id_registro_afectado' => $cuenta->getKey(),
                'ip_origen' => $request->ip(),
            ]);

            return true;
        });

        return redirect()->route('sghc.inicio')->with('estado', $activada
            ? 'Correo verificado. Tu cuenta está activa.'
            : 'Tu correo ya estaba verificado y tu cuenta está activa.');
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
