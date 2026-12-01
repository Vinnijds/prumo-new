# Banco de Dados

SQLite no desenvolvimento e nos testes; PostgreSQL em produção (Neon). O DER está em
[`tcc/DIAGRAMAS.md`](tcc/DIAGRAMAS.md#2-diagrama-entidade-relacionamento-der).

## Tabelas

### Empresa e pessoas
- **businesses** — a empresa: `name`, `slug` (identificador, único; usado em `COMPANY_SLUG` e no Worker),
  `logo_path`, `brand_color`, contato (`phone`, `email`), endereço (`address` em uma linha + `postal_code`, `street`,
  `address_number`, `complement`, `district`, `city`, `state`, `latitude`, `longitude`), `owner_id` (admin responsável).
- **users** — admin, instalador (`professional`) e cliente: `business_id`, `role`, `status` (`active`|`inactive`),
  `name`, `email`, `password` (senha da equipe ou hash do PIN do cliente), `pin_set_at`, `phone`, `avatar`, `job_title`,
  endereço cadastral e ponto no mapa, veículo (`vehicle_km_per_liter`, `fuel_price_per_liter`), `travel_display`,
  `referral_code`, `dark_mode`, `deleted_at` (soft delete).
  Índices únicos parciais: e-mail da equipe (global); e-mail e telefone do cliente por empresa. Contas excluídas não contam.
- **professional_applications** — pedido de cadastro de instalador (não é conta): dados, `status`
  (`pending`|`approved`|`rejected`), `referred_by`, `decided_by`, `user_id` (conta criada na aprovação).

### Catálogo e configuração
- **services** — `name`, `description`, `price`, `duration_days` (vazio = menos de 1 dia), `icon` (símbolo no
  calendário), `active`, `deleted_at`.
- **service_areas** — área de atendimento: `state` e `city` (nula = estado inteiro), `city_key` normalizada; única por empresa.
- **settings** — `(business_id, key)` único: `workdays` (dias de trabalho, ex: `1,2,3,4,5,6`), `customer_booking_days`,
  `customer_date_range`. Ausente = valor padrão do código.

### Operação
- **service_requests** — solicitação: `customer_id`, `service_id`, `service_location_id`, `status`
  (`pending`|`accepted`|`scheduled`|`completed`|`rejected`|`cancelled`), `description`, `contact_name`, `contact_phone`,
  preferência (`preferred_from`, `preferred_until`; `preferred_starts_at` só nos registros antigos), `rejection_reason`,
  `cancellation_reason`, `decided_at`, `closed_at`.
- **service_locations** — cópia do endereço da solicitação (CEP, rua, número, complemento, bairro, cidade, UF,
  referência, ponto no mapa e controle da busca da posição: `geocode_tried_at`, `geocode_not_found`).
- **service_request_interests** — pedido do instalador para assumir: `professional_id`, `status`
  (`pending`|`assigned`|`declined`); único por (solicitação, instalador).
- **visits** — `service_request_id`, `professional_id`, `kind` (`service`|`inspection`), `starts_at`, `ends_at`,
  `work_days`, `shares_day`, `status` (`scheduled`|`in_progress`|`completed`|`cancelled`|`no_show`), `notes`,
  `cancellation_reason`, `started_at`, `arrived_at`, `finished_at`.
  PostgreSQL: restrição `visits_no_overlap` (EXCLUDE com btree_gist) — duas visitas ativas de dia inteiro do mesmo
  instalador não se sobrepõem.
- **service_request_events** — histórico: `type`, `actor_id`, `visit_id`, `details` (JSON), `note`, `created_at`.
- **service_request_messages** — `visibility` (`internal`|`customer`), `body`, `author_id`; só acrescentadas.
- **service_request_attachments** — fotos de uma mensagem: `path`, `original_name`, `mime_type`, `size`.

### Infraestrutura
- **stored_files** — arquivos guardados no banco em produção (logotipos e fotos), pois o disco do servidor é efêmero.
- **verification_codes** — códigos da verificação por telefone (só o hash; recurso desligado).
- `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` — padrão Laravel.

Todas as tabelas de operação têm `business_id` (FK com cascade) e são filtradas pela empresa do sistema (ver abaixo).

## Por que `business_id` continua
O projeto foi, por um tempo, uma plataforma para várias empresas, e o banco de produção era compartilhado
(`dletrica`, a empresa solar de testes `solnobre` e a barbearia `cortexa`). Em 07/11/2026 o banco de produção foi
limpo e hoje guarda **só a `dletrica`** (ver "Limpeza do banco de produção"). A coluna `business_id` continua porque:
- o trait `BelongsToBusiness` filtra tudo pela empresa do sistema (`App\Support\Company`) e falha fechado sem ela;
- com mais de uma empresa no banco (ex.: um banco de desenvolvimento antigo), `COMPANY_SLUG` escolhe qual vale;
- removê-la agora é uma migração própria, a decidir: com uma empresa só, ela já não isola nada, mas também não atrapalha.

## Migrações
As migrações já aplicadas em produção **não foram alteradas** (são o histórico do banco). A remodelagem acrescenta:

### `2026_11_07_000100_remove_barbershop_schema`
- Apaga as tabelas que existiam só para a barbearia: `appointments`, `attendances`, `commissions`, `cash_registers`,
  `cash_movements`, `barber_weekly_blocks`, `blocked_times`, `barber_service_commissions`, `business_hours`,
  `business_hour_templates`; as colunas `users.commission_type`, `users.commission_value`,
  `services.duration_minutes` (a agenda por dias não a usa desde `2026_10_25_000600`) e `businesses.type`.
- **Proteção:** se existir qualquer empresa do tipo barbearia, a migração **para sem alterar nada**. Em produção
  (`docker/start.sh` com `set -e`) isso impede a nova versão de subir e o Render mantém a anterior no ar.
- Nenhum dado de energia solar é tocado. `business_hours` não é mais necessária: as empresas solares têm `workdays`
  desde a migração `2026_10_25_000600`.
- `down()` recria a estrutura (vazia).

### Limpeza do banco de produção (feita em 07/11/2026)
Por decisão do responsável ("garantir só os dados da `dletrica`; o resto pode ser refeito"), o banco `cortenobre_v2`
no Neon ficou só com a `dletrica`:
1. Backup completo (todas as tabelas, colunas, restrições e índices, em JSON) antes de qualquer alteração:
   `Desktop/backup-neon/cortenobre_v2-2026-11-07.json` e `...-antes-da-limpeza.json` (fora do repositório).
2. Conferido que nenhum dado da `dletrica` apontava para usuários das outras empresas.
3. Numa única transação: apagadas as empresas `cortexa` e `solnobre` com todos os dados delas (35 usuários,
   10 serviços, 16 solicitações, 10 visitas, 12 agendamentos, 7 arquivos…), filhos antes dos pais.
4. Impressão digital (contagem + md5 de todas as linhas) de cada tabela da `dletrica` comparada antes e depois:
   idêntica em todas as 24 verificações; só então COMMIT. Contagens finais da `dletrica`: 11 usuários, 14 serviços,
   5 solicitações, 6 visitas, 41 eventos, 4 mensagens, 1 foto, 1 área, 3 configurações (com `workdays`), 3 arquivos.

### Ao publicar esta versão
- As migrações rodam sozinhas ao iniciar; a proteção da migração acima passa (não há mais barbearia).
- `COMPANY_SLUG=dletrica` no Render é recomendado (com uma empresa só, o sistema já a encontra sem ele).
- A migração ainda não foi executada em PostgreSQL; o primeiro deploy é a primeira execução. Se falhar, o contêiner
  não sobe e o Render mantém a versão anterior no ar (o banco não fica pela metade: o PostgreSQL desfaz a migração
  que falhou).

### Colunas legadas mantidas (dados solares antigos)
- `visits.work_minutes` (horas previstas, antes da agenda por dias) e `service_requests.preferred_starts_at`
  (horário preferido, antes da preferência por dias): não são mais gravadas; ficam para não perder o histórico.

## Desenvolvimento
- `php artisan migrate:fresh --seed` recria o banco local com a empresa de exemplo. **Atenção:** apaga o banco local.
- Um banco local antigo com a barbearia cai na proteção da migração acima; use um arquivo SQLite novo
  (`DB_DATABASE`) ou remova os dados da barbearia antes.
