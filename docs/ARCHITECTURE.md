# Arquitetura do Sistema

Site e sistema de gestão de **uma empresa de energia solar**: site institucional, app do cliente, app do instalador
e painel do administrador, numa única aplicação Laravel (monólito MVC). Diagramas em [`tcc/DIAGRAMAS.md`](tcc/DIAGRAMAS.md).

## Stack
- Laravel 12 (PHP 8.4 no servidor), Blade + Tailwind + Alpine.js, Vite; Leaflet + OpenStreetMap nos mapas.
- Banco: SQLite no desenvolvimento e nos testes; PostgreSQL online (Neon).
- Integrações externas (todas opcionais para o funcionamento básico): OpenRouteService (distância de carro),
  Nominatim/OpenStreetMap (posição de endereços), ViaCEP (CEP no formulário) e IBGE (sugestão de municípios).

## Organização do código

Estrutura convencional do Laravel, organizada pelas responsabilidades do domínio:

```
app/
  Models/                 Business (empresa), User, Service, ServiceArea, ServiceRequest, ServiceLocation, Visit,
                          ServiceRequestInterest, ServiceRequestMessage, ServiceRequestAttachment, ServiceRequestEvent,
                          ProfessionalApplication, Setting, VerificationCode
  Models/Concerns/        BelongsToBusiness (dados da empresa do sistema)
  Enums/                  UserRole, ServiceRequestStatus, VisitStatus, VisitKind, CustomerStatus
  Services/               regras de negócio:
    ServiceRequestWorkflow  ciclo de vida da solicitação (envio, aceite, recusa, cancelamento, conclusão, histórico)
    VisitScheduler          liberação para o instalador e ciclo da visita (agendar, mudar o dia, previsão, iniciar,
                            chegada, concluir, ausência, cancelar), com trava contra conflito de agenda
    VisitAvailability       dias livres (para o cliente sugerir e para o instalador escolher)
    WorkCalendar            dias de trabalho e duração em dias
    ServiceAreaChecker      área de atendimento
    TravelEstimate, Routing/  estimativa de deslocamento (RoutingProvider → OpenRouteService; NominatimGeocoder)
    LocationGeocoder        posição dos endereços, em segundo plano
    VerificationCodeService, OTP/  verificação por código (desligada; ver "Identidade do cliente")
  Policies/               ServiceRequestPolicy, VisitPolicy, UserPolicy
  Http/Controllers/
    PublicSiteController    site institucional
    Admin/                  painel: Dashboard, Overview, ServiceRequest, Visit, Service, Professional,
                            ProfessionalApplication, Customer, ServiceArea, Workdays, Setting, Branding
    Client/                 app do cliente: CustomerHome, ServiceRequest, Profile
    Installer/              app do instalador: InstallerVisit, InstallerSchedule, OpenRequest, Travel
    Auth/                   logins (painel por e-mail; cliente por telefone + PIN; instalador por e-mail)
    ServiceRequestMessageController, AvatarController, ReferralCodeController, …  (usados por mais de um ambiente)
  Http/Middleware/        IsAdmin, IsProfessional, IsCustomer, EnsureCorrectPort, ResolveCompany,
                          TrustWorkerProxy, UsePortalSessionCookie, UsePortalRememberCookie, SecurityHeaders
  Support/                Company, Portal, Address, Phone, BrandPalette, CalendarStyle, Storage/DatabaseFilesystemAdapter
  Console/Commands/       company:create, photos:prune, locations:geocode, schema:guard
routes/
  web.php                 site (/) , painel (/dashboard, /profile) e arquivos guardados no banco
  admin.php               /admin/*  (grupo: port:admin + auth + admin)
  client.php              /app/*    (grupo: port:app; cliente e instalador)
  auth.php                login/recuperação de senha do painel
resources/views/
  site/      admin/      client/      installer/      auth/      components/      layouts/      partials/
```

Camadas de cada requisição: **rota → middleware (portal, login, papel) → controller (valida a entrada, chama a
policy) → service (regra de negócio, transação, travas) → models/banco → view Blade**. Controllers não contêm regra
de negócio de transição de estado; ela fica nos services e nos enums (`canTransitionTo`).

## A empresa (Business) e o escopo dos dados
- O sistema atende **uma empresa**. `App\Support\Company` devolve qual é: a de slug `COMPANY_SLUG` ou, sem essa
  configuração, a única cadastrada. É lida uma vez por requisição (o middleware `ResolveCompany` a renova).
- Por que a coluna `business_id` continua nas tabelas: o banco de produção nasceu na época em que o projeto era uma
  plataforma para várias empresas e ainda guarda dados de outras (uma barbearia e uma empresa de testes). O trait
  `BelongsToBusiness` filtra todas as consultas pela empresa do sistema e preenche `business_id` ao criar; sem empresa
  definida, nada é visível e nada é criado (**falha fechada**). Ver [`DATABASE.md`](DATABASE.md) e a decisão D2 em
  [`DECISIONS.md`](DECISIONS.md).
- `ResolveCompany` desconecta qualquer conta logada que não seja da empresa (sessão aberta ou "lembrar de mim"), e o
  login do painel só aceita a equipe dela. Validações `exists` de formulários são restritas à empresa.
- A empresa guarda a identidade (nome, logotipo, cor), o contato e o endereço (Configurações), usados no site, nos
  logins, no app, no painel e como partida padrão do deslocamento. Criação: `php artisan company:create`.

## Usuários, papéis e permissões
- `users.role`: `admin` (gestor da empresa), `professional` (instalador) e `customer` (cliente).
  `role` e `business_id` não são preenchíveis em massa (`forceCreate`/`forceFill` onde o sistema define esses campos).
- **Por ambiente (middleware):** `/admin/*` exige admin (`IsAdmin`); as telas do instalador exigem `IsProfessional`
  (o inativo continua entrando, mas não pede nem recebe serviços novos); as do cliente, `IsCustomer`. `EnsureCorrectPort` separa painel e app (porta local / caminho online).
- **Por registro (policies):**

| Policy | Habilidade | Quem pode |
|---|---|---|
| `ServiceRequestPolicy` | `manage` | admin da empresa |
| | `collaborate` (anotações internas e atualizações para o cliente) | admin da empresa ou instalador ativo com alguma visita na solicitação |
| | `view` (acompanhar, cancelar) | o próprio cliente da solicitação |
| `VisitPolicy` | `view` | admin da empresa ou o instalador da visita |
| | `work` (iniciar, chegada, concluir, ausência, mudar o dia, previsão) | o instalador da visita |
| | `manage` (cancelar, registrar situação) | admin da empresa |
| `UserPolicy` | `updateProfile` | o próprio usuário |

- Não existe "admin pode tudo": cada ação passa pela habilidade correspondente.
- **Áreas de sessão:** painel, instalador e cliente têm cookies de sessão próprios (`Portal::sessionArea`,
  `UsePortalSessionCookie`): os três podem ficar logados no mesmo navegador sem um derrubar o outro.

## Fluxo de um serviço
1. **Solicitação** (`ServiceRequestWorkflow::submit`): o cliente escolhe o serviço, informa o endereço (copiado para
   `service_locations`; o histórico não muda se ele alterar o cadastro), contato, descrição e, opcionalmente, um dia
   ou período de preferência. Fora da área de atendimento é recusada. Fica `pending` e **não ocupa agenda**.
2. **Interesse do instalador** (`service_request_interests`): instaladores veem as solicitações sem instalador
   (serviço, bairro/cidade, descrição e preferência; sem dados do cliente) e pedem para assumir.
3. **Análise e liberação**: o admin aceita ou recusa; ou **libera** para um dos que pediram (`VisitScheduler::release`:
   aceita se ainda pendente, os outros pedidos ficam recusados). Pode retirar a liberação enquanto não houver visita.
4. **Agendamento** (`VisitScheduler::schedule`): o instalador liberado escolhe **só o dia**; a duração vem do serviço
   (em dias de trabalho). A solicitação passa a `scheduled`. Ele pode mudar o dia e a previsão de término.
5. **Execução**: iniciar ("a caminho"), avisar chegada ("em andamento"), concluir ou registrar cliente ausente.
   Instalador e admin trocam **anotações internas** e publicam **atualizações com fotos** para o cliente.
6. **Conclusão em duas etapas**: concluir a visita de execução só **sinaliza** o fim; o admin confere fotos e
   anotações e **confirma** (`ServiceRequestWorkflow::complete`). Só então o cliente vê "Concluído".
7. Cancelamento: pela empresa ou pelo cliente, até a conclusão, desde que nenhuma visita esteja em andamento.

Detalhes de cada regra em [`BUSINESS_RULES.md`](BUSINESS_RULES.md).

## Agenda por dias
- Sem horários: o serviço dura N **dias de trabalho** (`services.duration_days`) ou "menos de 1 dia" (vazio), que
  ocupa um dia e pode dividi-lo com outros (`visits.shares_day`). Os dias contam a partir do início, pulando as
  folgas (`WorkCalendar::lastDay`). A visita ocupa datas inteiras (`starts_at` 00:00 do primeiro dia, `ends_at`
  23:59:59 do último). Os dias de trabalho da empresa ficam na configuração `workdays` (tela Expediente).
- **Conflito:** dois serviços de um dia ou mais do mesmo instalador nunca se sobrepõem: trava `visits:{empresa}`
  + checagem na transação + no PostgreSQL a restrição `visits_no_overlap` (btree_gist). Serviço de menos de um dia
  pode dividir a data: a operação segue e a tela avisa. Uma solicitação nunca fica com visitas ativas de dois
  instaladores ao mesmo tempo.

## Comunicação entre as partes
- **Navegador ↔ servidor:** páginas Blade renderizadas no servidor (formulários HTML, CSRF), com Alpine.js para
  interações locais e algumas chamadas `fetch` que devolvem JSON (dias livres, agenda do instalador, deslocamento,
  endereço a partir de um ponto no mapa). Não há API pública (`routes/api.php` não existe).
- **Servidor ↔ serviços externos:** só pelo servidor, com chave guardada nele (OpenRouteService) e tempo limite;
  se falharem, a tela informa e o resto do sistema segue.
- **Tarefas agendadas** (`routes/console.php`, rodando com `schedule:work`): `photos:prune` (03:00, apaga fotos de
  solicitações concluídas há mais de 5 dias, para caber no banco gratuito) e `locations:geocode` (a cada minuto,
  posição dos endereços novos).
- **Arquivos** (logotipos, fotos de perfil e das atualizações): disco local no desenvolvimento; online, guardados no
  banco (`stored_files`, disco "database") porque o disco do servidor gratuito é apagado a cada reinício. As fotos das
  atualizações ficam num disco privado e só saem por rota que confere a permissão.

## Identidade do cliente
- O cliente entra pelo telefone **e um PIN de 4 a 6 números** criado no primeiro acesso (hash em `users.password`;
  `users.pin_set_at`). 5 PINs errados bloqueiam o telefone por 15 minutos; PINs óbvios são recusados.
  Esqueceu: o admin redefine em Clientes; no próximo acesso o cliente cria outro.
- **Limite conhecido:** o PIN não comprova a posse do número como um código por SMS faria. A verificação por código
  (`OTP_ENABLED`) existe no código, mas o único canal (`LogOtpChannel`) é de desenvolvimento e se recusa a rodar em
  produção: falta um provedor de SMS/WhatsApp.
- **Instaladores** entram por e-mail e senha. Podem pedir cadastro pelo app (`professional_applications`): o pedido
  não é uma conta; só vira usuário quando o admin aprova. Admin e instaladores ativos podem gerar um **código de
  indicação**; o pedido indicado aparece primeiro na lista do admin.

## Publicação
Docker no Render (plano gratuito) atrás de um Cloudflare Worker, banco PostgreSQL no Neon. Ver
[`PUBLICACAO.md`](PUBLICACAO.md) e o diagrama de implantação.

## Princípios
- Monólito especializado, sem módulos intercambiáveis: estruturas existem para organizar o domínio solar.
- Regras de negócio nos services e enums; validação nos controllers/requests; autorização nas policies.
- Integridade garantida também pelo banco quando importa (restrição de sobreposição, índices únicos parciais).
- YAGNI: nada de pacotes ou abstrações antes da necessidade. O `RoutingProvider` é a única interface de integração,
  porque o provedor de rotas tem limites de uso e pode precisar ser trocado.
