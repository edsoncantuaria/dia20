import Alpine from 'alpinejs';

window.Alpine = Alpine;

function getStoredTheme() {
    try { return localStorage.getItem('dia20-theme'); } catch { return null; }
}
function setStoredTheme(value) {
    try { localStorage.setItem('dia20-theme', value); } catch { /* ignore */ }
}
function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#1B1C19' : '#F7F5F0');
}

Alpine.store('theme', {
    value: document.documentElement.dataset.theme || 'light',
    init() {
        this.value = document.documentElement.dataset.theme || 'light';
    },
    toggle() {
        this.value = this.value === 'dark' ? 'light' : 'dark';
        applyTheme(this.value);
        setStoredTheme(this.value);
    },
    label() {
        return this.value === 'dark' ? 'Usar tema claro' : 'Usar tema escuro';
    }
});

Alpine.data('confirmDialog', () => ({
    open: false,
    title: '',
    message: '',
    confirmLabel: 'Confirmar',
    cancelLabel: 'Cancelar',
    danger: false,
    action: '',
    method: 'POST',
    fields: {},
    returnFocusTo: null,
    openDialog(config) {
        this.title = config.title || 'Confirmar';
        this.message = config.message || '';
        this.confirmLabel = config.confirmLabel || 'Confirmar';
        this.cancelLabel = config.cancelLabel || 'Cancelar';
        this.danger = !!config.danger;
        this.action = config.action || '';
        this.method = (config.method || 'POST').toUpperCase();
        this.fields = config.fields || {};
        this.returnFocusTo = config.trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            const first = dialog?.querySelector('[data-autofocus]') || dialog?.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            first?.focus();
        });
    },
    closeDialog() {
        const dialog = this.$refs.dialog;
        if (dialog && dialog.open) dialog.close();
        this.open = false;
        if (this.returnFocusTo && typeof this.returnFocusTo.focus === 'function') {
            this.returnFocusTo.focus();
        }
    },
    onCancel(event) {
        event.preventDefault();
        this.closeDialog();
    }
}));

Alpine.data('payDialog', () => ({
    open: false,
    action: '',
    kind: '',
    competence: '',
    label: '',
    paidOn: '',
    amountDisplay: '',
    amountCents: '',
    note: '',
    returnFocusTo: null,
    openPay(config) {
        this.action = config.action;
        this.kind = config.kind;
        this.competence = config.competence;
        this.label = config.label || 'Marcar como pago';
        this.paidOn = config.paidOn || new Date().toISOString().slice(0, 10);
        this.amountDisplay = '';
        this.amountCents = '';
        this.note = '';
        this.returnFocusTo = config.trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            this.$refs.paidOn?.focus();
        });
    },
    closeDialog() {
        const dialog = this.$refs.dialog;
        if (dialog && dialog.open) dialog.close();
        this.open = false;
        if (this.returnFocusTo && typeof this.returnFocusTo.focus === 'function') {
            this.returnFocusTo.focus();
        }
    },
    onCancel(event) { event.preventDefault(); this.closeDialog(); },
    formatBrl(value) {
        const digits = String(value || '').replace(/\D/g, '');
        if (!digits) { this.amountCents = ''; return ''; }
        const cents = parseInt(digits, 10);
        this.amountCents = String(cents);
        const number = cents / 100;
        return number.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    onAmountInput(event) {
        this.amountDisplay = this.formatBrl(event.target.value);
    }
}));

Alpine.data('revenueForm', (initialAmount = '') => ({
    amountDisplay: '',
    amountCents: '',
    init() {
        if (initialAmount) {
            this.amountDisplay = this.formatBrl(initialAmount);
        }
    },
    formatBrl(value) {
        const digits = String(value || '').replace(/\D/g, '');
        if (!digits) { this.amountCents = ''; return ''; }
        const cents = parseInt(digits, 10);
        this.amountCents = String(cents);
        const number = cents / 100;
        return number.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    onAmountInput(event) {
        this.amountDisplay = this.formatBrl(event.target.value);
    }
}));

window.dia20Masks = {
    cnpj(value) {
        const d = String(value || '').replace(/\D/g, '').slice(0, 14);
        const p1 = d.slice(0, 2);
        const p2 = d.slice(2, 5);
        const p3 = d.slice(5, 8);
        const p4 = d.slice(8, 12);
        const p5 = d.slice(12, 14);
        let out = p1;
        if (p2) out += '.' + p2;
        if (p3) out += '.' + p3;
        if (p4) out += '/' + p4;
        if (p5) out += '-' + p5;
        return out;
    }
};

Alpine.data('cnpjLookup', (urlTemplate) => ({
    value: '',
    status: '',
    loading: false,
    init() {
        const input = this.$refs.cnpj;
        if (input) this.value = input.value || '';
    },
    digits() { return String(this.value || '').replace(/\D/g, ''); },
    canLookup() { return this.digits().length === 14; },
    mask() {
        this.value = window.dia20Masks.cnpj(this.value);
        this.status = '';
    },
    async lookup() {
        if (!this.canLookup() || this.loading) return;
        this.loading = true;
        this.status = '';
        try {
            const url = urlTemplate.replace('__CNPJ__', this.digits());
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) {
                this.status = data.message || 'Não foi possível consultar o CNPJ.';
                return;
            }
            const name = document.getElementById('name');
            if (name && !name.value.trim()) {
                name.value = data.nome_fantasia || data.razao_social || '';
            }
            const place = [data.municipio, data.uf].filter(Boolean).join('/');
            const parts = [data.razao_social, data.situacao ? `situação ${String(data.situacao).toLowerCase()}` : null, place || null].filter(Boolean);
            this.status = parts.join(' — ');
        } catch {
            this.status = 'Sem conexão. Preencha os dados manualmente.';
        } finally {
            this.loading = false;
        }
    },
}));

// Landing: reveal + assinatura (respeita reduced-motion)
function initLandingMotion() {
    document.documentElement.classList.add('js');
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealItems = Array.from(document.querySelectorAll('.reveal-on-scroll'));
    const counters = Array.from(document.querySelectorAll('[data-counter]'));
    const signature = document.querySelector('[data-signature="calendar"]');
    const bar = document.querySelector('[data-signature-bar]');

    const showCounter = (el) => {
        const target = parseInt(el.getAttribute('data-counter') || '0', 10);
        if (reduce) { el.textContent = String(target); return; }
        if (el.dataset.counted === '1') return;
        el.dataset.counted = '1';
        const duration = 900;
        const start = performance.now();
        const step = (now) => {
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(target * eased));
            if (p < 1) requestAnimationFrame(step);
            else el.textContent = String(target);
        };
        requestAnimationFrame(step);
    };

    const reveal = (el) => {
        el.classList.add('is-visible');
        el.querySelectorAll('[data-counter]').forEach(showCounter);
    };

    if (reduce) {
        // Sem movimento: mostra tudo, sem classe de animação da assinatura.
        revealItems.forEach((el) => el.classList.add('is-visible'));
        counters.forEach((el) => { el.textContent = el.getAttribute('data-counter') || el.textContent; });
        if (bar) { bar.style.width = '62%'; }
        return;
    }

    // Anima barra imediatamente visível no hero (sem scroll)
    if (bar) {
        requestAnimationFrame(() => bar.classList.add('is-animated'));
    }

    if (!('IntersectionObserver' in window)) {
        revealItems.forEach(reveal);
        if (signature) signature.classList.add('is-animated');
        counters.forEach(showCounter);
        if (bar) bar.classList.add('is-animated');
        return;
    }

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            reveal(el);
            if (el.querySelector('[data-signature="calendar"]') || el.matches('[data-signature="calendar"]')) {
                if (signature) signature.classList.add('is-animated');
            }
            if (el.querySelector('[data-signature-bar]') || el.matches('[data-signature-bar]')) {
                if (bar) bar.classList.add('is-animated');
            }
            io.unobserve(el);
        });
    }, { threshold: 0.15 });

    revealItems.forEach((el) => io.observe(el));
    // Hero counters are above the fold
    counters.forEach((el) => {
        const r = el.getBoundingClientRect();
        if (r.top < window.innerHeight) showCounter(el);
    });
}

if (document.querySelector('[data-landing-root]')) {
    initLandingMotion();
}

Alpine.start();

// Service worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
