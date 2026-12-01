// Botão de "olho" em todo campo de senha/PIN: mostra ou esconde o que está sendo digitado.
// Vale para qualquer tela (inclusive as que aparecem depois, via Alpine). Para não ter, use data-no-reveal.

const EYE = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>';
const EYE_OFF = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>';

function enhance(input) {
    if (input.dataset.revealReady || input.hasAttribute('data-no-reveal')) return;
    input.dataset.revealReady = '1';

    // Envolve o campo para posicionar o botão por cima, à direita, sem mudar a largura
    const wrapper = document.createElement('span');
    wrapper.className = 'relative block';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    input.style.paddingRight = '3rem';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'absolute inset-y-0 right-0 w-12 flex items-center justify-center text-gray-500 hover:text-gray-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-r-xl';
    const update = () => {
        const visible = input.type === 'text';
        button.innerHTML = visible ? EYE_OFF : EYE;
        button.setAttribute('aria-label', visible ? 'Esconder o que foi digitado' : 'Mostrar o que foi digitado');
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
    };
    button.addEventListener('click', () => {
        input.type = input.type === 'password' ? 'text' : 'password';
        update();
        input.focus();
    });
    // Ao enviar o formulário volta a esconder (o navegador não guarda o valor como texto comum)
    input.form?.addEventListener('submit', () => { input.type = 'password'; update(); });
    update();
    wrapper.appendChild(button);
}

export function enhancePasswordFields(root = document) {
    root.querySelectorAll('input[type="password"]').forEach(enhance);
}

document.addEventListener('DOMContentLoaded', () => {
    enhancePasswordFields();
    new MutationObserver(() => enhancePasswordFields()).observe(document.body, { childList: true, subtree: true });
});
