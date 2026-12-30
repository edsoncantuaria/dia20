import Alpine from 'alpinejs';
import { initMorphChevrons } from './morph-chevron';

initMorphChevrons();
import { registerCalculators } from './calculators';

window.Alpine = Alpine;

/** Tradução dos textos gerados no navegador; o dicionário vem do layout. */
window.dia20T = (key, params = {}) => Object.entries(params).reduce(
    (text, [name, value]) => text.replace(`:${name}`, value),
    window.dia20I18n?.[key] ?? key,
);
const t = window.dia20T;

function getStoredTheme() {
    try { return localStorage.getItem('dia20-theme'); } catch { return null; }
}
function setStoredTheme(value) {
    try { localStorage.setItem('dia20-theme', value); } catch { /* ignore */ }
}
function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#181614' : '#F6F3EE');
}

Alpine.store('theme', {
    value: document.documentElement.dataset.theme || 'light',
    init() {
        const stored = getStoredTheme();
        this.value = stored === 'dark' || stored === 'light' ? stored : (document.documentElement.dataset.theme || 'light');
    },
    toggle() {
        this.value = this.value === 'dark' ? 'light' : 'dark';
        applyTheme(this.value);
        setStoredTheme(this.value);
    },
    label() {
        return this.value === 'dark' ? t('Usar tema claro') : t('Usar tema escuro');
    },
});

Alpine.data('confirmDialog', () => ({
    open: false,
    title: '',
    message: '',
    confirmLabel: t('Confirmar'),
    cancelLabel: t('Cancelar'),
    danger: false,
    action: '',
    method: 'POST',
    fields: {},
    returnFocusTo: null,
    openDialog(config) {
        this.title = config.title || t('Confirmar');
        this.message = config.message || '';
        this.confirmLabel = config.confirmLabel || t('Confirmar');
        this.cancelLabel = config.cancelLabel || t('Cancelar');
        this.danger = !!config.danger;
        this.action = config.action || '';
        this.method = (config.method || 'POST').toUpperCase();
        this.fields = config.fields || {};
        this.returnFocusTo = config.trigger || document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            const dialog = this.$refs.dialog;
            if (dialog && !dialog.open) dialog.showModal();
            const first = dialog?.querySelector('[data-autofocus]') || dialog?.querySelector('button, [href], input, select, textarea');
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
    },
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
        this.label = config.label || t('Marcar como pago');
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
        return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    onAmountInput(event) {
        this.amountDisplay = this.formatBrl(event.target.value);
    },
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
        return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    },
    onAmountInput(event) {
        this.amountDisplay = this.formatBrl(event.target.value);
    },
}));

Alpine.data('reguaDemo', (months, initial = 0) => ({
    months,
    sel: initial,
    init() {
        // O marcador parte de janeiro e desliza até o mês corrente; sem movimento se o sistema pedir.
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        this.sel = 0;
        requestAnimationFrame(() => requestAnimationFrame(() => { this.sel = initial; }));
    },
    pick(index) { this.sel = index; },
    get atual() { return this.months[this.sel] ?? this.months[0]; },
    get carro() {
        return `--i:${this.sel};--col:${this.sel % 6};--lin:${Math.floor(this.sel / 6)}`;
    },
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
    },
};

Alpine.data('cnpjLookup', (urlTemplate, initialValue = '') => ({
    value: initialValue,
    status: '',
    loading: false,
    init() {
        const input = this.$refs.cnpj;
        if (input && input.value) this.value = input.value;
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
                this.status = data.message || t('Não foi possível consultar o CNPJ.');
                return;
            }
            const name = document.getElementById('name');
            if (name && !name.value.trim()) {
                name.value = data.nome_fantasia || data.razao_social || '';
            }
            const place = [data.municipio, data.uf].filter(Boolean).join('/');
            const parts = [
                data.razao_social,
                data.situacao ? t('situação :status', { status: String(data.situacao).toLowerCase() }) : null,
                place || null,
            ].filter(Boolean);
            this.status = parts.join(' — ');
        } catch {
            this.status = t('Sem conexão. Preencha os dados manualmente.');
        } finally {
            this.loading = false;
        }
    },
}));

registerCalculators(Alpine);

function closeMenus(target) {
    document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
        if (!target || !menu.contains(target) || target.closest?.('a')) menu.removeAttribute('open');
    });
}

function closeAllPopovers() {
    document.querySelectorAll('.info-btn').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    document.querySelectorAll('.popover').forEach((pop) => { pop.hidden = true; });
}

document.addEventListener('click', (ev) => {
    const target = ev.target;
    const btn = target && target.closest ? target.closest('.info-btn') : null;
    if (btn) {
        ev.stopPropagation();
        const pop = btn.parentElement?.querySelector('.popover');
        const wasOpen = btn.getAttribute('aria-expanded') === 'true';
        closeAllPopovers();
        if (!wasOpen && pop) {
            pop.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
        }
        return;
    }
    if (!target || !target.closest || !target.closest('.info')) {
        closeAllPopovers();
    }
    closeMenus(target);
});

document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
        closeAllPopovers();
        document.querySelectorAll('details[data-menu][open]').forEach((menu) => {
            const hadFocus = menu.contains(document.activeElement);
            menu.removeAttribute('open');
            if (hadFocus) menu.querySelector('summary')?.focus();
        });
    }
});

// Envio em andamento: marca o botão e evita o segundo clique. Downloads são links, não formulários.
document.addEventListener('submit', (ev) => {
    if (ev.defaultPrevented) return;
    const form = ev.target;
    if (form.dataset.enviando) {
        ev.preventDefault();
        return;
    }
    form.dataset.enviando = '1';
    ev.submitter?.setAttribute('aria-busy', 'true');
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-enviando]').forEach((form) => delete form.dataset.enviando);
    document.querySelectorAll('[type="submit"][aria-busy]').forEach((btn) => btn.removeAttribute('aria-busy'));
});

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
