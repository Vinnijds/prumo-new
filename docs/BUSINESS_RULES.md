# Regras de Negócio

Regras efetivamente implementadas (com o lugar do código onde estão). Códigos RN-xx são usados na modelagem
([`tcc/MODELAGEM.md`](tcc/MODELAGEM.md)).

## Solicitação de serviço
- **RN-01 — Solicitação não reserva agenda.** Ao ser enviada fica `pending`, sem data nem instalador
  (`ServiceRequestWorkflow::submit`). A preferência de dia ou período do cliente é só uma sugestão.
- **RN-02 — Área de atendimento.** Só são aceitas solicitações em município ou estado cadastrado na área de
  atendimento; sem área cadastrada, atende qualquer endereço (`ServiceAreaChecker`). Cadastrar o estado inteiro
  remove os municípios avulsos dele.
- **RN-03 — Endereço é uma cópia.** O endereço da solicitação fica em `service_locations`; mudar o cadastro do
  cliente não altera solicitações já feitas.
- **RN-04 — Preferência de data.** O cliente vê os dias livres dos próximos `customer_booking_days` dias
  (Configurações, 1–180, padrão 30). Dia livre = dia de trabalho em que ao menos um instalador ativo fica desocupado
  durante todo o serviço (`VisitAvailability::forCustomer`). Se a empresa permitir (`customer_date_range`), pode
  indicar um período ("qualquer dia entre"), aceito só se houver ao menos um dia livre nele. A preferência é
  conferida de novo no envio. A resposta mostra só datas, nunca visitas de outros clientes.
- **RN-05 — Transições da solicitação** (validadas no servidor, `ServiceRequestStatus::canTransitionTo`):

| De | Para |
|---|---|
| `pending` (pendente) | `accepted`, `rejected`, `cancelled` |
| `accepted` (aceita) | `scheduled`, `completed`, `cancelled` |
| `scheduled` (agendada) | `accepted` (sem visita ativa), `completed`, `cancelled` |
| `completed`, `rejected`, `cancelled` | — (encerradas) |

- **RN-06 — Cancelamento.** Empresa ou cliente cancelam até a conclusão, desde que nenhuma visita esteja em andamento;
  as visitas não iniciadas são canceladas junto (`ServiceRequestWorkflow::cancel`, `ServiceRequest::cancellableByCustomer`).
- **RN-07 — Histórico.** Toda mudança gera um evento em `service_request_events` (quem, quando, o quê, observação).

## Atribuição e agenda
- **RN-08 — O instalador pede, o admin libera.** O instalador ativo vê solicitações sem instalador (sem dados do
  cliente) e pede para assumir (`service_request_interests`). O admin libera para um dos que pediram: a solicitação é
  aceita se ainda pendente e os outros pedidos ficam recusados (`VisitScheduler::release`). A liberação pode ser
  retirada enquanto não houver visita ativa; os outros pedidos voltam a aguardar.
- **RN-09 — Quem marca o dia é o instalador liberado**, entre os dias de trabalho, de hoje em diante
  (`VisitScheduler::schedule`). O admin não marca nem muda o dia.
- **RN-10 — Agenda por dias.** Serviço dura N dias de trabalho ou "menos de 1 dia"; os dias contam a partir do início
  pulando as folgas (`WorkCalendar`). Os dias de trabalho são configurados na tela Expediente (`workdays`).
- **RN-11 — Sem sobreposição.** Dois serviços de um dia ou mais do mesmo instalador nunca se sobrepõem (trava de
  agenda + checagem na transação + restrição `visits_no_overlap` no PostgreSQL). Serviço de menos de um dia pode
  dividir a data com outro: a operação segue com aviso.
- **RN-12 — Um instalador por vez.** Uma solicitação nunca tem visitas ativas de dois instaladores ao mesmo tempo.
- **RN-13 — Mudança de dia e previsão.** O instalador pode mudar o dia enquanto a visita não começou e ajustar a
  previsão de término do próprio serviço (vale na hora; só bloqueia se invadir outro serviço de dia inteiro dele).
- **RN-14 — Várias visitas por solicitação**, de execução (`service`) ou vistoria (`inspection`).

## Execução e conclusão
- **RN-15 — Transições da visita** (`VisitStatus::canTransitionTo`): `scheduled → in_progress | cancelled | no_show`;
  `in_progress → completed | cancelled`. Iniciar = "saiu para o local"; a chegada é registrada à parte (`arrived_at`).
- **RN-16 — Conclusão em duas etapas.** Concluir a visita de execução só sinaliza o fim; a solicitação continua como
  estava até o admin conferir fotos e anotações e confirmar. Vistoria concluída, visita cancelada ou cliente ausente,
  sem outra visita ativa, voltam a solicitação para "aceita" (a agendar).
- **RN-17 — Situação vista pelo cliente** (`ServiceRequest::customerStatus`, calculada, sem estado extra no banco):
  Solicitado → Agendado → A caminho → Em andamento → Concluído (só após a confirmação do admin); Cancelado (cancelada
  ou recusada). O evento "visita concluída" fica escondido do cliente até a confirmação.

## Comunicação e fotos
- **RN-18 — Mensagens só acrescentadas.** `internal`: anotações entre a empresa e os instaladores envolvidos (o
  cliente nunca vê). `customer`: atualizações que o cliente vê no app. Escrevem: admin e instalador ativo com alguma
  visita na solicitação (`ServiceRequestPolicy::collaborate`).
- **RN-19 — Fotos.** Atualizações para o cliente podem levar até 5 fotos (8 MB cada), entregues só por rota que confere
  a permissão. São apagadas 5 dias depois de a solicitação ser concluída (`photos:prune`); o texto fica.

## Equipe e acesso
- **RN-20 — Cliente entra com telefone + PIN** (4 a 6 números, criado no primeiro acesso; 5 erros bloqueiam por 15 min;
  PINs óbvios recusados). O admin pode redefinir o PIN.
- **RN-21 — Cadastro de instalador.** Pelo app o candidato faz um pedido (não é conta); só vira usuário quando o admin
  aprova. Recusado pode pedir de novo. Pedidos indicados por código de admin/instalador ativo aparecem primeiro.
- **RN-22 — Instalador inativo** deixa de pedir e receber serviços novos; visitas já marcadas são mantidas.
- **RN-23 — Só a empresa do sistema.** Contas e dados de outras empresas existentes no banco não são acessíveis
  (`BelongsToBusiness`, `ResolveCompany`).

## Deslocamento do instalador
- **RN-24 — Estimativa de custo.** Distância de carro pelo provedor de rotas; litros = km ÷ consumo (km/L);
  custo = litros × preço do litro (dados do perfil do instalador). Ida e volta são calculadas separadamente. A partida é
  a localização do aparelho ou um ponto no mapa; sem isso, o endereço do instalador ou da empresa. Ver [`ROTAS.md`](ROTAS.md).

## O que o sistema não faz (limites)
- Não registra orçamento, pagamento, contrato, estoque de equipamentos nem dimensionamento do sistema fotovoltaico.
  O campo `price` do serviço é apenas informativo no cadastro.
- Não envia SMS, WhatsApp ou e-mail aos clientes; as atualizações aparecem no app (sem tempo real).
- Não tem agenda por horário: só dias.
