# Modelagem do Domínio

Sistema de gestão de serviços de uma empresa de instalação e manutenção de energia solar. Este documento descreve
o sistema **como implementado**; os diagramas estão em [`DIAGRAMAS.md`](DIAGRAMAS.md) e as regras detalhadas em
[`../BUSINESS_RULES.md`](../BUSINESS_RULES.md).

## 1. Problema
Uma empresa de energia solar atende clientes em endereços diferentes, com serviços que duram de algumas horas a
vários dias (vistoria, instalação de painéis, manutenção). Sem um sistema, os pedidos chegam por telefone e mensagens,
a distribuição entre instaladores é feita "de cabeça", o cliente não sabe em que pé está o serviço e as evidências do
trabalho (fotos, observações) ficam espalhadas no celular de cada instalador. Isso gera conflitos de agenda,
retrabalho de comunicação e pouca rastreabilidade.

## 2. Objetivos
**Geral:** oferecer à empresa um site institucional e um sistema de gestão que organize o ciclo de um serviço, da
solicitação do cliente à conclusão conferida, com acompanhamento pelo cliente.

**Específicos:**
1. Apresentar a empresa na internet (serviços, área de atendimento, contato e acesso aos ambientes).
2. Permitir que o cliente solicite uma visita técnica pelo celular e acompanhe a situação até a conclusão.
3. Permitir que a empresa analise as solicitações e decida qual instalador atende.
4. Permitir que o instalador escolha os serviços, marque o dia e registre a execução, com fotos e anotações.
5. Evitar conflitos de agenda dos instaladores, inclusive com acessos simultâneos.
6. Manter o histórico de cada solicitação (quem fez o quê e quando).
7. Ajudar o instalador a estimar o custo de deslocamento até o local.

## 3. Escopo funcional

| Dentro do escopo | Fora do escopo (limites) |
|---|---|
| Site institucional | Orçamento, proposta comercial, contrato |
| Cadastro de serviços, área de atendimento, dias de trabalho, identidade visual | Pagamento, faturamento, comissões |
| Solicitação de visita pelo cliente, com preferência de dia/período | Dimensionamento do sistema fotovoltaico |
| Análise (aceitar, recusar, cancelar) e liberação para um instalador | Estoque de equipamentos |
| Agenda por dias com controle de conflito | Agenda por horário |
| Execução da visita (saída, chegada, conclusão, ausência) | Notificações por SMS, WhatsApp ou e-mail ao cliente |
| Anotações internas e atualizações com fotos para o cliente | Chat em tempo real |
| Conclusão conferida pelo administrador | Várias empresas por instalação (o sistema atende uma) |
| Histórico de eventos | Aplicativo nativo (o app é web, responsivo) |
| Cadastro de instaladores (pedido + aprovação) e código de indicação | |
| Estimativa de deslocamento (distância e combustível) | |

## 4. Atores

| Ator | Papel no sistema (`users.role`) | Responsabilidades |
|---|---|---|
| Visitante | — | Consulta o site; acessa o app ou o painel. |
| Cliente | `customer` | Entra com telefone + PIN; solicita visitas; acompanha e cancela as suas solicitações; mantém o perfil. |
| Instalador | `professional` | Pede para assumir serviços; marca e muda o dia; executa as visitas; publica atualizações e anotações; estima o deslocamento. |
| Candidato a instalador | — | Envia pedido de cadastro (vira instalador só com aprovação). |
| Administrador | `admin` | Analisa e libera solicitações; confirma conclusões; cancela visitas; cadastra serviços, instaladores, área, dias de trabalho, regras e identidade; redefine PIN de clientes. |
| Provedor de rotas (sistema externo) | — | Calcula a distância de carro (OpenRouteService). |

## 5. Entidades principais

| Entidade (tabela) | Responsabilidade |
|---|---|
| **Empresa** (`businesses`) | Identidade, contato e endereço da empresa atendida. |
| **Usuário** (`users`) | Pessoa que acessa o sistema, com papel admin, instalador ou cliente. |
| **Serviço** (`services`) | O que a empresa oferece, com duração em dias de trabalho. |
| **Área de atendimento** (`service_areas`) | Municípios/estados atendidos. |
| **Solicitação** (`service_requests`) | Pedido de um cliente para um serviço num endereço; passa por análise e conclusão. |
| **Local** (`service_locations`) | Cópia do endereço da solicitação (histórico estável). |
| **Pedido de atribuição** (`service_request_interests`) | Interesse de um instalador em assumir uma solicitação. |
| **Visita** (`visits`) | Compromisso de um instalador com datas; execução ou vistoria. |
| **Mensagem** (`service_request_messages`) | Anotação interna ou atualização para o cliente. |
| **Foto** (`service_request_attachments`) | Imagem anexada a uma atualização. |
| **Evento** (`service_request_events`) | Registro do histórico da solicitação. |
| **Pedido de cadastro** (`professional_applications`) | Candidatura de instalador, até a aprovação. |
| **Configuração** (`settings`) | Dias de trabalho e regras de preferência do cliente. |

### Relacionamentos (cardinalidades)
- Empresa 1—N Usuário, Serviço, Área, Solicitação, Visita, Configuração (via `business_id`).
- Cliente (Usuário) 1—N Solicitação. Serviço 1—N Solicitação. Local 1—1 Solicitação.
- Solicitação 1—N Visita; Instalador (Usuário) 1—N Visita.
- Solicitação 1—N Pedido de atribuição; Instalador 1—N Pedido de atribuição (único por par).
- Solicitação 1—N Mensagem; Mensagem 1—N Foto; Usuário 1—N Mensagem (autor).
- Solicitação 1—N Evento; Visita 0..1—N Evento; Usuário 0..1—N Evento (ator).
- Pedido de cadastro N—1 Usuário (indicação, decisão e conta criada).

### Estados
- **Solicitação:** `pending → accepted → scheduled → completed`, com `rejected` (só de pendente) e `cancelled` (até a
  conclusão); `scheduled → accepted` quando a visita é cancelada sem outra ativa.
- **Visita:** `scheduled → in_progress → completed`, com `cancelled` e `no_show`.
- **Situação vista pelo cliente** (calculada): Solicitado, Agendado, A caminho, Em andamento, Concluído, Cancelado.

## 6. Regras de negócio (resumo)
| Código | Regra |
|---|---|
| RN-01 | Solicitação não reserva agenda; preferência de data é só sugestão. |
| RN-02 | Só endereços dentro da área de atendimento (sem área: atende tudo). |
| RN-05 | Transições de estado validadas no servidor. |
| RN-06 | Cancelamento até a conclusão, sem visita em andamento. |
| RN-08/09 | Instalador pede, admin libera, o liberado marca o dia. |
| RN-10 | Agenda por dias de trabalho; serviço de N dias ou menos de 1 dia. |
| RN-11/12 | Sem sobreposição de serviços de dia inteiro do mesmo instalador; um instalador por solicitação. |
| RN-16 | Conclusão em duas etapas: instalador sinaliza, admin confirma. |
| RN-18 | Anotações internas nunca chegam ao cliente. |
| RN-19 | Fotos apagadas 5 dias após a conclusão. |
| RN-20 | Cliente entra com telefone + PIN, com bloqueio por tentativas. |
| RN-23 | O sistema só acessa os dados da empresa configurada. |

Lista completa e onde cada regra está no código: [`../BUSINESS_RULES.md`](../BUSINESS_RULES.md).

## 7. Perguntas da banca — onde está a resposta

| Pergunta | Resposta curta | Detalhes |
|---|---|---|
| Qual problema o sistema resolve? | Organiza o ciclo do serviço solar e dá visibilidade ao cliente (seção 1). | Esta página |
| Quem são os usuários? | Cliente, instalador e administrador, além do visitante do site (seção 4). | Casos de uso em `DIAGRAMAS.md` §1 |
| Quais os principais casos de uso? | Solicitar visita, liberar, marcar dia, executar, confirmar conclusão, acompanhar. | `DIAGRAMAS.md` §1 |
| Como os dados são organizados? | Banco relacional; a solicitação é o centro, com local, visitas, mensagens e eventos. | `DIAGRAMAS.md` §2–3, `DATABASE.md` |
| Como funciona o fluxo de um serviço? | Solicitação → interesse → liberação → dia marcado → execução → confirmação. | `DIAGRAMAS.md` §4, `ARCHITECTURE.md` |
| Como são controladas as permissões? | Middleware por ambiente (papel) + policies por registro + filtro pela empresa. | `ARCHITECTURE.md` (Usuários, papéis e permissões) |
| Como as partes se comunicam? | Navegador ↔ servidor (Blade, formulários, JSON pontual); servidor ↔ APIs externas; tarefas agendadas. | `DIAGRAMAS.md` §5, `ARCHITECTURE.md` |
| Como é publicado e executado? | Docker no Render, PostgreSQL no Neon, Worker da Cloudflare na frente. | `DIAGRAMAS.md` §6, `PUBLICACAO.md` |
| Quais decisões e por quê? | Monólito especializado, empresa única, agenda por dias, conflito garantido no banco, PIN sem SMS, infraestrutura gratuita. | `DECISIONS.md` |
