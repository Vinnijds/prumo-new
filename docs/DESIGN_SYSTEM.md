# Design System 🎨

Para garantir consistência visual extrema, desenvolvimento veloz e aderência total aos protótipos fornecidos, definimos os seguintes padrões de Design (Tokens) e Componentes Base. 

Esses padrões foram extraídos diretamente das interfaces de referência e devem ser utilizados através de **Componentes Blade**, e não recriados arbitrariamente com classes soltas do Tailwind nas Views.

## 1. Tokens (Design Elements)

### Identidade visual

Os três portais compartilham a tipografia, a marca da empresa e um cabeçalho fotográfico nas páginas iniciais. O cartão da próxima visita destaca a data. Cliente e instalador têm navegação no topo em telas largas e na base no celular. O painel administrativo usa uma barra lateral que se recolhe em telas menores.

### Cores (Colors)
- **Cor da empresa (`brand`, `brand-dark`, `brand-soft`):** escolhida pela empresa em **Personalização > Cor da empresa** (coluna `businesses.brand_color`, `#RRGGBB`; vazia = padrão).
  - Padrão: âmbar `#C2941D` (enquanto a empresa não escolhe outra cor na Personalização). Sem empresa definida: ardósia `#3D5A80`.
  - Cores prontas e cálculo dos tons: `App\Support\BrandPalette`. `Business::accentColor()` devolve a cor em uso.
  - Os layouts incluem `<x-brand-style />`, que grava as variáveis CSS `--brand-rgb`, `--brand-dark-rgb`, `--brand-soft-rgb`, `--on-brand` e `--brand-ink-rgb`. O Tailwind lê `brand` dessas variáveis, então `bg-brand`, `text-brand`, `bg-brand/10` seguem a empresa sem mudar views.
  - Contraste: `--on-brand` é branco ou tinta (fórmula WCAG). `bg-brand text-white` troca sozinho para tinta em cores claras. `text-brand` usa `--brand-ink-rgb`, um tom mais escuro quando a cor é clara.
  - Nunca use hex fixo de destaque nas views (`[#2668FF]`, `blue-600`): use `brand`.
- O fundo claro usa `#F6F7F8`, com cartões brancos e bordas discretas. O modo escuro usa as superfícies definidas em `app.css` e a preferência salva no perfil.
- **Success / Danger / Warning:** verde, vermelho e amarelo padrão do Tailwind.

### Fontes (Typography)
A DM Sans variável atende ao texto, aos títulos e aos números. O Vite empacota os arquivos de fonte com a aplicação.

### Espaçamentos (Spacing)
- **Gaps e Paddings de Cards:** `p-6` (24px) é o padrão de respiro interno de quase todos os blocos de conteúdo.
- **Grids:** Gaps de `gap-6` entre colunas nos Dashboards.

### Bordas e Sombras (Radius & Shadows)
- **Bordas arredondadas (Radius):** 
  - Cards e Modais: `rounded-xl` (ou `rounded-2xl` dependendo da elevação).
  - Botões e Inputs: `rounded-lg` (bordas um pouco menos agressivas que os cards).
- **Sombras (Shadows):**
  - Cards principais: `shadow-sm` para flutuação sutil sobre o fundo `brand-light`.
  - Botões CTA: Podem conter um pequeno `shadow-md` para indicar ação tátil.

---

## 2. Componentes Reutilizáveis (Blade Components)

Para não espalhar código repetitivo, utilize a pasta `resources/views/components/`.

### Botões (`<x-button>`)
Os botões possuem um padrão estrutural de padding (`px-4 py-2`), fonte (`text-sm font-medium`), borda (`rounded-lg`) e transição (`transition-colors`).
- **Primário:** Fundo `#2563eb` texto branco.
- **Secundário/Outline:** Fundo branco, borda neutra e texto cinza escuro.

### Inputs (`<x-input>`)
Todos os campos de texto possuem formatação uniforme: bordas cinza claro (`border-gray-300`), foco na cor da empresa (`focus:ring-brand focus:border-brand`), e raio igual aos botões (`rounded-lg`). Nunca desenhar inputs soltos, sempre utilize o componente que já cuida dos estados de erro.

### Cards (`<x-card>`)
Toda a estruturação de conteúdo em painéis (como as tabelas do dashboard ou métricas) deve ser envolvida no componente Card. Ele aplica automaticamente fundo branco (`bg-white`), bordas sutis (`rounded-xl` ou `rounded-2xl`), e a sombra (`shadow-sm`).

### Tabelas (`<x-table>`)
O componente de tabela cuida da responsividade (scroll-x no mobile), do cabeçalho cinza (`bg-gray-50`) e das bordas inferiores finas (`border-b border-gray-200`). As listagens de clientes, funcionários e relatórios devem usar esta casca para consistência.

### Badges (`<x-badge>`)
Pílulas de informação (ex: status "Concluído", "Pendente").
- Utilizam padding mínimo (`px-2.5 py-0.5`), raio arredondado forte (`rounded-full`), fonte pequena (`text-xs font-medium`). 
- A cor de fundo e texto variam conforme a propriedade (`type="success|warning|danger"`).

---

## Como Evoluir o Design System
Quando a interface precisar de um novo elemento (ex: um Accordion ou um Switch/Toggle), **não construa o código diretamente na página final**. Crie um `<x-accordion>` em `resources/views/components/`, teste-o e apenas aplique a tag na página. Isso mantém o *Codebase* manutenível e o design eternamente unificado.

---

## 3. Diretrizes de Responsividade
A aplicação deve operar de forma fluida em pelo menos 4 breakpoints: Celular (`sm`), Tablet (`md`), Notebook (`lg`) e Desktop (`xl` ou `2xl`).

- **Interface Administrativa (Painel de Gestão):** Abordagem *Desktop-First*. A maior parte das tarefas complexas e relatórios será consumida em notebooks ou monitores maiores. A versão mobile do painel deve agrupar menus e empilhar tabelas, mas o foco do layout primário é telas grandes.
- **Interface do Cliente (Agendamentos / Perfil):** Abordagem *Mobile-First*. Clientes acessarão majoritariamente pelo celular. 
  - **Não** devemos simplesmente "encolher" a tela de desktop.
  - No celular, utilizar *Bottom Navigations* (menus inferiores), botões largos para toque (`w-full`), cards em pilha vertical e navegação *Wizard* (passo-a-passo) sem poluição visual.

---

## 4. Diretrizes de Acessibilidade (a11y)
Para garantir que o sistema seja inclusivo e utilizável por todos, os componentes Blade e as Views finais devem respeitar as seguintes regras:
- **Labels:** Todo input (seja visualmente oculto ou não) deve possuir um `<label>` atrelado pelo ID.
- **Contraste:** Não utilizar tons de cinza demasiadamente claros sobre fundos brancos (ex: `text-gray-300` com `bg-white`). Textos devem estar entre `gray-600` e `gray-900`.
- **Foco:** Não remover anéis de foco (`outline-none` sem repor com `focus:ring`); a navegação por teclado (Tab) precisa exibir claramente onde o usuário está (foco azul da marca).
- **ARIA:** Utilizar `aria-hidden="true"` para ícones decorativos e `aria-label` para botões que possuam apenas ícones (ex: Fechar modal).
- **Feedback:** Mensagens de erro (`x-input-error`) devem estar abaixo do campo referenciado, usando texto claro (ex: `text-red-600`) para legibilidade, além da cor (não confiar apenas em borda vermelha).

---

## 5. Confirmações (UX de Prevenção de Erros)
Para ações de impacto permanente ou destrutivo, é obrigatório solicitar confirmação visual antes de disparar o backend. 
- **Exemplos de Ações Destrutivas:** Cancelar uma solicitação ou visita, remover instalador, remover um serviço ou uma área de atendimento.
- **Implementação:** Não utilizar o padrão genérico do navegador (`window.confirm()` ou `alert()`). Deve-se acionar um modal nativo da interface (como o componente `<x-confirmation-modal>` que suporta Alpine.js ou modais Tailwind bonitos), que bloqueie a tela, ofrezca os botões de "Confirmar" (em destaque vermelho ou apropriado) e "Cancelar".
