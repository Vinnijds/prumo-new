# Sistema de Gestão de Serviços de Energia Solar ☀️

Site institucional e sistema de gestão de uma empresa de instalação e prestação de serviços de energia solar,
desenvolvido com **Laravel 12**. Reúne a presença da empresa na internet e o ciclo operacional de um serviço:
o cliente solicita uma visita técnica pelo app, a empresa analisa, um instalador assume e marca o dia, executa,
registra fotos e anotações, e o cliente acompanha cada etapa até a conclusão.

> Projeto de TCC. A modelagem do domínio e os diagramas estão em [`docs/tcc/`](docs/tcc/MODELAGEM.md).

## O que o sistema faz

| Quem | Onde | O quê |
|---|---|---|
| Visitante | `/` (site) | Conhece a empresa: serviços oferecidos, área de atendimento, contato e acesso aos ambientes. |
| Cliente | `/app` (celular) | Entra com telefone + PIN, solicita visita técnica (serviço, endereço, dias de preferência) e acompanha a situação, a próxima visita, o responsável e as atualizações com fotos. |
| Instalador | `/app/visitas` e `/app/profissional` (celular) | Pede para assumir serviços sem instalador, marca o dia quando liberado, informa saída/chegada, conclui, registra fotos e anotações e estima o custo de deslocamento. |
| Administrador | `/admin` (computador) | Analisa solicitações, libera para um instalador, confere e confirma a conclusão, acompanha a agenda e o calendário do mês, cadastra serviços, instaladores, área de atendimento, dias de trabalho, regras e identidade visual. |

## Stack
- **Backend:** PHP 8.2+, Laravel 12 (monólito MVC com Services, Policies e Form Requests).
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Vite; mapa com Leaflet + OpenStreetMap.
- **Banco:** SQLite (desenvolvimento e testes) e PostgreSQL (produção, Neon).
- **Publicação:** Docker no Render + Cloudflare Worker na frente (ver [`docs/PUBLICACAO.md`](docs/PUBLICACAO.md)).

## Instalação

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed                         # empresa de exemplo "Sol Nobre Energia"
php artisan db:seed --class=ShowcaseSeeder  # opcional: solicitações e visitas em todas as situações
```

Sem os dados de exemplo, crie a empresa e o administrador:

```bash
php artisan company:create "Nome da Empresa" admin@empresa.com
```

O sistema atende **uma empresa**. Com mais de uma no banco, informe qual em `COMPANY_SLUG` (ver [`docs/DATABASE.md`](docs/DATABASE.md)).

## Execução local
Dois servidores (o painel e o site/app usam portas diferentes, cada um com a própria sessão) e o Vite:

```bash
php artisan serve --port=8000   # painel do administrador
php artisan serve --port=8001   # site institucional e app (cliente e instalador)
npm run dev
```

No Windows, `serve.bat` abre os três.

### Acessos de exemplo (após `db:seed`, senha `password`)

| Perfil | Acesso |
|---|---|
| Administrador | `admin@solnobre.com` em http://localhost:8000/login |
| Instaladores | `carlos@solnobre.com`, `marina@solnobre.com` em http://localhost:8001/app/login/profissional |
| Cliente | telefone `(11) 99999-0002` em http://localhost:8001/app/login (cria o PIN no primeiro acesso) |

## Testes

```bash
php artisan test
```

Suíte com testes de funcionalidade e unidade (SQLite em memória), cobrindo o fluxo da solicitação, a agenda por dias,
as permissões, o isolamento dos dados da empresa e a varredura de todas as telas.

## Documentação

| Documento | Conteúdo |
|---|---|
| [`docs/tcc/MODELAGEM.md`](docs/tcc/MODELAGEM.md) | Problema, objetivos, escopo, atores, entidades, regras e limites (para a banca). |
| [`docs/tcc/DIAGRAMAS.md`](docs/tcc/DIAGRAMAS.md) | Casos de uso, DER, classes, sequências, arquitetura e implantação (Mermaid). |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Organização do código, camadas, permissões e funcionamento de cada parte. |
| [`docs/BUSINESS_RULES.md`](docs/BUSINESS_RULES.md) | Regras de negócio implementadas. |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Tabelas, relacionamentos, dados legados e migrações. |
| [`docs/DECISIONS.md`](docs/DECISIONS.md) | Decisões arquiteturais e por quê. |
| [`docs/ROUTES.md`](docs/ROUTES.md) | Rotas por ambiente. |
| [`docs/PUBLICACAO.md`](docs/PUBLICACAO.md) | Como o sistema é publicado e executado. |
| [`docs/ROTAS.md`](docs/ROTAS.md) | Estimativa de deslocamento (provedor de rotas). |
| [`docs/DESIGN_SYSTEM.md`](docs/DESIGN_SYSTEM.md), [`docs/DEVELOPMENT_RULES.md`](docs/DEVELOPMENT_RULES.md) | Padrões visuais e de desenvolvimento. |
| [`docs/REMODELAGEM.md`](docs/REMODELAGEM.md) | Relatório da remodelagem (de plataforma multissegmento para sistema solar). |
