<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7F5F0">
    <meta name="description" content="{{ $description ?? 'O Dia 20 ajuda o MEI a acompanhar os prazos do DAS-MEI e da DASN-SIMEI, com lembretes e controle de pagamento.' }}">
    <meta property="og:title" content="{{ $title ?? config('app.name') }}">
    <meta property="og:description" content="{{ $description ?? 'Calendário de prazos do MEI. O DAS vence todo dia 20. A DASN-SIMEI vai até 31 de maio.' }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url('/og.png') }}">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — Prazos do MEI' }}</title>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        (function () {
            try {
                var stored = localStorage.getItem('dia20-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#1B1C19' : '#F7F5F0');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $business = $user?->businesses()->first();
    $isApp = $user && $business && !request()->routeIs('home');
    $currentYear = (int) now('America/Sao_Paulo')->format('Y');
@endphp
<body class="min-h-full" x-data>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    @if ($isApp)
        <div class="app-shell">
            <aside class="app-sidebar no-print" aria-label="Navegação principal">
                <div class="sidebar-brand">
                    <a href="{{ route('year.show', ['year' => $currentYear]) }}" class="brand-link">
                        <span class="brand-mark" aria-hidden="true">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="1" y="1" width="30" height="30" rx="3" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 10h16M8 16h8M8 22h6" stroke="currentColor" stroke-width="1.2" stroke-linecap="square"/>
                                <text x="20.5" y="24.5" font-family="'JetBrains Mono', monospace" font-size="10" font-weight="500" fill="currentColor" text-anchor="middle">20</text>
                            </svg>
                        </span>
                        <span class="sr-only">Dia 20</span>
                        <span class="brand-name" aria-hidden="true">Dia <span class="brand-num">20</span></span>
                    </a>
                </div>

                <nav class="sidebar-nav" aria-label="Principal">
                    <a class="nav-link" href="{{ route('year.show', ['year' => $currentYear]) }}" @if(request()->routeIs('year.show') || request()->routeIs('month.show') || request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M14 14h2v4h-2z" fill="currentColor" stroke="none" opacity=".25"/><rect x="14" y="14" width="3" height="3" rx="0.5"/></svg>
                        <span class="nav-label">Ano</span>
                    </a>
                    <a class="nav-link" href="{{ route('revenues.index', ['business' => $business, 'year' => $currentYear]) }}" @if(request()->routeIs('revenues.*')) aria-current="page" @endif>
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <span class="nav-label">Faturamento</span>
                    </a>
                    <a class="nav-link" href="{{ route('preferences.edit', $business) }}" @if(request()->routeIs('preferences.*')) aria-current="page" @endif>
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 7-3 7h18s-3 0-3-7"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="nav-label">Lembretes</span>
                    </a>
                    <a class="nav-link" href="{{ route('account.show') }}" @if(request()->routeIs('account.*')) aria-current="page" @endif>
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span class="nav-label">Conta</span>
                    </a>
                </nav>

                <div class="sidebar-spacer"></div>

                <div class="sidebar-meta">
                    <div class="sidebar-business">
                        <p class="sidebar-business-name" title="{{ $business->name }}">{{ $business->name }}</p>
                        <p class="sidebar-business-cnpj mono">{{ $business->maskedCnpj() }}</p>
                    </div>
                    <div class="sidebar-actions">
                        <button type="button" class="nav-link theme-toggle" @click="$store.theme.toggle()" :aria-label="$store.theme.label()" :title="$store.theme.label()">
                            <svg x-show="$store.theme.value !== 'dark'" class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                            <svg x-show="$store.theme.value === 'dark'" x-cloak class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                            <span class="nav-label" x-text="$store.theme.value === 'dark' ? 'Tema claro' : 'Tema escuro'"></span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link w-full">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                <span class="nav-label">Sair</span>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <header class="mobile-topbar no-print">
                <a href="{{ route('year.show', ['year' => $currentYear]) }}" class="brand-link">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="28" height="28" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="1" y="1" width="30" height="30" rx="3" stroke="currentColor" stroke-width="1.5"/>
                            <text x="16" y="21" font-family="'JetBrains Mono', monospace" font-size="11" font-weight="500" fill="currentColor" text-anchor="middle">20</text>
                        </svg>
                    </span>
                    <span class="sr-only">Dia 20</span>
                    <span class="brand-name" aria-hidden="true">Dia <span class="brand-num">20</span></span>
                </a>
                <div class="mobile-topbar-actions">
                    <button type="button" class="btn-ghost" @click="$store.theme.toggle()" :aria-label="$store.theme.label()" :title="$store.theme.label()">
                        <svg x-show="$store.theme.value !== 'dark'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <svg x-show="$store.theme.value === 'dark'" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    </button>
                </div>
            </header>

            <main id="conteudo" class="app-main" tabindex="-1">
                <div class="app-content">
                    @if (session('status'))
                        <div class="alert alert-success mb-6" role="status" aria-live="polite">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-error mb-6" role="alert" aria-live="assertive">
                            <p class="font-medium" style="margin-bottom:0.25rem;">Revise os campos abaixo.</p>
                            <ul style="margin:0;padding-left:1.1rem;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
                <footer class="app-footer no-print">
                    <p>O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.</p>
                </footer>
            </main>

            <nav class="mobile-nav no-print" aria-label="Navegação principal">
                <a class="mobile-nav-link" href="{{ route('year.show', ['year' => $currentYear]) }}" @if(request()->routeIs('year.show') || request()->routeIs('month.show') || request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Ano</span>
                </a>
                <a class="mobile-nav-link" href="{{ route('revenues.index', ['business' => $business, 'year' => $currentYear]) }}" @if(request()->routeIs('revenues.*')) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    <span>Faturamento</span>
                </a>
                <a class="mobile-nav-link" href="{{ route('preferences.edit', $business) }}" @if(request()->routeIs('preferences.*')) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 7-3 7h18s-3 0-3-7"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span>Lembretes</span>
                </a>
                <a class="mobile-nav-link" href="{{ route('account.show') }}" @if(request()->routeIs('account.*')) aria-current="page" @endif>
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Conta</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mobile-nav-form">
                    @csrf
                    <button type="submit" class="mobile-nav-link">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Sair</span>
                    </button>
                </form>
            </nav>
        </div>
    @else
        <div class="public-shell">
            <header class="public-header no-print">
                <div class="public-header-inner">
                    <a href="{{ $user ? route('dashboard') : route('home') }}" class="brand-link">
                        <span class="brand-mark" aria-hidden="true">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="1" y="1" width="30" height="30" rx="3" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 10h16M8 16h8M8 22h6" stroke="currentColor" stroke-width="1.2" stroke-linecap="square"/>
                                <text x="20.5" y="24.5" font-family="'JetBrains Mono', monospace" font-size="10" font-weight="500" fill="currentColor" text-anchor="middle">20</text>
                            </svg>
                        </span>
                        <span class="sr-only">Dia 20</span>
                        <span class="brand-name" aria-hidden="true">Dia <span class="brand-num">20</span></span>
                    </a>
                    <div class="public-header-actions">
                        <button type="button" class="btn-ghost theme-toggle" @click="$store.theme.toggle()" :aria-label="$store.theme.label()" :title="$store.theme.label()">
                            <svg x-show="$store.theme.value !== 'dark'" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                            <svg x-show="$store.theme.value === 'dark'" x-cloak width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        </button>
                        @auth
                            <a class="btn btn-secondary btn-sm" href="{{ route('dashboard') }}">Ir para o painel</a>
                            <form method="POST" action="{{ route('logout') }}" style="display:inline">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">Sair</button>
                            </form>
                        @else
                            @unless(request()->routeIs('login'))
                                <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Entrar</a>
                            @endunless
                            @unless(request()->routeIs('register'))
                                <a class="btn btn-sm" href="{{ route('register') }}">Criar conta</a>
                            @endunless
                        @endauth
                    </div>
                </div>
            </header>

            <main id="conteudo" class="public-main" tabindex="-1">
                @if (session('status'))
                    <div class="container-page" style="margin-top:1rem;">
                        <div class="alert alert-success" role="status" aria-live="polite">{{ session('status') }}</div>
                    </div>
                @endif
                @if ($errors->any() && !request()->routeIs('home'))
                    <div class="container-page" style="margin-top:1rem;">
                        <div class="alert alert-error" role="alert" aria-live="assertive">
                            <p class="font-medium" style="margin-bottom:0.25rem;">Revise os campos abaixo.</p>
                            <ul style="margin:0;padding-left:1.1rem;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>

            <footer class="site-footer no-print">
                <div class="public-header-inner footer-inner">
                    <p class="footer-brand"><span class="font-display" style="font-size:1.125rem;">Dia 20</span> <span class="muted">· prazos do MEI</span></p>
                    <p class="footer-note">O Dia 20 não substitui o PGMEI nem um contador. Confira sempre no portal oficial.</p>
                </div>
            </footer>
        </div>
    @endif

    {{-- Global confirm modal (desfazer / ações destrutivas simples) --}}
    <div x-data="confirmDialog()"
         @dia20-confirm.window="openDialog($event.detail)"
         @keydown.escape.window="if(open) closeDialog()">
        <dialog x-ref="dialog" class="modal-backdrop" aria-labelledby="confirm-dialog-title" @cancel="onCancel($event)" @click="if($event.target === $refs.dialog) closeDialog()">
            <div class="modal-panel">
                <button type="button" class="btn-ghost modal-close" @click="closeDialog()" aria-label="Fechar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <h2 id="confirm-dialog-title" class="modal-title" x-text="title"></h2>
                <div class="modal-body">
                    <p x-text="message"></p>
                </div>
                <form :action="action" method="POST" style="margin:0;">
                    @csrf
                    <template x-if="method === 'DELETE'"><input type="hidden" name="_method" value="DELETE"></template>
                    <template x-if="method === 'PUT'"><input type="hidden" name="_method" value="PUT"></template>
                    <template x-for="(value, key) in fields" :key="key">
                        <input type="hidden" :name="key" :value="value">
                    </template>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" @click="closeDialog()" x-text="cancelLabel"></button>
                        <button type="submit" class="btn" :class="danger ? 'btn-danger-solid' : ''" data-autofocus x-text="confirmLabel"></button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>

    {{-- Global mark-as-paid modal --}}
    <div x-data="payDialog()"
         @dia20-pay.window="openPay($event.detail)"
         @keydown.escape.window="if(open) closeDialog()">
        <dialog x-ref="dialog" class="modal-backdrop" aria-labelledby="pay-dialog-title" @cancel="onCancel($event)" @click="if($event.target === $refs.dialog) closeDialog()">
            <div class="modal-panel">
                <button type="button" class="btn-ghost modal-close" @click="closeDialog()" aria-label="Fechar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <p class="mono" style="font-size:0.75rem;letter-spacing:0.06em;text-transform:uppercase;color:var(--color-slate-meta);margin-bottom:0.5rem;">Registro de pagamento</p>
                <h2 id="pay-dialog-title" class="modal-title" x-text="label"></h2>
                <div class="modal-body">
                    <p>Informe a data do pagamento. O valor é opcional — anote se quiser guardar quanto pagou.</p>
                </div>
                <form :action="action" method="POST" style="margin-top:1.25rem;">
                    @csrf
                    <input type="hidden" name="kind" :value="kind">
                    <input type="hidden" name="competence" :value="competence">
                    <input type="hidden" name="amount_cents" :value="amountCents">
                    <div class="field">
                        <label for="pay_paid_on">Data do pagamento <span aria-hidden="true">*</span></label>
                        <input id="pay_paid_on" x-ref="paidOn" name="paid_on" type="date" x-model="paidOn" required>
                    </div>
                    <div class="field">
                        <label for="pay_amount_brl">Valor pago (opcional)</label>
                        <input id="pay_amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)">
                        <p class="field-hint">Em reais. Deixe em branco se não quiser anotar.</p>
                    </div>
                    <div class="field">
                        <label for="pay_note">Observação (opcional)</label>
                        <textarea id="pay_note" name="note" rows="2" maxlength="1000" x-model="note" placeholder="Ex.: pago pelo app do banco"></textarea>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" @click="closeDialog()">Cancelar</button>
                        <button type="submit" class="btn" data-autofocus-confirm>Confirmar pagamento</button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>
</body>
</html>
