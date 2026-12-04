import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Confirmação do sistema (alertdialog). Nunca usamos confirm() nativo.
window.quitaConfirm = (opts) => new Promise((resolve) => {
    window.dispatchEvent(new CustomEvent('quita-confirm', { detail: { ...opts, resolve } }));
});

// Formulários com data-confirm pedem confirmação no modal antes de enviar.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    event.preventDefault();
    const ok = await window.quitaConfirm({
        title: form.dataset.confirm,
        text: form.dataset.confirmText || '',
        confirmLabel: form.dataset.confirmLabel || 'Confirmar',
        tone: form.dataset.confirmTone || 'primary',
    });
    if (ok) {
        form.dataset.confirmed = '1';
        form.requestSubmit(event.submitter ?? undefined);
    }
}, true);

// Copiar código copia-e-cola.
Alpine.data('copyCode', (text) => ({
    done: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.append(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        this.done = true;
        setTimeout(() => (this.done = false), 2200);
    },
}));

// Pré-visualização ao vivo da nova cobrança.
Alpine.data('newCharge', (init) => ({
    amount: init.amount || '',
    description: init.description || '',
    payer: init.payer || '',
    due: init.due,
    get cents() {
        const raw = String(this.amount).replace(/[^\d,.]/g, '');
        if (!raw) return 0;
        const norm = raw.includes(',') ? raw.replace(/\./g, '').replace(',', '.') : (/^\d{1,3}(\.\d{3})+$/.test(raw) ? raw.replace(/\./g, '') : raw);
        const n = Number(norm);
        return Number.isFinite(n) ? Math.round(n * 100) : 0;
    },
    get money() {
        return (this.cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }).replace(/ /g, ' ');
    },
    get dueLabel() {
        if (!this.due) return '';
        const [y, m, d] = this.due.split('-');
        return `${d}/${m}/${y}`;
    },
    setDays(n) {
        const dt = new Date();
        dt.setDate(dt.getDate() + n);
        this.due = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    },
}));

Alpine.start();
