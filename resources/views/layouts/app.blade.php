<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F6F3EE">
    <meta name="description" content="{{ $description ?? __('O Dia 20 ajuda o MEI a acompanhar o próximo vencimento do DAS-MEI, o teto de faturamento, a DASN-SIMEI e o Imposto de Renda sem susto.') }}">
    <meta property="og:title" content="{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — '.__('O próximo vencimento do MEI, sem susto') }}">
    <meta property="og:description" content="{{ $description ?? __('O DAS vence todo dia 20. Acompanhe vencimentos, teto MEI, DASN e fluxo de caixa em um só lugar.') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url('/og.png') }}">
    <meta property="og:locale" content="{{ ['pt_BR' => 'pt_BR', 'es' => 'es_ES'][app()->getLocale()] ?? 'en_US' }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — '.__('O próximo vencimento do MEI, sem susto') }}</title>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        (function () {
            try {
                var stored = localStorage.getItem('dia20-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#181614' : '#F6F3EE');
            } catch (e) {}
        })();
    </script>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        window.dia20I18n = @js(collect([
            'Usar tema claro', 'Usar tema escuro', 'Confirmar', 'Cancelar', 'Marcar como pago',
            'Não foi possível consultar o CNPJ.', 'situação :status', 'Sem conexão. Preencha os dados manualmente.',
            '32% do faturamento (serviços)', '8% do faturamento (comércio)', '16% do faturamento (transporte de passageiros)',
            'Acima de R$ 200.000,00 em rendimentos isentos', 'Acima do limite de :value', 'Abaixo do limite de :value',
            ' — isso também obriga a declarar o IRPF. Confira com um contador.',
            ' — por este critério, a declaração do IRPF é obrigatória. Confira com um contador.',
            ' — por este critério, a declaração não é obrigatória. Some outras rendas tributáveis antes de decidir.',
        ])->mapWithKeys(fn (string $key) => [$key => __($key)]));
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $navBusiness = $user?->businesses()->first();
    $currentYear = (int) now('America/Sao_Paulo')->format('Y');

    $item = fn (string $label, string $icon, string $href, array $routes) => [
        'label' => $label, 'icon' => $icon, 'href' => $href, 'active' => request()->routeIs(...$routes),
    ];
    $primary = $navBusiness ? [
        $item(__('Início'), 'home', route('home'), ['home']),
        $item('DAS', 'calendar', route('year.show', ['year' => $currentYear]), ['year.show', 'month.show', 'dashboard']),
        $item(__('Faturamento'), 'chart', route('revenues.index', ['business' => $navBusiness, 'year' => $currentYear]), ['revenues.*']),
        $item(__('Financeiro'), 'wallet', route('financial.index', ['business' => $navBusiness, 'year' => $currentYear]), ['financial.*']),
        $item('DASN', 'file-check', route('dasn.show', ['business' => $navBusiness, 'year' => $currentYear]), ['dasn.*']),
    ] : [];
    $more = $navBusiness ? [
        $item(__('Notas fiscais'), 'receipt', route('invoices.index', ['business' => $navBusiness]), ['invoices.*']),
        $item(__('Documentos'), 'folder', route('documents.index', ['business' => $navBusiness]), ['documents.*']),
        $item(__('Consulta CNPJ'), 'search', route('cnpj.consultation', ['business' => $navBusiness]), ['cnpj.consultation*']),
        $item(__('Relatórios'), 'report', route('reports.index', ['business' => $navBusiness]), ['reports.*']),
        $item(__('Simulador'), 'calculator', route('simulator.show'), ['simulator.*']),
        $item(__('Imposto de Renda'), 'percent', route('tax.show', ['business' => $navBusiness, 'year' => $currentYear]), ['tax.*']),
        $item(__('Parcelamento'), 'layers', route('installments.show', ['business' => $navBusiness]), ['installments.*']),
    ] : [];
    $initials = $user ? mb_strtoupper(collect(preg_split('/\s+/', trim($user->name)) ?: [])->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('')) : '';
@endphp
<body x-data class="{{ $navBusiness ? 'com-shell' : '' }}">
    <a class="skip-link" href="#conteudo">{{ __('Pular para o conteúdo') }}</a>

    <div class="{{ $navBusiness ? 'shell' : '' }}">
        @if ($navBusiness)
            <aside class="lateral-nav no-print">
                <a class="logo" href="{{ route('year.show', ['year' => $currentYear]) }}">Dia <b>20</b></a>
                <nav aria-label="{{ __('Navegação principal') }}">
                    @foreach ($primary as $link)
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif><x-icon :name="$link['icon']" />{{ $link['label'] }}</a>
                    @endforeach
                    <p class="grupo">{{ __('Mais') }}</p>
                    @foreach ($more as $link)
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif><x-icon :name="$link['icon']" />{{ $link['label'] }}</a>
                    @endforeach
                </nav>
                <p class="quem">{{ $navBusiness->name }}<span class="mono">{{ $navBusiness->maskedCnpj() }}</span></p>
            </aside>
        @endif

        <div class="conteudo">
            <header class="topo no-print">
                <a class="logo {{ $navBusiness ? 'so-mobile' : '' }}" href="{{ $navBusiness ? route('year.show', ['year' => $currentYear]) : route('home') }}">Dia <b>20</b></a>
                <div class="topo-acoes">
                    @include('partials.languages')
                    @include('partials.theme-toggle')
                    @auth
                        <details class="conta-menu" data-menu>
                            <summary aria-label="{{ $initials }} — {{ __('Menu da conta') }}"><span aria-hidden="true">{{ $initials }}</span></summary>
                            <div class="menu">
                                <p class="menu-quem">{{ $user->name }}<span>{{ $user->email }}</span></p>
                                <a href="{{ route('account.show') }}#dados">{{ __('Dados da conta') }}</a>
                                <a href="{{ route('account.show') }}#senha">{{ __('Senha') }}</a>
                                <a href="{{ route('account.export') }}">{{ __('Exportar dados') }}</a>
                                @if ($navBusiness)
                                    <a href="{{ route('preferences.edit', $navBusiness) }}">{{ __('Preferências') }}</a>
                                @endif
                                <a href="{{ route('account.show') }}#excluir">{{ __('Excluir conta') }}</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit">{{ __('Sair') }}</button>
                                </form>
                            </div>
                        </details>
                    @else
                        <a class="btn-mini" href="{{ route('login') }}">{{ __('Entrar') }}</a>
                    @endauth
                </div>
            </header>

            <main id="conteudo" tabindex="-1">
                @if (session('status'))
                    <div class="toast-flash" role="status" aria-live="polite" x-data="{ show: true }" x-show="show">
                        <span>{{ session('status') }}</span>
                        @if ($navBusiness)
                            <a href="{{ route('year.show', ['year' => $currentYear]) }}">{{ __('Ver prazos') }}</a>
                        @endif
                        <button type="button" aria-label="{{ __('Fechar aviso') }}" @click="show = false"><x-icon name="x" /></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="wrap flash-wrap">
                        <div class="alert alert-erro" role="alert" aria-live="assertive">
                            <strong>{{ __('Revise os campos abaixo.') }}</strong>
                            <ul>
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

            <footer class="rodape no-print">
                <div class="wrap">
                    <span><b>Dia 20</b> — {{ __('o calendário de prazos do MEI.') }}</span>
                    <span>{{ __('Não calcula imposto, não paga o DAS e não substitui o PGMEI nem o contador.') }}</span>
                    @if (request()->routeIs('home'))
                        @include('partials.languages')
                    @else
                        <span class="dir">{{ $navBusiness ? $navBusiness->name.' · '.$navBusiness->maskedCnpj() : __('Prazos reais do MEI').' · '.$currentYear }}</span>
                    @endif
                </div>
            </footer>
        </div>
    </div>

    @if ($navBusiness)
        <nav class="barra-inferior no-print" aria-label="{{ __('Navegação principal') }}">
            @foreach (array_slice($primary, 0, 4) as $link)
                <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif><x-icon :name="$link['icon']" /><span>{{ $link['label'] }}</span></a>
            @endforeach
            @php $overflow = [$primary[4], ...$more]; @endphp
            <details data-menu>
                <summary class="{{ collect($overflow)->contains('active', true) ? 'ativo' : '' }}"><x-icon name="menu" /><span>{{ __('Mais') }}</span></summary>
                <div class="menu">
                    @foreach ($overflow as $link)
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif><x-icon :name="$link['icon']" />{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </details>
        </nav>
    @endif

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    {{-- Modal global de confirmação --}}
    <div x-data="confirmDialog()"
         @dia20-confirm.window="openDialog($event.detail)"
         @keydown.escape.window="if(open) closeDialog()">
        <dialog x-ref="dialog" class="modal-backdrop" aria-labelledby="confirm-dialog-title" @cancel="onCancel($event)" @click="if($event.target === $refs.dialog) closeDialog()">
            <div class="modal-panel">
                <button type="button" class="modal-close" @click="closeDialog()" aria-label="{{ __('Fechar') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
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
                        <button type="button" class="btn btn-sec" @click="closeDialog()" x-text="cancelLabel"></button>
                        <button type="submit" class="btn" data-autofocus x-text="confirmLabel"></button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>

    {{-- Modal global de registro de pagamento --}}
    <div x-data="payDialog()"
         @dia20-pay.window="openPay($event.detail)"
         @keydown.escape.window="if(open) closeDialog()">
        <dialog x-ref="dialog" class="modal-backdrop" aria-labelledby="pay-dialog-title" @cancel="onCancel($event)" @click="if($event.target === $refs.dialog) closeDialog()">
            <div class="modal-panel">
                <button type="button" class="modal-close" @click="closeDialog()" aria-label="{{ __('Fechar') }}">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <p class="eyebrow" style="margin-bottom:10px;">{{ __('Registro de pagamento') }}</p>
                <h2 id="pay-dialog-title" class="modal-title" x-text="label"></h2>
                <div class="modal-body">
                    <p>{{ __('Informe a data do pagamento. O valor é opcional.') }}</p>
                </div>
                <form :action="action" method="POST" style="margin-top:18px;">
                    @csrf
                    <input type="hidden" name="kind" :value="kind">
                    <input type="hidden" name="competence" :value="competence">
                    <input type="hidden" name="amount_cents" :value="amountCents">
                    <div class="campo">
                        <label for="pay_paid_on">{{ __('Data do pagamento') }} <span aria-hidden="true">*</span></label>
                        <input id="pay_paid_on" x-ref="paidOn" name="paid_on" type="date" x-model="paidOn" required>
                    </div>
                    <div class="campo">
                        <label for="pay_amount_brl">{{ __('Valor pago (opcional)') }}</label>
                        <input id="pay_amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)">
                        <p class="field-hint">{{ __('Em reais. Deixe em branco se não quiser anotar.') }}</p>
                    </div>
                    <div class="campo">
                        <label for="pay_note">{{ __('Observação (opcional)') }}</label>
                        <textarea id="pay_note" name="note" rows="2" maxlength="1000" x-model="note" placeholder="{{ __('Ex.: pago por Pix no PGMEI') }}"></textarea>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-sec" @click="closeDialog()">{{ __('Cancelar') }}</button>
                        <button type="submit" class="btn">{{ __('Confirmar pagamento') }}</button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>
</body>
</html>
