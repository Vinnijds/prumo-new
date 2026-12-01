# Decisões Arquiteturais (ADRs)

Cada decisão: contexto, decisão e consequência. As mais recentes primeiro.

### D1 — Sistema dedicado a uma empresa de energia solar (remodelagem, nov/2026)
- **Contexto:** o projeto começou como sistema de barbearia, virou uma "plataforma modular" (barbearia + serviços
  externos, várias empresas por instalação) e o produto real passou a ser o de uma empresa de energia solar.
  A plataforma trazia módulos, tipo de negócio, escolha de empresa, textos que mudavam por tipo e telas que não
  serviam ao cliente real.
- **Decisão:** um monólito especializado no domínio solar, com a estrutura convencional do Laravel (Models, Services,
  Policies, Controllers por ambiente). Foram removidos o módulo de barbearia, o "tipo de negócio", o roteamento por
  módulo, a escolha de empresa e a página por empresa. O site institucional passou a ser a raiz do endereço.
- **Consequência:** menos código e menos conceitos; cada tela e regra existe por causa do negócio solar.

### D2 — Uma empresa por instalação, mantendo `business_id` (remodelagem, nov/2026)
- **Contexto:** o banco de produção é compartilhado com dados de outras empresas (barbearia e empresa de testes).
- **Decisão:** a empresa do sistema é fixa (`COMPANY_SLUG` ou a única cadastrada, `App\Support\Company`). A coluna
  `business_id` e o filtro `BelongsToBusiness` ficam, agora só para isolar a empresa do sistema dos dados antigos;
  sem empresa definida o sistema falha fechado. Contas de outras empresas são desconectadas.
- **Alternativa recusada (por ora):** apagar `business_id` e os dados das outras empresas: destrutivo em produção.
- **Consequência:** compatível com o banco atual sem perder dados. Quando o banco tiver só a empresa solar, a coluna
  pode sair numa migração própria.

### D3 — Remoção da barbearia protegida por migração que se recusa a rodar (nov/2026)
- **Decisão:** uma migração nova apaga as tabelas e colunas exclusivas da barbearia, mas para sem mudar nada se ainda
  existir empresa do tipo barbearia. As migrações já aplicadas não são editadas.
- **Consequência:** nenhuma perda acidental; a publicação exige antes uma decisão explícita sobre os dados antigos
  (ver `DATABASE.md`).

### D4 — Agenda por dias, sem horários
- **Contexto:** instalação e manutenção solares duram dias; horários quebrados não refletem a operação.
- **Decisão:** serviços em dias de trabalho ("menos de 1 dia" ou N dias); visitas ocupam datas inteiras; dias de
  trabalho configuráveis.
- **Consequência:** agenda simples para o instalador e para o cliente; conflito verificado por intervalo de datas.

### D5 — O instalador escolhe o serviço e o dia; o admin libera e confirma
- **Decisão:** instaladores pedem para assumir; o admin libera para um; o liberado marca o dia. A conclusão é
  sinalizada pelo instalador e confirmada pelo admin após conferir fotos e anotações.
- **Consequência:** o admin controla quem atende e a qualidade da entrega, sem precisar montar a agenda de cada um.

### D6 — Conflito de agenda garantido também pelo banco
- **Decisão:** trava de aplicação + checagem dentro da transação + restrição `EXCLUDE` (btree_gist) no PostgreSQL.
- **Consequência:** duas requisições simultâneas não conseguem marcar o mesmo instalador em serviços sobrepostos.

### D7 — Cliente com telefone + PIN, sem SMS
- **Contexto:** não há provedor de SMS/WhatsApp contratado.
- **Decisão:** PIN criado no primeiro acesso, com bloqueio por tentativas. A verificação por código fica no código,
  desligada, para quando houver provedor.
- **Consequência:** acesso simples e gratuito; o PIN não comprova a posse do número (limite documentado).

### D8 — Infraestrutura gratuita: Render + Neon + Cloudflare Worker
- **Decisão:** servidor Docker no Render (dorme sem uso; um Worker "despertador" o mantém acordado), PostgreSQL no Neon,
  Worker na frente com segredo compartilhado (o endereço direto do servidor não serve sozinho). Arquivos guardados no
  banco porque o disco do Render é efêmero; fotos antigas apagadas para caber na cota.
- **Consequência:** custo zero, com os limites de cota e de acordar o servidor documentados em `PUBLICACAO.md`.

### D9 — Blade + Alpine.js, sem SPA
- **Decisão:** páginas renderizadas no servidor; Alpine.js e `fetch` só onde há interação (escolha do dia, mapa,
  deslocamento).
- **Consequência:** um só projeto, sem API pública nem build pesado de front-end.

### D10 — Laravel Breeze para a autenticação do painel
- **Decisão:** Breeze (simples) em vez de Jetstream/Fortify.
- **Consequência:** menos dependências; os logins do app (telefone + PIN e instalador) foram escritos sobre ele.

### D11 — SQLite no desenvolvimento e nos testes
- **Decisão:** SQLite local (sem servidor de banco) e PostgreSQL em produção; recursos específicos do PostgreSQL
  (restrição de sobreposição) ficam condicionados ao driver, com a mesma regra garantida na aplicação.
