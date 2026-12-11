<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · SGHC</title>
    <style>
        body { font: 1rem system-ui, sans-serif; color: #172938; background: #f3f6f8; margin: 0; padding: 1rem; }
        main { max-width: 52rem; margin: 2rem auto; padding: clamp(1rem, 4vw, 2rem); background: white; border: 1px solid #d8e1e6; border-radius: .75rem; overflow-wrap: anywhere; }
        nav { display: flex; flex-wrap: wrap; gap: .9rem; margin-bottom: 1.5rem; }
        a { color: #14546b; }
        label { display: block; font-weight: 600; }
        input, select, textarea { box-sizing: border-box; display: block; width: 100%; margin: .25rem 0 1rem; padding: .55rem; font: inherit; }
        button, .accion { display: inline-block; border: 0; border-radius: .35rem; background: #14546b; color: white; padding: .65rem .9rem; font: inherit; text-decoration: none; cursor: pointer; }
        button:disabled { opacity: .65; cursor: default; }
        ul { padding-inline-start: 1.5rem; }
        li { margin-block: .5rem; }
        dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: 1rem; }
        dt { font-weight: 600; }
        dd { margin: .2rem 0 0; }
        section { margin-top: 1.5rem; border-top: 1px solid #d8e1e6; }
    </style>
</head>
<body>
<main>
    <nav aria-label="Navegación del SGHC">
        <a href="{{ route('sghc.inicio') }}">Inicio</a>
        <a href="{{ route('pacientes.index') }}">Pacientes</a>
    </nav>

    <h1>@yield('title')</h1>

    @if (session('estado'))
        <p role="status">{{ session('estado') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @yield('content')
</main>
</body>
</html>
