#!/bin/sh

set -e

wait_for_mysql() {
  echo "⏳ Aguardando MySQL..."
  until nc -z mysql 3306; do
    echo "⏳ Esperando conexão com o banco..."
    sleep 3
  done
  echo "✅ MySQL está disponível!"
}

# Criar projeto se não existir
cd /data/project
if [ ! -d hyperf-skeleton ]; then
  echo "📦 Criando projeto Hyperf..."
  composer create-project hyperf/hyperf-skeleton:3.1
  cd hyperf-skeleton
  composer require hyperf/watcher --dev
else
  echo "✅ Projeto já existe, pulando criação..."
  cd hyperf-skeleton
fi

echo "📦 Instalando dependências..."
composer install --no-interaction

wait_for_mysql

echo "🚀 Rodando migrations..."
php bin/hyperf.php migrate || true

echo "🚀 Rodando seeders..."
php bin/hyperf.php seed:accounts || true

echo "✅ Iniciando servidor..."
php bin/hyperf.php server:watch 
