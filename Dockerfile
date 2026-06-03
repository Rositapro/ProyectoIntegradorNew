FROM php:8.2-apache

# Actualizar e instalar librerías de desarrollo para Postgres y curl
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Habilitar el módulo de reescritura de Apache
RUN a2enmod rewrite

# Definir directorio de trabajo
WORKDIR /var/www/html

# Exponer el puerto por defecto de Apache
EXPOSE 80
