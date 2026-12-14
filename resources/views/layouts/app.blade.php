<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F5F4F0">
    <meta name="description" content="{{ $description ?? 'O Dia 20 ajuda o MEI a acompanhar o próximo vencimento do DAS-MEI, o teto de faturamento, a DASN-SIMEI e o Imposto de Renda sem susto.' }}">
    <meta property="og:title" content="{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — O próximo vencimento do MEI, sem susto' }}">
    <meta property="og:description" content="{{ $description ?? 'O DAS vence todo dia 20. Acompanhe vencimentos, teto MEI, DASN e fluxo de caixa em um só lugar.' }}">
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
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name').' — O próximo vencimento do MEI, sem susto' }}</title>
    <script nonce="{{ app()->bound('csp_nonce') ? app('csp_nonce') : '' }}">
        (function () {
            try {
                var stored = localStorage.getItem('dia20-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#171514' : '#F5F4F0');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $navBusiness = $user?->businesses()->first();
    $currentYear = (int) now('America/Sao_Paulo')->format('Y');
    $maisActive = request()->routeIs('invoices.*', 'documents.*', 'cnpj.consultation*', 'reports.*', 'simulator.*', 'tax.*', 'installments.*');
@endphp
<body x-data>
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    <header class="topo no-print">
        <div class="wrap topo-in">
            <a class="logo" href="{{ $navBusiness ? route('year.show', ['year' => $currentYear]) : route('home') }}">Dia <b>20</b></a>

            <nav class="nav" aria-label="Navegação principal">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) class="ativo" aria-current="page" @endif>Início</a>

                @if ($navBusiness)
                    <a href="{{ route('year.show', ['year' => $currentYear]) }}" @if(request()->routeIs('year.show', 'month.show', 'dashboard')) class="ativo" aria-current="page" @endif>DAS</a>
                    <a href="{{ route('revenues.index', ['business' => $navBusiness, 'year' => $currentYear]) }}" @if(request()->routeIs('revenues.*')) class="ativo" aria-current="page" @endif>Faturamento</a>
                    <a href="{{ route('financial.index', ['business' => $navBusiness, 'year' => $currentYear]) }}" @if(request()->routeIs('financial.*')) class="ativo" aria-current="page" @endif>Financeiro</a>
                    <a href="{{ route('dasn.show', ['business' => $navBusiness, 'year' => $currentYear]) }}" @if(request()->routeIs('dasn.*')) class="ativo" aria-current="page" @endif>DASN</a>
                    <a href="{{ route('account.show') }}" @if(request()->routeIs('account.*', 'preferences.*')) class="ativo" aria-current="page" @endif>Conta</a>

                    <details class="mais" id="menu-mais">
                        <summary class="{{ $maisActive ? 'ativo' : '' }}">Mais ▾</summary>
                        <div class="menu">
                            <a href="{{ route('invoices.index', ['business' => $navBusiness]) }}" @if(request()->routeIs('invoices.*')) aria-current="page" @endif>
                                Notas fiscais
                                <small>Onde emitir a NFS-e e as emitidas</small>
                            </a>
                            <a href="{{ route('documents.index', ['business' => $navBusiness]) }}" @if(request()->routeIs('documents.*')) aria-current="page" @endif>
                                Documentos
                                <small>Certificado MEI, cartão CNPJ</small>
                            </a>
                            <a href="{{ route('cnpj.consultation', ['business' => $navBusiness]) }}" @if(request()->routeIs('cnpj.consultation*')) aria-current="page" @endif>
                                Consulta CNPJ
                                <small>Situação, CNAE e histórico da sessão</small>
                            </a>
                            <a href="{{ route('reports.index', ['business' => $navBusiness]) }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                                Relatórios
                                <small>PDFs prontos pro contador</small>
                            </a>
                            <a href="{{ route('simulator.show') }}" @if(request()->routeIs('simulator.*')) aria-current="page" @endif>
                                Simulador
                                <small>Quanto custa um crédito</small>
                            </a>
                            <a href="{{ route('tax.show', ['business' => $navBusiness, 'year' => $currentYear]) }}" @if(request()->routeIs('tax.*')) aria-current="page" @endif>
                                Imposto de Renda
                                <small>Quanto do faturamento é isento</small>
                            </a>
                            <a href="{{ route('installments.show', ['business' => $navBusiness]) }}" @if(request()->routeIs('installments.*')) aria-current="page" @endif>
                                Parcelamento
                                <small>Como parcelar DAS em atraso</small>
                            </a>
                        </div>
                    </details>
                @else
                    <a href="{{ route('simulator.show') }}" @if(request()->routeIs('simulator.*')) class="ativo" aria-current="page" @endif>Simulador</a>
                @endif
            </nav>

            <div class="topo-acoes">
                <button type="button" class="btn-tema" @click="$store.theme.toggle()" :aria-label="$store.theme.label()" :title="$store.theme.label()">
                    <svg x-show="$store.theme.value !== 'dark'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg x-show="$store.theme.value === 'dark'" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </button>

                @auth
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-entrar">Sair</button>
                    </form>
                @else
                    <a class="btn-entrar" href="{{ route('login') }}">Entrar</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="conteudo" tabindex="-1">
        @if (session('status'))
            <div class="toast-flash" role="status" aria-live="polite" x-data="{ show: true }" x-show="show">
                <span>{{ session('status') }}</span>
                @if ($navBusiness)
                    <a href="{{ route('year.show', ['year' => $currentYear]) }}">Ver prazos</a>
                @endif
                <button type="button" aria-label="Fechar aviso" @click="show = false">×</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="wrap flash-wrap">
                <div class="alert alert-erro" role="alert" aria-live="assertive">
                    <strong>Revise os campos abaixo.</strong>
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
            <span><b>Dia 20</b> — o calendário de prazos do MEI.</span>
            <span>Não calcula imposto, não paga o DAS e não substitui o PGMEI nem o contador.</span>
            <span class="dir">{{ $navBusiness ? $navBusiness->name.' · '.$navBusiness->maskedCnpj() : 'Prazos reais do MEI · '.$currentYear }}</span>
        </div>
    </footer>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    {{-- Modal global de confirmação --}}
    <div x-data="confirmDialog()"
         @dia20-confirm.window="openDialog($event.detail)"
         @keydown.escape.window="if(open) closeDialog()">
        <dialog x-ref="dialog" class="modal-backdrop" aria-labelledby="confirm-dialog-title" @cancel="onCancel($event)" @click="if($event.target === $refs.dialog) closeDialog()">
            <div class="modal-panel">
                <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">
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
                <button type="button" class="modal-close" @click="closeDialog()" aria-label="Fechar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <p class="eyebrow" style="margin-bottom:10px;">Registro de pagamento</p>
                <h2 id="pay-dialog-title" class="modal-title" x-text="label"></h2>
                <div class="modal-body">
                    <p>Informe a data do pagamento. O valor é opcional.</p>
                </div>
                <form :action="action" method="POST" style="margin-top:18px;">
                    @csrf
                    <input type="hidden" name="kind" :value="kind">
                    <input type="hidden" name="competence" :value="competence">
                    <input type="hidden" name="amount_cents" :value="amountCents">
                    <div class="campo">
                        <label for="pay_paid_on">Data do pagamento <span aria-hidden="true">*</span></label>
                        <input id="pay_paid_on" x-ref="paidOn" name="paid_on" type="date" x-model="paidOn" required>
                    </div>
                    <div class="campo">
                        <label for="pay_amount_brl">Valor pago (opcional)</label>
                        <input id="pay_amount_brl" name="amount_brl" type="text" inputmode="numeric" autocomplete="off" placeholder="R$ 0,00" x-model="amountDisplay" @input="onAmountInput($event)">
                        <p class="field-hint">Em reais. Deixe em branco se não quiser anotar.</p>
                    </div>
                    <div class="campo">
                        <label for="pay_note">Observação (opcional)</label>
                        <textarea id="pay_note" name="note" rows="2" maxlength="1000" x-model="note" placeholder="Ex.: pago por Pix no PGMEI"></textarea>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-sec" @click="closeDialog()">Cancelar</button>
                        <button type="submit" class="btn">Confirmar pagamento</button>
                    </div>
                </form>
            </div>
        </dialog>
    </div>
</body>
</html>
