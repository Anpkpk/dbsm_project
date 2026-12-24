FROM php:8.2-fpm-alpine

RUN docker-php-ext-install pdo pdo_mysql \
    && apk add --no-cache tzdata \
    && cp /usr/share/zoneinfo/Asia/Ho_Chi_Minh /etc/localtime \
    && echo "Asia/Ho_Chi_Minh" > /etc/timezone

RUN mkdir -p /var/www/html/logs && chown -R www-data:www-data /var/www/html/logs
WORKDIR /var/www/html

