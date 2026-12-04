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

Alpine.start();

// Service worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
