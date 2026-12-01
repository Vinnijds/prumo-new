#!/bin/sh
# Inicialização do contêiner no Render: porta, banco atualizado e caches de produção.
set -e

# O Render informa a porta em $PORT (padrão 10000)
export PORT="${PORT:-10000}"
echo "Listen ${PORT}" > /etc/apache2/ports.conf

# Pastas de trabalho do Laravel (o .dockerignore não copia o conteúdo de storage/)
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

php artisan package:discover --ansi
# Recusa subir com o banco ainda no esquema antigo (migrar por cima o deixaria pela metade)
php artisan schema:guard
php artisan migrate --force
# Exemplos (vitrine) no site de testes: só com SEED_SHOWCASE=1; falha aqui não impede o site de subir
if [ "${SEED_SHOWCASE:-}" = "1" ]; then
    php artisan db:seed --class=ShowcaseSeeder --force || echo "Exemplos não criados (veja o erro acima)."
fi
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

# Tarefas agendadas (routes/console.php), em segundo plano enquanto o servidor está no ar.
# A busca de endereços roda uma vez ao subir (o aviso de pendência fica no disco, que o Render apaga a cada reinício)
su -s /bin/sh www-data -c "php artisan locations:geocode; php artisan schedule:work" &

exec apache2-foreground
