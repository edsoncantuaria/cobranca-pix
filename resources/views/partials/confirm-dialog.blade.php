{{-- Confirmação do sistema: único ponto de confirmação do produto (nunca o diálogo nativo do navegador).
     Em formulário: data-confirm="Título" data-confirm-text="..." data-confirm-label="Apagar" data-confirm-tone="danger".
     Em JS: await window.nulvaConfirm({ title, text, confirmLabel, tone }). --}}
<div
    x-data="{
        open: false, title: '', text: '', confirmLabel: 'Confirmar', cancelLabel: 'Cancelar', tone: 'primary', resolver: null,
        show(d) {
            this.title = d.title || 'Confirmar ação';
            this.text = d.text || '';
            this.confirmLabel = d.confirmLabel || 'Confirmar';
            this.cancelLabel = d.cancelLabel || 'Cancelar';
            this.tone = d.tone || 'primary';
            this.resolver = d.resolve;
            this.open = true;
            this.$nextTick(() => this.$refs.cancel.focus());
        },
        answer(v) { this.open = false; if (this.resolver) { this.resolver(v); this.resolver = null; } },
    }"
    @nulva-confirm.window="show($event.detail)"
    @keydown.escape.window="open && answer(false)"
    x-show="open" x-cloak x-transition.opacity
    class="fixed inset-0 z-[60] flex items-end justify-center bg-foreground/50 p-4 sm:items-center"
    @click.self="answer(false)"
>
    <div role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text" class="w-full max-w-md rounded-lg border border-border bg-card p-6">
        <h2 id="confirm-title" class="text-xl font-bold tracking-tight" x-text="title"></h2>
        <p id="confirm-text" class="mt-2 text-sm leading-relaxed text-muted-foreground" x-show="text" x-text="text"></p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" x-ref="cancel" @click="answer(false)" class="btn btn-outline" x-text="cancelLabel"></button>
            <button type="button" @click="answer(true)" :class="tone === 'danger' ? 'btn-danger' : 'btn-primary'" class="btn" x-text="confirmLabel"></button>
        </div>
    </div>
</div>
