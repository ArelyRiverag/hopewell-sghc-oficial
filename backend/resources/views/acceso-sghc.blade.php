<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Acceso al SGHC</title>
    <style>
        body { font: 1rem system-ui, sans-serif; color: #172938; background: #f3f6f8; margin: 0; padding: 2rem 1rem; }
        main { max-width: 30rem; margin: 3rem auto; padding: 2rem; background: white; border: 1px solid #d8e1e6; border-radius: .75rem; }
        label, input { display: block; }
        input { box-sizing: border-box; width: 100%; margin: .25rem 0 1rem; padding: .6rem; font: inherit; }
        button { border: 0; border-radius: .35rem; background: #14546b; color: white; padding: .65rem .9rem; font: inherit; cursor: pointer; }
        form + form { margin-top: 1rem; }
    </style>
</head>
<body>
<main>
    <h1>Acceso al SGHC</h1>
    @foreach ($errors->all() as $error)
        <p role="alert">{{ $error }}</p>
    @endforeach
    @if (session('estado'))
        <p role="status">{{ session('estado') }}</p>
    @endif
    @if (isset($token))
        <form method="POST" action="{{ route('sghc.verificacion.confirmar', ['token' => $token]) }}">
            @csrf
            <button>Confirmar mi correo</button>
        </form>
    @elseif (isset($cuenta))
        @if ($cuenta->estado_cuenta === 'ACTIVA' && $cuenta->correo_verificado)
            <p>Tu cuenta está activa y el correo está verificado.</p>
            @can('gestionar-pacientes')
                <p><a href="{{ route('pacientes.index') }}">Pacientes</a></p>
            @endcan
            @can('gestionar-padecimientos')
                <p><a href="{{ route('padecimientos.index') }}">Catálogo de padecimientos</a></p>
            @endcan
            @can('gestionar-medicos')
                <p><a href="{{ route('medicos.index') }}">Médicos</a></p>
            @endcan
            @can('gestionar-especialidades')
                <p><a href="{{ route('especialidades.index') }}">Catálogo de especialidades</a></p>
            @endcan
            @can('gestionar-sedes')
                <p><a href="{{ route('sedes.index') }}">Sedes y consultorios</a></p>
            @endcan
            @can('gestionar-citas')
                <p><a href="{{ route('citas.index') }}">Agenda de citas</a></p>
            @endcan
            @can('gestionar-reportes')
                <p><a href="{{ route('reportes.index') }}">Reportes clínicos</a></p>
            @endcan
            @can('consultar-auditoria')
                <p><a href="{{ route('auditoria.index') }}">Bitácora de auditoría</a></p>
            @endcan
        @else
            <p>Verifica tu correo para activar la cuenta.</p>
            <form method="POST" action="{{ route('sghc.verificacion.enviar') }}">
                @csrf
                <button>Enviar enlace de verificación</button>
            </form>
        @endif
    @else
        <form method="POST" action="{{ route('sghc.entrar') }}">
            @csrf
            <label for="correo">Correo</label>
            <input id="correo" name="correo" type="email" autocomplete="username" required>
            <label for="contrasena">Contraseña</label>
            <input id="contrasena" name="contrasena" type="password" autocomplete="current-password" required>
            <button>Entrar</button>
        </form>
    @endif
    @auth
        <form method="POST" action="{{ route('sghc.salir') }}">
            @csrf
            <button>Cerrar sesión</button>
        </form>
    @endauth
</main>
</body>
</html>
