# Diagramas

Diagramas em [Mermaid](https://mermaid.js.org/) (o GitHub e o VS Code os desenham direto do Markdown). Todos
correspondem ao código atual; nomes entre crases são classes, tabelas ou rotas reais.

## 1. Diagrama de casos de uso

```mermaid
flowchart LR
    Visitante([Visitante])
    Cliente([Cliente])
    Instalador([Instalador])
    Candidato([Candidato a instalador])
    Admin([Administrador])
    ORS[[Provedor de rotas]]

    subgraph Sistema de Gestão de Serviços Solares
        UC01((Consultar site da empresa))
        UC02((Entrar com telefone e PIN))
        UC03((Solicitar visita técnica))
        UC04((Acompanhar solicitação))
        UC05((Cancelar solicitação))
        UC06((Pedir para assumir serviço))
        UC07((Marcar / mudar dia da visita))
        UC08((Executar visita: sair, chegar, concluir, ausente))
        UC09((Publicar atualização com fotos / anotação))
        UC10((Estimar deslocamento))
        UC11((Pedir cadastro de instalador))
        UC12((Analisar solicitação: aceitar, recusar, cancelar))
        UC13((Liberar solicitação para instalador))
        UC14((Confirmar conclusão))
        UC15((Cancelar visita))
        UC16((Cadastrar serviços, área, dias de trabalho, identidade))
        UC17((Aprovar / recusar instalador))
        UC18((Ver calendário e agenda))
        UC19((Redefinir PIN de cliente))
    end

    Visitante --- UC01
    Cliente --- UC02 & UC03 & UC04 & UC05
    Instalador --- UC06 & UC07 & UC08 & UC09 & UC10
    Candidato --- UC11
    Admin --- UC12 & UC13 & UC14 & UC15 & UC16 & UC17 & UC18 & UC19 & UC09
    UC10 --- ORS
    UC03 -. inclui .-> UC02
    UC07 -. requer .-> UC13
    UC14 -. requer .-> UC08
```

| Caso de uso | Ator | Pré-condição | Resultado | Regras |
|---|---|---|---|---|
| UC03 Solicitar visita | Cliente | Logado | Solicitação `pending`, local copiado, evento `requested` | RN-01, RN-02, RN-04 |
| UC06 Pedir para assumir | Instalador ativo | Solicitação sem instalador | Pedido `pending` | RN-08, RN-22 |
| UC13 Liberar | Admin | Pedido pendente, sem visita ativa | Pedido `assigned`, demais `declined`, solicitação `accepted` | RN-08 |
| UC07 Marcar dia | Instalador liberado | Solicitação `accepted`/`scheduled` | Visita `scheduled`, solicitação `scheduled` | RN-09 a RN-12 |
| UC08 Executar | Instalador da visita | Visita ativa | Visita `in_progress` → `completed`/`no_show` | RN-15, RN-16 |
| UC14 Confirmar conclusão | Admin | Conclusão sinalizada | Solicitação `completed` | RN-16, RN-17 |
| UC05 Cancelar | Cliente ou admin | Não concluída, sem visita em andamento | Solicitação e visitas não iniciadas canceladas | RN-06 |

## 2. Diagrama entidade-relacionamento (DER)

```mermaid
erDiagram
    businesses ||--o{ users : "business_id"
    businesses ||--o{ services : ""
    businesses ||--o{ service_areas : ""
    businesses ||--o{ settings : ""
    businesses ||--o{ service_requests : ""
    businesses ||--o{ professional_applications : ""
    users ||--o{ service_requests : "customer_id"
    services ||--o{ service_requests : "service_id"
    service_locations ||--|| service_requests : "service_location_id"
    service_requests ||--o{ visits : "service_request_id"
    users ||--o{ visits : "professional_id"
    service_requests ||--o{ service_request_interests : ""
    users ||--o{ service_request_interests : "professional_id"
    service_requests ||--o{ service_request_messages : ""
    users ||--o{ service_request_messages : "author_id"
    service_request_messages ||--o{ service_request_attachments : ""
    service_requests ||--o{ service_request_events : ""
    visits |o--o{ service_request_events : "visit_id"
    users |o--o{ service_request_events : "actor_id"
    users |o--o{ professional_applications : "referred_by / decided_by / user_id"

    businesses {
        bigint id PK
        string name
        string slug UK
        string logo_path
        string brand_color
        string phone
        string email
        string address
        decimal latitude
        decimal longitude
    }
    users {
        bigint id PK
        bigint business_id FK
        string name
        string email
        string password "senha ou hash do PIN"
        enum role "admin | professional | customer"
        enum status "active | inactive"
        string phone
        decimal vehicle_km_per_liter
        decimal fuel_price_per_liter
        string referral_code UK
        timestamp deleted_at
    }
    services {
        bigint id PK
        bigint business_id FK
        string name
        text description
        decimal price
        smallint duration_days "vazio = menos de 1 dia"
        string icon
        boolean active
    }
    service_areas {
        bigint id PK
        bigint business_id FK
        char state
        string city "nula = estado inteiro"
        string city_key
    }
    settings {
        bigint id PK
        bigint business_id FK
        string key "workdays, customer_booking_days, customer_date_range"
        text value
    }
    service_requests {
        bigint id PK
        bigint business_id FK
        bigint customer_id FK
        bigint service_id FK
        bigint service_location_id FK
        string status "pending | accepted | scheduled | completed | rejected | cancelled"
        text description
        string contact_name
        string contact_phone
        date preferred_from
        date preferred_until
        timestamp decided_at
        timestamp closed_at
    }
    service_locations {
        bigint id PK
        string postal_code
        string street
        string number
        string district
        string city
        char state
        decimal latitude
        decimal longitude
    }
    visits {
        bigint id PK
        bigint service_request_id FK
        bigint professional_id FK
        enum kind "service | inspection"
        datetime starts_at
        datetime ends_at
        smallint work_days
        boolean shares_day
        string status "scheduled | in_progress | completed | cancelled | no_show"
        timestamp started_at
        timestamp arrived_at
        timestamp finished_at
    }
    service_request_interests {
        bigint id PK
        bigint service_request_id FK
        bigint professional_id FK
        string status "pending | assigned | declined"
    }
    service_request_messages {
        bigint id PK
        bigint service_request_id FK
        bigint author_id FK
        string visibility "internal | customer"
        text body
    }
    service_request_attachments {
        bigint id PK
        bigint service_request_message_id FK
        string path
        string mime_type
        bigint size
    }
    service_request_events {
        bigint id PK
        bigint service_request_id FK
        bigint visit_id FK
        bigint actor_id FK
        string type
        json details
        text note
    }
    professional_applications {
        bigint id PK
        bigint business_id FK
        string name
        string email
        string status "pending | approved | rejected"
        bigint referred_by FK
        bigint user_id FK
    }
```

Todas as tabelas de operação também têm `business_id` (omitido em algumas acima para legibilidade); ver
[`../DATABASE.md`](../DATABASE.md). Tabelas de infraestrutura (`stored_files`, `verification_codes`, sessões, cache,
filas) não aparecem.

## 3. Diagrama de classes (modelo e serviços)

```mermaid
classDiagram
    direction LR
    class Business {
        +name
        +slug
        +brand_color
        +accentColor() string
        +logo_url
    }
    class User {
        +role: UserRole
        +status
        +isAdmin() bool
        +isProfessional() bool
        +isCustomer() bool
        +worksAt(businessId) bool
    }
    class Service {
        +name
        +duration_days
        +active
    }
    class ServiceRequest {
        +status: ServiceRequestStatus
        +customerStatus() CustomerStatus
        +awaitingConfirmation() bool
        +cancellableByCustomer() bool
        +releasedTo() int
        +nextVisit() Visit
    }
    class ServiceLocation
    class Visit {
        +kind: VisitKind
        +status: VisitStatus
        +starts_at
        +ends_at
        +shares_day
        +spansDays() bool
    }
    class ServiceRequestInterest {
        +status
    }
    class ServiceRequestMessage {
        +visibility
        +body
    }
    class ServiceRequestAttachment
    class ServiceRequestEvent {
        +type
        +details
    }
    class ServiceRequestStatus {
        <<enumeration>>
        pending
        accepted
        scheduled
        completed
        rejected
        cancelled
        +canTransitionTo(next) bool
    }
    class VisitStatus {
        <<enumeration>>
        scheduled
        in_progress
        completed
        cancelled
        no_show
        +canTransitionTo(next) bool
    }
    class ServiceRequestWorkflow {
        +submit(customer, service, address, data) ServiceRequest
        +accept(request, actor)
        +reject(request, actor, reason)
        +cancel(request, actor, reason)
        +complete(request, actor)
        +record(request, type, actor)
    }
    class VisitScheduler {
        +release(request, interest, actor)
        +revokeRelease(request, actor)
        +schedule(request, installer, day, days, kind) Visit
        +reschedule(visit, day, actor) Visit
        +updateForecast(visit, endDay, actor) Visit
        +start(visit, actor) Visit
        +arrive(visit, actor) Visit
        +complete(visit, actor) Visit
        +noShow(visit, actor) Visit
        +cancel(visit, reason, actor) Visit
    }
    class VisitAvailability {
        +forCustomer(serviceDays) array
        +forProfessional(id, serviceDays) array
    }
    class WorkCalendar {
        +workdays() array
        +lastDay(start, days) date
    }
    class ServiceAreaChecker {
        +covers(city, state) bool
    }

    Business "1" --> "*" User
    User "1" --> "*" ServiceRequest : cliente
    Service "1" --> "*" ServiceRequest
    ServiceRequest "1" --> "1" ServiceLocation
    ServiceRequest "1" --> "*" Visit
    User "1" --> "*" Visit : instalador
    ServiceRequest "1" --> "*" ServiceRequestInterest
    ServiceRequest "1" --> "*" ServiceRequestMessage
    ServiceRequestMessage "1" --> "*" ServiceRequestAttachment
    ServiceRequest "1" --> "*" ServiceRequestEvent
    ServiceRequest ..> ServiceRequestStatus
    Visit ..> VisitStatus
    ServiceRequestWorkflow ..> ServiceRequest : altera e registra
    ServiceRequestWorkflow ..> ServiceAreaChecker
    VisitScheduler ..> ServiceRequestWorkflow
    VisitScheduler ..> WorkCalendar
    VisitScheduler ..> Visit : cria e altera
    VisitAvailability ..> WorkCalendar
```

## 4. Diagramas de sequência

### 4.1 Cliente solicita uma visita técnica

```mermaid
sequenceDiagram
    actor C as Cliente
    participant N as Navegador (app)
    participant SC as Client\ServiceRequestController
    participant VA as VisitAvailability
    participant WF as ServiceRequestWorkflow
    participant AC as ServiceAreaChecker
    participant DB as Banco

    C->>N: abre /app/solicitar e escolhe o serviço
    N->>SC: GET /app/solicitar/horarios (fetch)
    SC->>VA: forCustomer(dias do serviço)
    VA->>DB: visitas ativas dos instaladores ativos
    VA-->>SC: dias livres (só datas)
    SC-->>N: JSON
    C->>N: endereço, contato, dia/período (opcional)
    N->>SC: POST /app/solicitar
    SC->>SC: valida formulário e confere a preferência de novo
    SC->>WF: submit(cliente, serviço, endereço, dados)
    WF->>AC: covers(cidade, UF)?
    alt fora da área
        AC-->>WF: não
        WF-->>SC: DomainException
        SC-->>N: volta com o erro
    else dentro da área
        WF->>DB: BEGIN, cria service_location, cria service_request (pending), evento "requested", COMMIT
        WF-->>SC: solicitação
        SC-->>N: redireciona para /app/solicitacoes/{id}
    end
```

### 4.2 Instalador pede, admin libera, instalador marca o dia

```mermaid
sequenceDiagram
    actor I as Instalador
    actor A as Administrador
    participant OR as Installer\OpenRequestController
    participant AR as Admin\ServiceRequestController
    participant IS as Installer\InstallerScheduleController
    participant VS as VisitScheduler
    participant WF as ServiceRequestWorkflow
    participant DB as Banco

    I->>OR: POST /app/profissional/servicos/{id}/interesse
    OR->>DB: cria service_request_interest (pending)
    A->>AR: POST /admin/solicitacoes/{id}/liberar/{pedido}
    AR->>AR: authorize manage
    AR->>VS: release(solicitação, pedido, admin)
    VS->>DB: BEGIN, trava solicitação e pedido (FOR UPDATE)
    VS->>WF: transition(pending → accepted) se ainda pendente
    VS->>DB: pedido = assigned, outros = declined, evento "released", COMMIT
    I->>IS: GET .../agenda (fetch) → dias livres e ocupados dele
    I->>IS: POST /app/profissional/servicos/{id}/agendar (dia)
    IS->>VS: schedule(solicitação, instalador, dia, dias do serviço)
    VS->>VS: dia de trabalho, hoje ou depois, calcula último dia (WorkCalendar)
    VS->>DB: trava de agenda "visits:{empresa}"
    VS->>DB: BEGIN, trava solicitação, confere liberação, um só instalador e sobreposição
    alt sobrepõe serviço de dia inteiro
        VS-->>IS: DomainException (ou violação de visits_no_overlap no PostgreSQL)
    else livre (ou divide a data com aviso)
        VS->>DB: cria visit (scheduled)
        VS->>WF: transition(accepted → scheduled), evento "visit_scheduled"
        VS->>DB: COMMIT
        VS-->>IS: visita (+ aviso se divide a data)
    end
```

### 4.3 Execução e conclusão em duas etapas

```mermaid
sequenceDiagram
    actor I as Instalador
    actor A as Administrador
    actor C as Cliente
    participant IV as Installer\InstallerVisitController
    participant MC as ServiceRequestMessageController
    participant VS as VisitScheduler
    participant WF as ServiceRequestWorkflow
    participant DB as Banco

    I->>IV: POST /app/visitas/{id}/iniciar
    IV->>VS: start → visita in_progress (cliente vê "A caminho")
    I->>IV: POST /app/visitas/{id}/cheguei
    IV->>VS: arrive → arrived_at (cliente vê "Em andamento")
    I->>MC: POST mensagem "customer" com fotos
    MC->>DB: mensagem + anexos (disco privado)
    I->>IV: POST /app/visitas/{id}/concluir
    IV->>VS: complete → visita completed
    Note over VS,DB: solicitação continua "scheduled"<br/>(awaitingConfirmation = verdadeiro)
    C->>C: vê "Em andamento" e as fotos publicadas
    A->>WF: POST /admin/solicitacoes/{id}/concluir (após conferir)
    WF->>DB: scheduled → completed, closed_at, evento "completed"
    C->>C: passa a ver "Concluído"
    Note over DB: 5 dias depois, photos:prune apaga as fotos (o texto fica)
```

## 5. Diagrama de arquitetura da aplicação

```mermaid
flowchart TB
    subgraph Clientes[Navegadores]
        SITE[Visitante<br/>site /]
        APPC[Cliente<br/>/app]
        APPI[Instalador<br/>/app/visitas, /app/profissional]
        ADM[Administrador<br/>/admin]
    end

    subgraph Laravel[Aplicação Laravel - monólito]
        direction TB
        MW[Middleware<br/>TrustWorkerProxy · sessões por área · ResolveCompany<br/>EnsureCorrectPort · IsAdmin / IsProfessional / IsCustomer]
        subgraph C[Controllers]
            PS[PublicSiteController]
            CA[Controllers do painel - Admin]
            CC[Controllers do cliente - Client]
            CI[Controllers do instalador - Installer]
        end
        POL[Policies<br/>ServiceRequestPolicy · VisitPolicy · UserPolicy]
        subgraph S[Services - regras de negócio]
            WF[ServiceRequestWorkflow]
            VS[VisitScheduler]
            VA[VisitAvailability]
            WC[WorkCalendar]
            AC[ServiceAreaChecker]
            TE[TravelEstimate · RoutingProvider]
        end
        M[Models Eloquent + BelongsToBusiness<br/>Enums de estado]
        V[Views Blade + Tailwind + Alpine.js]
        J[Tarefas agendadas<br/>photos:prune · locations:geocode]
    end

    DB[(PostgreSQL / SQLite)]
    EXT[[OpenRouteService · Nominatim · ViaCEP · IBGE]]

    Clientes -->|HTTP| MW --> C
    C --> POL
    C --> S
    S --> M --> DB
    C --> V -->|HTML| Clientes
    TE --> EXT
    J --> M
```

## 6. Diagrama de implantação

```mermaid
flowchart LR
    U[Navegador<br/>celular ou computador]
    subgraph CF[Cloudflare - grátis]
        W[Worker da empresa<br/>dletrica.noprumo.workers.dev<br/>worker/src/index.js]
        K[Worker despertador<br/>cron */5 min · keepalive.js]
    end
    subgraph R[Render - plano grátis, região Virgínia]
        D[Contêiner Docker<br/>Apache + PHP 8.4 + Laravel<br/>docker/start.sh: schema:guard → migrate → schedule:work]
    end
    subgraph N[Neon - grátis, região Virgínia]
        P[(PostgreSQL<br/>dados + arquivos em stored_files)]
    end
    ORS[[OpenRouteService API]]

    U -->|HTTPS| W
    W -->|HTTPS + X-Proxy-Secret,<br/>X-Business-Slug, X-Business-Host| D
    K -->|GET /up| D
    D -->|SQL / TLS| P
    D -->|HTTPS| ORS
```

Desenvolvimento local: `php artisan serve` nas portas 8000 (painel) e 8001 (site e app), SQLite em
`database/database.sqlite` e Vite para os assets.
