<!-- Scripts Globais de Interação e Máscaras (Vanilla JS) -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Sistema de Máscaras (data-mask)
    const applyMask = (input, maskType) => {
        let value = input.value.replace(/\D/g, '');
        
        if (maskType === 'phone') {
            if (value.length > 11) value = value.slice(0, 11);
            if (value.length > 2) value = value.replace(/^(\d{2})(\d)/g, '($1) $2');
            if (value.length > 9) value = value.replace(/(\d{5})(\d)/, '$1-$2');
            else if (value.length > 6) value = value.replace(/(\d{4})(\d)/, '$1-$2');
        } 
        else if (maskType === 'cpf') {
            if (value.length > 11) value = value.slice(0, 11);
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        }
        else if (maskType === 'money') {
            value = (value / 100).toFixed(2) + '';
            value = value.replace('.', ',');
            value = value.replace(/(\d)(\d{3})(\d{3}),/g, '$1.$2.$3,');
            value = value.replace(/(\d)(\d{3}),/g, '$1.$2,');
            value = 'R$ ' + value;
            if (value === 'R$ 0,00') value = '';
        }
        
        input.value = value;
    };

    document.querySelectorAll('[data-mask]').forEach(input => {
        const maskType = input.getAttribute('data-mask');
        
        // Aplica na inicialização se houver valor
        if(input.value) applyMask(input, maskType);
        
        // Aplica durante a digitação
        input.addEventListener('input', (e) => {
            applyMask(e.target, maskType);
        });
    });

    // 2. Filtros Dinâmicos em Tabelas (data-filter-target)
    // Ex: <input data-filter-target="#tabela-clientes" ...>
    document.querySelectorAll('[data-filter-target]').forEach(input => {
        input.addEventListener('input', (e) => {
            const targetSelector = input.getAttribute('data-filter-target');
            const targetTable = document.querySelector(targetSelector);
            const query = e.target.value.toLowerCase();
            
            if (targetTable) {
                const rows = targetTable.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            }
        });
    });
});
</script>
