#!/bin/bash

echo "🔹 Iniciando preparación de Laravel para producción..."

# 1️⃣ Instalar dependencias sin dev y optimizar autoload
echo "📦 Instalando dependencias..."
composer install --optimize-autoloader --no-dev

# 2️⃣ Generar APP_KEY si no existe
if [ -z "$(grep APP_KEY .env | cut -d '=' -f2)" ]; then
    echo "🔑 Generando APP_KEY..."
    php artisan key:generate
else
    echo "🔑 APP_KEY ya existe, se omite generación."
fi

# 3️⃣ Crear enlace simbólico de storage
if [ ! -L public/storage ]; then
    echo "📂 Creando enlace simbólico storage..."
    php artisan storage:link
else
    echo "📂 Storage link ya existe."
fi

# 4️⃣ Cache de configuración
echo "⚡ Cacheando configuración..."
php artisan config:cache

# 5️⃣ Cache de rutas
echo "🚀 Cacheando rutas..."
php artisan route:cache

# 6️⃣ Cache de vistas
echo "🖼️ Cacheando vistas..."
php artisan view:cache

# 7️⃣ Optimizar la aplicación
echo "✨ Ejecutando optimize..."
php artisan optimize

echo "✅ Preparación para producción completada!"
