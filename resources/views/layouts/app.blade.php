<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#18181B">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? config('app.name') }}</title>
    <style>
        body { font-family: sans-serif; margin: 0; color: #18181b; background: #f7f5f0; }
        .wrap { max-width: 1100px; margin: 0 auto; padding: 24px; }
        header { border-bottom: 1px solid #e4e2dd; background: #fff; }
        header .wrap { display: flex; gap: 16px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
        nav a, nav button { margin-right: 12px; }
        a { color: #18181b; }
        .card { background: #fff; border: 1px solid #e4e2dd; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .muted { color: #64748b; }
        .danger { color: #c2410c; }
        .ok { color: #15803d; }
        .warn { color: #b45309; }
        label { display: block; margin-top: 12px; margin-bottom: 4px; }
        input, select, textarea { width: 100%; max-width: 420px; padding: 8px; border: 1px solid #e4e2dd; border-radius: 4px; font: inherit; }
        button, .btn { display: inline-block; padding: 8px 14px; border: 1px solid #18181b; background: #18181b; color: #f7f5f0; border-radius: 4px; cursor: pointer; font: inherit; text-decoration: none; }
        .btn-secondary { background: #fff; color: #18181b; }
        .status { padding: 10px 12px; background: #fff; border: 1px solid #e4e2dd; border-left: 4px solid #15803d; margin-bottom: 16px; }
        .errors { padding: 10px 12px; background: #fff; border: 1px solid #e4e2dd; border-left: 4px solid #c2410c; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border-bottom: 1px solid #e4e2dd; text-align: left; vertical-align: top; }
        .badge { display: inline-block; padding: 2px 8px; border: 1px solid #64748b; border-radius: 4px; font-size: 12px; text-transform: uppercase; }
        .badge-paid { color: #15803d; border-color: #15803d; }
        .badge-overdue { color: #c2410c; border-color: #c2410c; }
        .badge-soon { color: #b45309; border-color: #b45309; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        footer { margin-top: 32px; padding: 16px 0; border-top: 1px solid #e4e2dd; font-size: 14px; color: #64748b; }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <div><a href="{{ auth()->check() ? route('dashboard') : route('home') }}" style="text-decoration:none;font-weight:700;">Dia 20</a></div>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Painel</a>
                @if(auth()->user()->businesses()->exists())
                    <a href="{{ route('preferences.edit', auth()->user()->businesses()->first()) }}">Lembretes</a>
                @endif
                <a href="{{ route('account.show') }}">Conta</a>
                <form method="POST" action="{{ route('logout') }}" style="display:inline">
                    @csrf
                    <button type="submit" class="btn-secondary">Sair</button>
                </form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}">Criar conta</a>
            @endauth
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    {{ $slot ?? '' }}
    @yield('content')
</main>
<footer>
    <div class="wrap">
        O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.
    </div>
</footer>
<script src="/js/app.js" defer></script>
</body>
</html>
