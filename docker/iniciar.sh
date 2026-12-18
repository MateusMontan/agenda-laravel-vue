#!/bin/sh
set -e

# Cria o .env na primeira execução (as variáveis do compose.yaml têm prioridade).
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# Espera o MySQL aceitar conexões.
until php -r "new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
    echo "Aguardando o banco de dados..."
    sleep 2
done

php artisan migrate --force

# Popula com dados de demonstração só se o banco estiver vazio.
if [ "$DEMO_SEED" = "true" ] && [ "$(php artisan tinker --execute 'echo App\Models\User::count();')" = "0" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache

exec php artisan serve --host=0.0.0.0 --port=8000
