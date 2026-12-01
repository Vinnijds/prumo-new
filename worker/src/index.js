/**
 * Cloudflare Worker do endereço da empresa (ex: dletrica.noprumo.workers.dev).
 *
 * Repassa cada visita ao sistema hospedado no Render (ORIGIN), dizendo de qual empresa
 * ela veio (SHOP_SLUG = COMPANY_SLUG do sistema) e qual endereço o visitante usou. A senha PROXY_SECRET prova ao
 * sistema que a visita passou por aqui; sem ela o Render recusa a requisição.
 */
export default {
    async fetch(request, env) {
        const url = new URL(request.url);
        const origin = new URL(env.ORIGIN);
        const target = new URL(url.pathname + url.search, origin);

        const headers = new Headers(request.headers);
        headers.set('X-Proxy-Secret', env.PROXY_SECRET);
        headers.set('X-Business-Slug', env.SHOP_SLUG);
        headers.set('X-Business-Host', url.host);
        headers.set('X-Forwarded-Proto', 'https');
        // IP real do visitante (limites de tentativas de login são por IP)
        headers.set('X-Forwarded-For', request.headers.get('CF-Connecting-IP') || '');

        const hasBody = !['GET', 'HEAD'].includes(request.method);
        let response;
        try {
            response = await fetch(target, {
                method: request.method,
                headers,
                body: hasBody ? request.body : undefined,
                redirect: 'manual',
            });
        } catch (error) {
            return new Response(waitingPage(), { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Retry-After': '10' } });
        }

        // Redirecionamento que aponte para o endereço interno volta para o endereço da empresa
        const location = response.headers.get('Location');
        if (location && location.startsWith(origin.origin)) {
            response = new Response(response.body, response);
            response.headers.set('Location', url.origin + location.slice(origin.origin.length));
        }

        return response;
    },
};

/** Página exibida se o servidor estiver acordando (plano gratuito "dorme" sem uso). */
function waitingPage() {
    return `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="10"><title>Carregando…</title>
<style>body{font-family:system-ui,sans-serif;background:#F4F7FE;color:#111827;display:grid;place-items:center;min-height:100vh;margin:0;padding:16px;text-align:center}</style>
</head><body><div><h1 style="font-size:20px">Estamos abrindo o sistema…</h1><p style="color:#6b7280">O sistema está iniciando. Esta página recarrega sozinha em alguns segundos.</p></div></body></html>`;
}
