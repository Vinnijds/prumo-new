{{--
    Confirmação padrão do painel, no lugar do confirm() do navegador.
    Uso: <form ... data-confirm="Mensagem" data-confirm-button="Remover">. O formulário só é enviado se confirmar.
--}}
<div x-data="confirmDialog()" x-on:keydown.escape.window="close()" x-cloak class="painel-cards">
    <div x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title">
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
            <div class="w-12 h-12 rounded-full bg-red-50 text-red-600 flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </div>
            <h2 id="confirm-dialog-title" class="text-lg font-black text-gray-900">Tem certeza?</h2>
            <p class="text-sm text-gray-500 mt-1" x-text="message"></p>
            <div class="flex gap-3 mt-6">
                <button type="button" @click="close()" class="flex-1 py-2.5 rounded-xl font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">Voltar</button>
                <button type="button" @click="accept()" x-ref="accept" class="flex-1 py-2.5 rounded-xl font-bold text-white bg-red-600 hover:bg-red-700 transition" x-text="button"></button>
            </div>
        </div>
    </div>
</div>

<script>
    function confirmDialog() {
        return {
            open: false,
            message: '',
            button: 'Confirmar',
            form: null,
            init() {
                document.addEventListener('submit', (event) => {
                    const form = event.target;
                    if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
                    event.preventDefault();
                    this.form = form;
                    this.message = form.dataset.confirm;
                    this.button = form.dataset.confirmButton || 'Confirmar';
                    this.open = true;
                    this.$nextTick(() => this.$refs.accept.focus());
                }, true);
            },
            close() {
                this.open = false;
                this.form = null;
            },
            accept() {
                const form = this.form;
                this.close();
                if (form) {
                    form.dataset.confirmed = '1';
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            },
        };
    }
</script>
