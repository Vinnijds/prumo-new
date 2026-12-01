# Rotas do Sistema

Lista completa: `php artisan route:list --except-vendor`. Localmente o painel roda na porta 8000 e o site/app na 8001;
online tudo fica no endereço da empresa (ver PUBLICACAO.md), separado pelo caminho.

## Site e acesso
- `/` — site institucional (serviços, área de atendimento, contato e acessos). Na porta do painel, leva ao login.
- `/login`, `/logout`, `/forgot-password`, `/reset-password` — acesso do administrador (cadastro público desativado).
- `/profile` — conta do administrador. `/arquivos/{caminho}` — logotipos e fotos guardados no banco (online).

## Painel (`/admin`, administrador)
- `/dashboard` — início: solicitações aguardando análise e a agendar, visitas da semana e do mês, visitas de hoje e solicitações mais antigas aguardando.
- `/admin/visao-geral` — calendário do mês com os serviços feitos e agendados.
- `/admin/solicitacoes` e `/admin/solicitacoes/{id}` — análise: aceitar, recusar, cancelar, confirmar conclusão,
  liberar para um instalador que pediu (`/liberar/{pedido}`) e retirar a liberação; mensagens (`/mensagens`) e fotos
  (`/admin/anexos/{id}`).
- `/admin/visitas` — agenda de visitas; cancelar e registrar a situação.
- `/admin/services`, `/admin/profissionais` (com os pedidos de cadastro: `/admin/cadastros-profissionais/{id}/aprovar|recusar`),
  `/admin/clientes` (redefinir PIN), `/admin/area-de-atendimento`.
- Configurações: `/admin/configuracoes` (contato, endereço e regras do cliente), `/admin/expediente` (dias de trabalho),
  `/admin/personalizacao` (nome, logotipo, cor). Outros: `/admin/indicacao`, `/admin/modo-escuro`, `/admin/endereco-do-ponto`.

## App (`/app`)
- Acesso: `/app/login` (cliente: telefone + PIN), `/app/verificar` (código, desligado), `/app/login/profissional`,
  `/app/cadastro/profissional` (pedido de cadastro do instalador), `/app/sair`, `/app/profissional/sair`.
- Cliente: `/app/home`, `/app/solicitar` (com `/horarios` e `/endereco-do-ponto`), `/app/solicitacoes` e
  `/app/solicitacoes/{id}` (acompanhar, cancelar), `/app/anexos/{id}`, `/app/perfil`.
- Instalador (sessão própria): `/app/visitas` e `/app/visitas/{id}` (iniciar, `cheguei`, concluir, `ausente`,
  `previsao`, `dia`, `deslocamento`); `/app/profissional/servicos` (serviços sem instalador, `interesse`, `agendar`,
  `agenda`, `deslocamento`), `/app/profissional/deslocamentos`, `/app/profissional/perfil` (veículo, exibição do
  deslocamento, foto), `/app/profissional/solicitacoes/{id}/mensagens`, `/app/profissional/anexos/{id}`,
  `/app/profissional/indicacao`.

## Sem rota
Não há API pública (`routes/api.php` não existe). Respostas JSON só para as telas do próprio sistema.
