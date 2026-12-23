FROM alpine:3.20
LABEL Maintainer="Thor <thorhuynhduc@gmail.com>" \
      Description="Lightweight container with Nginx & PHP-FPM 8.3 based on Alpine Linux."

RUN apk --no-cache add \
    php83  \
    php83-fpm  \
    php83-bcmath  \
    php83-ctype  \
    php83-fileinfo \
    php83-json  \
    php83-mbstring  \
    php83-openssl  \
    php83-pdo_pgsql  \
    php83-curl  \
    php83-pdo  \
    php83-tokenizer  \
    php83-xml \
    php83-phar \
    php83-dom \
    php83-gd \
    php83-dev \
    php83-iconv \
    php83-xmlwriter \
    php83-xmlreader \
    php83-zip \
    php83-pear \
    php83-sodium \
    php83-simplexml \
    php83-session \
    php83-mysqli \
    php83-pdo_mysql \
    nginx  \
    mysql-client  \
    freetds-dev  \
    unixodbc-dev  \
    curl  \
    autoconf  \
    make  \
    gnupg  \
    g++  \
    runit

RUN apk --no-cache add php-imagick php-gd libheif-dev libde265-dev

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin --filename=composer

#RUN apk add --update supervisor
#COPY supervisord.conf /etc/supervisord.conf
#COPY queue/*.conf /etc/supervisor.d/

RUN pecl channel-update pecl.php.net
RUN pecl install excimer

# Configure nginx
COPY nginx.conf /etc/nginx/nginx.conf
COPY sites/*.conf /etc/nginx/http.d/

# Configure PHP-FPM
COPY fpm-pool.conf /etc/php83/php-fpm.d/www.conf
COPY php.ini /etc/php83/conf.d/custom.ini

# Configure runit boot script
COPY boot.sh /sbin/boot.sh

RUN adduser -D -u 1000 -g 1000 -s /bin/sh www && \
    mkdir -p /var/www/html && \
    mkdir -p /var/cache/nginx && \
    chown -R www:www /var/www/html && \
    chown -R www:www /run && \
    chown -R www:www /var/lib/nginx && \
    chown -R www:www /var/log/nginx

COPY nginx.run /etc/service/nginx/run
COPY php.run /etc/service/php/run
COPY queue.run /etc/service/queue/run
COPY queue-ai.run /etc/service/queue-ai-1/run
COPY queue-ai.run /etc/service/queue-ai-2/run
COPY queue-ai.run /etc/service/queue-ai-3/run

RUN chmod +x /etc/service/nginx/run \
    && chmod +x /etc/service/php/run \
    && chmod +x /etc/service/queue/run \
    && chmod +x /etc/service/queue-ai-1/run /etc/service/queue-ai-2/run /etc/service/queue-ai-3/run \
    && ls -al /var/www/html/

RUN apk --no-cache add nano
RUN apk --no-cache add bash

WORKDIR /var/www/html

# Expose the port nginx is reachable on
EXPOSE 80 443

# Let boot start nginx & php-fpm
CMD ["sh", "/sbin/boot.sh"]

