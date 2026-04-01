FROM php:8.1-cli

# Установка зависимостей для PHP
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Установка Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Копирование конфигурации PHP
COPY php.ini /usr/local/etc/php/php.ini

# Создание рабочей директории
WORKDIR /app

# Копирование composer.json для кэширования зависимостей
COPY composer.json composer.lock* ./

# Установка зависимостей
RUN composer install

# Копирование исходного кода
COPY . .

# Генерация автозагрузчика
RUN composer dump-autoload

# Запуск в интерактивном режиме
CMD ["bash"]