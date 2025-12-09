FROM php:8.2-fpm

# Установка системных зависимостей
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring exif pcntl bcmath gd

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Установка рабочей директории
WORKDIR /var/www

# Копирование файлов проекта
COPY . /var/www

# Установка зависимостей
RUN composer install --no-interaction --optimize-autoloader --no-dev

# Установка прав доступа
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage \
    && chmod -R 755 /var/www/bootstrap/cache

# Создание директории для загрузок
RUN mkdir -p /var/www/uploads && chown -R www-data:www-data /var/www/uploads

# Expose port
EXPOSE 8080

# Запуск сервера
CMD php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8080
