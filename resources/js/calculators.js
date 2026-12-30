export function formatBrlNumber(v) {
    const neg = v < 0;
    const centsTotal = Math.abs(Math.round(v * 100));
    const cents = String(centsTotal % 100).padStart(2, '0');
    const inteiro = String(Math.floor(centsTotal / 100)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return (neg ? '-R$ ' : 'R$ ') + inteiro + ',' + cents;
}

export function parseBrl(str) {
    if (typeof str === 'number') return Number.isFinite(str) ? str : 0;
    const s = String(str || '').trim().replace(/R\$/g, '').replace(/\s/g, '').replace(/\./g, '').replace(',', '.');
    const v = parseFloat(s);
    return Number.isNaN(v) ? 0 : v;
}

export function registerCalculators(Alpine) {
    Alpine.data('yearFilter', () => ({
        filtro: 'pendentes',
        matches(status) {
            if (this.filtro === 'todos') return true;
            if (this.filtro === 'pagos') return status === 'paid';
            return status !== 'paid';
        },
    }));

    Alpine.data('revenueMeter', (initialMonths, limitReais) => ({
        months: initialMonths,
        limit: limitReais,
        get total() {
            return this.months.reduce((sum, m) => sum + parseBrl(m.input), 0);
        },
        get pct() {
            if (this.limit <= 0) return 0;
            return Math.round((this.total / this.limit) * 100);
        },
        get barWidth() {
            if (this.limit <= 0) return 0;
            return Math.min(100, Math.round((this.total / (this.limit * 1.2)) * 100));
        },
        get remaining() {
            return Math.max(0, this.limit - this.total);
        },
        get warn80() {
            return this.limit * 0.8;
        },
        get tolerance120() {
            return this.limit * 1.2;
        },
        get average() {
            return this.total / 12;
        },
        get maxIndex() {
            let best = -1;
            let bestVal = 0;
            this.months.forEach((m, idx) => {
                const v = parseBrl(m.input);
                if (v > bestVal) { bestVal = v; best = idx; }
            });
            return best;
        },
        formatBrl(v) {
            return formatBrlNumber(v);
        },
        onBlur(idx) {
            const v = parseBrl(this.months[idx].input);
            this.months[idx].input = v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    }));

    Alpine.data('creditSimulator', () => ({
        valor: 5000,
        parcelas: 12,
        taxa: 0.0189,
        get parcela() {
            const i = this.taxa;
            const n = Number(this.parcelas);
            return Number(this.valor) * (i * Math.pow(1 + i, n)) / (Math.pow(1 + i, n) - 1);
        },
        get total() {
            return this.parcela * Number(this.parcelas);
        },
        get custo() {
            return this.total - Number(this.valor);
        },
        brl(v) {
            return formatBrlNumber(v);
        },
    }));

    Alpine.data('installmentSimulator', (totalCents, maxInstallments, initialInstallments) => ({
        totalCents: Number(totalCents) || 0,
        maxInstallments: Number(maxInstallments) || 0,
        parcelas: Number(initialInstallments) || 1,
        get parcelaCents() {
            const n = Math.max(1, Math.min(this.maxInstallments || 1, Number(this.parcelas) || 1));
            return Math.round(this.totalCents / n);
        },
        brlCents(cents) {
            return formatBrlNumber((Number(cents) || 0) / 100);
        },
    }));

    Alpine.data('irpfSimulator', (initialFat, initialDesp, initialAtv) => ({
        faturamentoInput: initialFat,
        despesasInput: initialDesp,
        atividade: initialAtv || 'servicos',
        taxas: {
            servicos: { pct: 0.32, rot: window.dia20T('32% do faturamento (serviços)') },
            comercio: { pct: 0.08, rot: window.dia20T('8% do faturamento (comércio)') },
            transporte: { pct: 0.16, rot: window.dia20T('16% do faturamento (transporte de passageiros)') },
        },
        limiteTributavel: 35584,
        limiteIsento: 200000,
        get fat() { return parseBrl(this.faturamentoInput); },
        get desp() { return parseBrl(this.despesasInput); },
        get lucro() { return this.fat - this.desp; },
        get isenta() { return Math.max(0, this.fat * this.taxas[this.atividade].pct); },
        get tributavel() { return Math.max(0, this.lucro - this.isenta); },
        get percRot() { return this.taxas[this.atividade].rot; },
        get acima() { return this.isenta > this.limiteIsento || this.tributavel > this.limiteTributavel; },
        get vereditoTitulo() {
            if (this.isenta > this.limiteIsento) return window.dia20T('Acima de R$ 200.000,00 em rendimentos isentos');
            if (this.tributavel > this.limiteTributavel) return window.dia20T('Acima do limite de :value', { value: formatBrlNumber(this.limiteTributavel) });
            return window.dia20T('Abaixo do limite de :value', { value: formatBrlNumber(this.limiteTributavel) });
        },
        get vereditoTexto() {
            if (this.isenta > this.limiteIsento) return window.dia20T(' — isso também obriga a declarar o IRPF. Confira com um contador.');
            if (this.tributavel > this.limiteTributavel) return window.dia20T(' — por este critério, a declaração do IRPF é obrigatória. Confira com um contador.');
            return window.dia20T(' — por este critério, a declaração não é obrigatória. Some outras rendas tributáveis antes de decidir.');
        },
        brl(v) { return formatBrlNumber(v); },
        formatInput(field) {
            const v = parseBrl(this[field]);
            this[field] = v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
    }));
}
