# Relatório da remodelagem — de plataforma multissegmento para sistema de energia solar

Data: 07/11/2026. Trabalho feito na pasta local do projeto, sem commits, sem publicação e sem acesso ao banco de
produção. As migrações novas não foram executadas no banco local (`database/database.sqlite`).

## 1. Diagnóstico da arquitetura anterior
- **"Monólito modular" para vários segmentos**: núcleo em `app/` + `app/Modules/Barbershop` (agenda por horário,
  expediente, caixa, comissões, relatórios) + `app/Modules/FieldServices` (o sistema solar), cada módulo com
  providers e rotas próprias carregadas sob o middleware `business.type:{tipo}`.
- **Multiempresa (SaaS)**: tabela `businesses` com `type` (`barbershop`|`field_service`), `Tenant` resolvido por
  requisição (usuário, endereço do Worker, sessão, cookie ou a única empresa), tela de escolha de empresa
  (`/app/empresas`), página por empresa (`/{slug}`), URL personalizável, Worker por empresa, textos que mudavam por
  tipo (`Labels::`, `BusinessType`), cor padrão por tipo, telas e controllers que despachavam por tipo.
- **Produção** (Render + Neon, um banco compartilhado) com três empresas: `cortexa` (barbearia), `solnobre`
  (solar de testes) e `dletrica` (cliente real de energia solar).
- **Testes de base:** 269 passando, 1 pulado.
- **Documentação divergente:** README e regras descreviam um sistema de barbearia em MySQL/Laravel 11; o roteiro e o
  mapa de telas eram da barbearia; o ARCHITECTURE.md misturava os dois módulos e tinha trechos desatualizados
  (ex.: "concluir a visita conclui a solicitação", contrariando a conclusão em duas etapas do código).

## 2. Funcionalidades solares identificadas e preservadas
Todas as funcionalidades do antigo módulo `FieldServices` foram mantidas com o mesmo comportamento (os testes do
módulo continuam passando, adaptados só nos pontos de multiempresa; `tests/Feature/Solar` tem hoje 92 testes, contando
os novos de isolamento):
solicitação com área de atendimento e preferência de dia/período; pedidos de atribuição pelo instalador; liberação
pelo admin; agendamento por dias com controle de conflito (trava + `visits_no_overlap`); mudança de dia e de previsão;
execução (saída, chegada, conclusão, ausência); conclusão em duas etapas; situação vista pelo cliente; histórico;
anotações internas e atualizações com fotos (e limpeza automática das fotos); área de atendimento; dias de trabalho;
configurações do cliente; calendário do mês e painel inicial; cadastro e aprovação de instaladores; código de
indicação; login do cliente por telefone + PIN; foto de perfil e modo escuro; estimativa de deslocamento
(OpenRouteService/Nominatim); arquivos guardados no banco; Worker e despertador.

## 3. Componentes de barbearia removidos
- `app/Modules/Barbershop` inteiro (34 arquivos): agendamentos, atendimentos, caixa, comissões, relatórios,
  disponibilidade por horário, bloqueios, mudanças de expediente, policies, rotas e provider.
- Telas: `admin/appointments`, `admin/cash-register`, `admin/commissions`, `admin/reports`, `admin/partials/schedule-board`,
  `admin/business-hours` (expediente com horários), `dashboard.blade.php`, `client/booking/*`, `client/barber-*`,
  `client/home` da barbearia, `client/profile/appointments`, `client/partials/*`, imagem `login-barbearia.jpg`.
- Campos de comissão na edição do profissional, duração em minutos no cadastro de serviço, regra "antecedência para
  cancelar" nas Configurações, `AppointmentFactory`, seeder da barbearia.
- Testes exclusivos da barbearia (agendamentos, caixa, comissões, relatórios, disponibilidade, expediente, multi-barbearia).
- Banco (migração nova, protegida): tabelas `appointments`, `attendances`, `commissions`, `cash_registers`,
  `cash_movements`, `barber_weekly_blocks`, `blocked_times`, `barber_service_commissions`, `business_hours`,
  `business_hour_templates`; colunas `users.commission_type/commission_value`, `services.duration_minutes`, `businesses.type`.

## 4. Abstrações genéricas removidas ou simplificadas
| Antes | Depois |
|---|---|
| `app/Modules/*` com providers e rotas por módulo | Estrutura convencional: `app/Models`, `app/Services`, `app/Policies`, `app/Http/Controllers/{Admin,Client,Installer}`, `routes/{web,admin,client}.php` |
| `BusinessType`, `EnsureBusinessType` (`business.type`), `Labels::` | Removidos; textos fixos do domínio ("Instalador", "empresa") |
| `Tenant` resolvido por requisição (endereço, sessão, cookie, usuário) | `Company`: empresa fixa (`COMPANY_SLUG` ou a única), lida uma vez por requisição |
| `ResolveBusiness` + `EnsureBusinessSelected` + escolha de empresa + `/{slug}` | `ResolveCompany` (desconecta contas de outra empresa); site institucional em `/` |
| Despachantes por tipo (`Admin\DashboardController`, `Client\HomeController`, `BusinessHoursController`) | Controllers diretos (`DashboardController`, `CustomerHomeController`, `WorkdaysController`) |
| Personalização com URL e tipo de negócio | Nome, logotipo e cor |
| `business:create --type=` e `BusinessSetup` | `company:create` |
| Cor padrão por tipo | Cor padrão única (âmbar) |
| Comandos `field-services:*` | `photos:prune`, `locations:geocode` |
| `FieldServiceShowcaseSeeder` / `FieldServiceDemoSeeder` | `ShowcaseSeeder` (e o `DatabaseSeeder` só com a empresa solar) |
| Workers por empresa (`SHOP_URL_PATTERN`) | Um Worker; `TrustWorkerProxy` responde 404 a Workers de outra empresa |

**Mantido e justificado:** `businesses` (identidade e contato da empresa) e `business_id` + `BelongsToBusiness`
(isolam a empresa do sistema dos dados antigos no banco compartilhado — ver `DATABASE.md` e `DECISIONS.md` D2).

## 5. Estrutura arquitetural final
Monólito Laravel especializado: rotas por ambiente (site, painel, app do cliente, app do instalador) → middleware de
portal/papel/empresa → controllers → policies → services de domínio (`ServiceRequestWorkflow`, `VisitScheduler`,
`VisitAvailability`, `WorkCalendar`, `ServiceAreaChecker`, `TravelEstimate`) → models/banco → views Blade.
Detalhes em `ARCHITECTURE.md`; diagrama em `tcc/DIAGRAMAS.md` §5.

Novo: **site institucional** (`PublicSiteController`, `site/home`), alimentado só por dados já cadastrados
(nome, logotipo, cor, serviços ativos, área de atendimento, contato) e com acesso ao app do cliente, do instalador e
ao painel. O único texto fixo é a descrição do que a empresa faz ("Instalação e serviços de energia solar") e o passo a
passo do fluxo que o sistema implementa; não há números, certificações ou garantias.

## 6. Banco de dados: alterações e riscos
- **Migração nova** `2026_11_07_000100_remove_barbershop_schema` (detalhes em `DATABASE.md`). Proteção: falha sem
  alterar nada se houver empresa do tipo barbearia. Testada: em banco novo (aplica), numa cópia do banco local com a
  `cortexa` (recusa, nada muda) e em teste automatizado (recusa e depois aplica).
- **Risco 1 — publicação bloqueada até decidir sobre a `cortexa`.** Com a barbearia no banco de produção, a nova
  versão não sobe (o Render mantém a anterior). É intencional: apagar os dados dela é decisão do responsável.
- **Risco 2 — `COMPANY_SLUG` ausente.** Com duas ou mais empresas no banco e sem `COMPANY_SLUG`, o sistema não mostra
  dados (503 no site, contas desconectadas). Configurar `COMPANY_SLUG=dletrica` no Render antes de publicar.
- **Risco 3 — banco local de desenvolvimento.** O `database/database.sqlite` atual tem a `cortexa`; `php artisan migrate`
  nele vai falhar pela proteção. Usar um banco novo para desenvolver.
- **Risco 4 — usuários de outras empresas.** Contas da `cortexa` e da `solnobre` deixam de entrar no sistema publicado.
- Sem perda de dados solares: nenhuma tabela/coluna solar foi alterada; colunas legadas solares (`visits.work_minutes`,
  `service_requests.preferred_starts_at`) foram mantidas.

## 7. Documentação e diagramas produzidos
- Reescritos: `README.md`, `docs/ARCHITECTURE.md`, `docs/BUSINESS_RULES.md`, `docs/DATABASE.md`, `docs/DECISIONS.md`,
  `docs/ROUTES.md`, `docs/PUBLICACAO.md`. Ajustados: `docs/DESIGN_SYSTEM.md`, `docs/DEVELOPMENT_RULES.md`, `docs/ROTAS.md`.
- Novos: `docs/tcc/MODELAGEM.md` (problema, objetivos, escopo, atores, entidades, regras, limites, perguntas da banca),
  `docs/tcc/DIAGRAMAS.md` (casos de uso, DER, classes, 3 sequências, arquitetura, implantação — sintaxe Mermaid
  validada), este relatório.
- Removidos (barbearia/plataforma): `docs/ROADMAP.md`, `docs/SCREENS.md`, `docs/TELAS_SISTEMA.md`, `docs/UI.md`, `docs/design/`.

## 8. Testes executados e resultados
- Base antes: **269 passando, 1 pulado**.
- Depois: **170 testes** (1 pulado, o mesmo de antes). A diferença são os testes exclusivos da barbearia, removidos.
- Testes reescritos/novos para a arquitetura final: `Solar/OtherCompanyDataTest` (contas e dados de outra empresa no
  banco, falha fechada, só telas solares), `Platform/PlatformIntegrityTest` (empresa única, `company:create`, remoção
  protegida da barbearia), `Online/OnlineModeTest` (Worker da empresa; Workers antigos recusados),
  `Branding/BrandingTest`, `Platform/SessionAreasTest`, `Audit/AuditFixesTest` e `Audit/ScreenSweepTest` (todas as
  telas de todos os perfis com os dados da vitrine, sem erro e sem nenhum texto de barbearia/plataforma).
- Verificação manual: site institucional (computador e celular) e painel com a empresa de exemplo; build do front-end
  (`npm run build`).
- **PostgreSQL não foi testado nesta remodelagem** (não há PostgreSQL local). A migração nova usa só `dropIfExists` e
  `dropColumn`, suportados nos dois bancos; a restrição `visits_no_overlap` não foi alterada.

## 9. Pendências e decisões que dependem de validação
1. ~~Dados da `cortexa` e da `solnobre` em produção~~ — **resolvido em 07/11/2026**: por decisão do responsável o banco
   ficou só com a `dletrica`, após backup e verificação de integridade (ver `DATABASE.md`, "Limpeza do banco de produção").
2. Com o banco só da `dletrica`, `business_id` pode sair numa migração futura (opcional).
3. **`COMPANY_SLUG=dletrica`** no Render (recomendado; com uma empresa só, o sistema já a encontra sem ele).
4. **Workers `cortexa` e `solnobre`** na Cloudflare: apagar pelo painel quando decidido.
5. **Nome da infraestrutura:** serviço do Render `cortenobre` e subdomínio `noprumo.workers.dev` mantidos (renomear muda
   os endereços). O `APP_NAME` do `render.yaml` passou a "Energia Solar" (só aparece se a empresa não for encontrada).
6. **Chave `prumo:partida`** no navegador do instalador (ponto de partida salvo) mantida para não apagar a escolha já
   salva nos aparelhos; é um identificador interno, não aparece na tela.
7. **Texto do site:** confirmar com a empresa a frase "Instalação e serviços de energia solar." e preencher telefone,
   e-mail e endereço em Configurações (o site só mostra o que estiver cadastrado).
8. **Nome da pasta/repositório** (`ProjectBarber`) não foi alterado; renomear é decisão do responsável.
9. **PIN sem SMS:** limite conhecido de segurança (ver `ARCHITECTURE.md`).
