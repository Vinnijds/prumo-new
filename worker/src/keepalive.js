/**
 * Despertador do servidor (Cloudflare Cron Trigger, a cada 5 minutos).
 *
 * O Render gratuito "dorme" após 15 minutos sem acesso e o primeiro acesso seguinte leva ~30 s.
 * Este Worker acessa /up (que não usa o banco, para não gastar a cota do Neon) e o mantém acordado.
 */
export default {
    async scheduled(event, env, ctx) {
        ctx.waitUntil(ping(env));
    },

    // Abrir o endereço do despertador no navegador mostra se o servidor responde
    async fetch(request, env) {
        const result = await ping(env);
        return new Response(JSON.stringify(result), { headers: { 'Content-Type': 'application/json; charset=utf-8' } });
    },
};

async function ping(env) {
    const started = Date.now();
    try {
        const response = await fetch(new URL('/up', env.ORIGIN), { headers: { 'User-Agent': 'cortenobre-despertador' } });
        return { status: response.status, ms: Date.now() - started };
    } catch (error) {
        return { status: 0, error: String(error), ms: Date.now() - started };
    }
}
