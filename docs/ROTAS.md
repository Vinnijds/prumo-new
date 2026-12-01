# Provedor de rotas (calculadora de deslocamento)

O instalador estima, na agenda (`/app/visitas`), a distância de carro até cada cliente e o gasto de combustível.
O veículo (km/L e preço do litro) fica no perfil dele. A partida é sempre um par de coordenadas:
- **Usar minha localização:** API de geolocalização do navegador, só com a permissão do usuário.
- **Marcar no mapa:** pino arrastável num mapa Leaflet com mapas do OpenStreetMap. O mapa abre na Região Metropolitana
  do Recife, ou no último ponto usado, guardado só no aparelho.

A distância pelas ruas vem de um provedor de rotas, chamado **só pelo servidor**.

## Sem provedor ou com a cota esgotada: linha reta

- **Quando:** sem `ORS_API_KEY`, ou se o provedor falhar (fora do ar, cota esgotada, chave inválida).
- **O que acontece:** a calculadora usa a **distância em linha reta** (fórmula de Haversine, `TravelEstimate::straightLineKm`).
- **Como aparece:** o card mostra "~12,3 km · em linha reta, impreciso" em destaque. O painel explica que o caminho pelas
  ruas é maior. A resposta traz `straight_line: true`.
- **Litros e custo:** saem da mesma distância, então também ficam abaixo do real. São só estimativas.
- **Posição do endereço do cliente:** buscada em segundo plano pela tarefa `locations:geocode`
  (a cada minuto, `routes/console.php`), nunca durante o cálculo. Usa o provedor de rotas e depois o
  **Nominatim (OpenStreetMap)**, grátis e sem chave, que pede no máximo 1 busca por segundo: a tarefa espera 1 s
  entre buscas. A posição fica salva em `service_locations`; endereço alterado volta para a fila.
- Endereço ainda sem posição: o cálculo responde na hora "Localizando o endereço…". Se o mapa não respondeu,
  a tarefa tenta de novo depois de 30 minutos; se respondeu que não achou, não tenta mais.

## Mapa (OpenStreetMap)

- O Leaflet vem do npm e é empacotado pelo Vite. O arquivo só é baixado quando o mapa abre.
- Os mapas vêm de `tile.openstreetmap.org`: grátis, sem chave, com o crédito "© colaboradores do OpenStreetMap" no
  mapa. A política de uso do OSM aceita uso leve. Com muito volume, troque a URL dos mapas no `travel-panel.blade.php`
  por um provedor com cota (ex: MapTiler ou Stadia, que têm planos gratuitos com chave).

## Provedor atual: openrouteservice (HeiGIT)

- Plano **Standard, gratuito**, com chave de API. A página de planos (openrouteservice.org/plans) listava
  2.000 rotas por dia (40 por minuto) e 1.000 buscas de endereço por dia (100 por minuto). Confira os números atuais
  antes de depender deles.
- Usos:
  - `GET /geocode/search` transforma o endereço do cliente em coordenadas.
  - `GET /v2/directions/driving-car` dá a distância de carro.
- A chave vai no cabeçalho `Authorization`, nunca na URL, na página ou no repositório.
- **Crédito exigido:** a tela mostra "Rotas: openrouteservice.org (HeiGIT) · Mapas: © colaboradores do OpenStreetMap".
- **Uso comercial:** a página de planos não diz claramente se o plano gratuito permite uso comercial.
  - O plano "Collaborative" proíbe uso comercial.
  - Para cota maior ou para confirmar o uso comercial, o contato é enquiry@openrouteservice.org.
  - **Confirme antes de ativar em produção.**
- Descartado: o servidor de demonstração do OSRM (router.project-osrm.org). Ele não tem garantia, pode ser cortado a
  qualquer momento e proíbe uso atrás de login pago.

## Como ativar

1. Crie uma conta gratuita em https://openrouteservice.org e gere uma chave (token).
2. Coloque a chave na variável `ORS_API_KEY`:
   - localmente, em `.env`;
   - online, nas variáveis de ambiente do Render.
3. Rode `php artisan config:clear` (ou faça o deploy).

Sem chave, a calculadora funciona em linha reta (ver acima) e não chama o openrouteservice.

## Custos e cota

- **Endereço do cliente:** é buscado uma vez, em segundo plano. As coordenadas ficam salvas em `service_locations.latitude/longitude`.
- **Distância:** cada par de pontos fica em cache por 7 dias.
- **Limite de uso:** `throttle:30,1` por usuário na rota da estimativa.
- Se a cota acabar ou o serviço cair, o cálculo passa para a linha reta e avisa que é impreciso.

## Fórmulas

- Litros estimados = distância ÷ consumo (km/L).
- Custo estimado = litros × preço do litro (R$/L).
- **Ida e volta** = trecho de ida + trecho de volta, cada um pedido ao provedor (a volta pode ter outra distância por
  causa das mãos das ruas). Em linha reta os dois trechos são iguais, e a tela avisa que é impreciso.
- O perfil do instalador escolhe o que mostrar: ida, ida e volta ou ambos. As contas são sempre feitas para os dois.
- Sem consumo ou preço cadastrados, a tela mostra só a distância. Os valores são estimativas, não gasto real.

Código: `App\Services\TravelEstimate` (fórmulas) e `Http\Controllers\Installer\TravelController`.

## Trocar de provedor

1. Implemente `App\Services\Routing\RoutingProvider`:
   - `configured`, `geocode`, `drivingKm`, `attribution`;
   - lance `RoutingUnavailable` quando o serviço falhar.
2. Troque o bind em `AppServiceProvider::register`.
3. Ajuste a configuração em `config/services.php` (`routing`).

Alternativa sem cota: hospedar o próprio openrouteservice ou OSRM com dados do OpenStreetMap. Isso exige um
servidor com bastante memória, fora do plano gratuito atual.
