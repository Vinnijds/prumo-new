# Publicação e execução

> O banco de produção já foi limpo (só a `dletrica`). Antes de publicar, veja "Ao publicar esta versão" em
> [`DATABASE.md`](DATABASE.md#ao-publicar-esta-versão).

## Como funciona online

| O quê | Endereço |
|---|---|
| Site da empresa | `https://dletrica.noprumo.workers.dev` |
| App do cliente e do instalador | `https://dletrica.noprumo.workers.dev/app/login` |
| Painel do administrador | `https://dletrica.noprumo.workers.dev/login` |

```
visitante ──► Worker da empresa (Cloudflare) ──► sistema no Render (Docker) ──► PostgreSQL no Neon
               envia a senha do proxy e o           recusa quem chega sem a senha
               identificador da empresa
```

- **Render** roda o Laravel a partir do `Dockerfile` (Apache + PHP). No plano grátis ele "dorme" após 15 min sem uso;
  o Worker `despertador` acessa `/up` a cada 5 minutos para mantê-lo acordado (sem tocar no banco).
  Se ainda assim estiver dormindo, o Worker mostra "Estamos abrindo o sistema…" e recarrega.
- **Neon** guarda os dados, inclusive logotipos e fotos (o disco do Render é apagado a cada reinício).
- **Worker** (`worker/src/index.js`) repassa as visitas com `X-Proxy-Secret`, `X-Business-Slug` e `X-Business-Host`.
  O sistema (`TrustWorkerProxy`) recusa requisições sem a senha e responde 404 a Workers de outra empresa.
- Ao iniciar (`docker/start.sh`): `schema:guard` → `migrate --force` → caches → agendador (`schedule:work`) em segundo
  plano → Apache. Se uma migração falhar, o contêiner não sobe e o Render mantém a versão anterior.
- Localmente nada disso é usado: portas 8000 (painel) e 8001 (site e app).

## Variáveis de ambiente (Render)
`render.yaml` lista todas. As secretas (`APP_KEY`, `DB_URL`, `PROXY_SECRET`) e `COMPANY_SLUG` são preenchidas no painel
do Render (`sync: false`); os valores ficam em `.env.production`, fora do GitHub.

| Variável | Uso |
|---|---|
| `COMPANY_SLUG` | Empresa atendida (`dletrica`). Obrigatória enquanto o banco guardar outras empresas. |
| `PORTAL_MODE=path` | Painel e app separados pelo caminho (não pela porta). |
| `PROXY_SECRET` | Senha combinada com o Worker. |
| `PUBLIC_DISK_DRIVER=database` | Arquivos guardados no banco. |
| `OTP_ENABLED=false` | Clientes entram com telefone + PIN (não há provedor de SMS). |
| `ORS_API_KEY` | Chave do OpenRouteService (estimativa de deslocamento; ver `ROTAS.md`). |

## Atualizar a versão online (quando decidido)
1. Conferir os passos de banco em `DATABASE.md` (backup, dados antigos, `COMPANY_SLUG`).
2. `git push` e, no painel do Render, *Manual Deploy → Deploy latest commit* (`autoDeploy` está desligado).
   As migrações rodam sozinhas ao iniciar.
3. Worker: `cd worker && npx wrangler deploy --env dletrica` (só se o código do Worker mudar).

## Primeira instalação num banco novo
1. Criar o banco PostgreSQL e preencher `DB_URL`.
2. `php artisan migrate --env=production --force`
3. `php artisan company:create "Nome" admin@empresa.com --slug=dletrica --env=production`
4. Publicar no Render (Blueprint lendo `render.yaml`) e o Worker (`npx wrangler secret put PROXY_SECRET --env dletrica`
   e `npx wrangler deploy --env dletrica`).

## Ambiente de testes (`solnobre`)
Empresa de exemplo "Sol Nobre Energia", com solicitações e visitas em todas as situações, **isolada do cliente**:
banco próprio e serviço próprio.

| Parte | Onde |
|---|---|
| Banco | `solnobre_teste`, no mesmo projeto do Neon (URL em `.env.production`, `DB_URL_SOLNOBRE_TESTE`) |
| Serviço | `https://prumo-aj86.onrender.com`, Web Service do mesmo repositório num **workspace separado** do Render |
| Despertador | Worker `despertador-solnobre` (`[env.despertador-solnobre]`), a cada 5 minutos |
| Endereço | `https://solnobre.noprumo.workers.dev` (Worker `[env.solnobre]` em `worker/wrangler.toml`) |

**Por que outro workspace:** cada workspace do Render tem as próprias 750 horas grátis por mês; ao esgotá-las,
o Render suspende todos os serviços grátis daquele workspace até o mês seguinte. A Dlétrica acordada o mês inteiro
já usa ~720–744 h, então o ambiente de testes no mesmo workspace poderia derrubar o site do cliente.

Criar o serviço no Render (no workspace de testes: New → Web Service, mesmo repositório, branch `main`, Runtime
Docker, plano Free, **região Virginia**, a mesma do banco no Neon; em outra região cada consulta ao banco fica mais
lenta e as páginas passam de ~2 s) com as mesmas variáveis do serviço da Dlétrica, trocando só:
- `DB_URL` = valor de `DB_URL_SOLNOBRE_TESTE`;
- `COMPANY_SLUG` = `solnobre`;
- `APP_KEY` = uma chave nova (`php artisan key:generate --show`);
- `PROXY_SECRET` = pode ser o mesmo da Dlétrica (ou um novo; o do Worker precisa ser igual ao do serviço).

Depois publicar o Worker: `cd worker`, `npx wrangler secret put PROXY_SECRET --env solnobre` e
`npx wrangler deploy --env solnobre` (e `npx wrangler deploy --env despertador-solnobre`). Se o endereço do serviço
mudar, ajuste o `ORIGIN` de `[env.solnobre]` e de `[env.despertador-solnobre]` e publique os dois de novo.

Acessos (senha `password`): admin `admin@solnobre.com`; instaladores `carlos@solnobre.com` e `marina@solnobre.com`;
cliente pelo telefone `(11) 99999-0002`. **São senhas conhecidas:** use só dados fictícios nesse ambiente.

Recriar os exemplos (datas relativas a hoje): com `DB_URL` apontando para `solnobre_teste` e `APP_ENV=local`,
`php artisan db:seed --class=ShowcaseSeeder --force` (apaga os exemplos anteriores e recria).

Com o despertador próprio, o serviço de testes fica acordado e gasta só as horas do workspace dele.

## Worker antigo
O Worker `cortexa` (barbearia), da época da plataforma, saiu de `worker/wrangler.toml`. Se ainda estiver publicado,
responde 404 com esta versão; apague-o pelo painel da Cloudflare quando decidir (não é automático).

## Voltar atrás
- Código: publicar no Render o commit anterior.
- Banco: a migração da remodelagem só roda se não houver barbearia; com backup feito antes (passo 1 de `DATABASE.md`),
  restaurar o branch/backup do Neon.
