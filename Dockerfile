FROM docker.1ms.run/library/php:8.4-rc-cli-alpine3.21

WORKDIR /app/

COPY ./static/ghostscript/ghostscript-9.25.tar.gz /app/ghostscript-9.25.tar.gz
RUN apk add --no-cache \
        gcc \
        g++ \
        make \
        libc-dev \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        curl \
        bash \
        tar \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd \
    && cd /app/ \
    && tar -zxvf ghostscript-9.25.tar.gz \
    && cd ghostscript-9.25 \
    && ./configure --prefix=/usr \
    && make all \
    && make install

COPY . /app/

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN cd /app/ && \
    composer install --ignore-platform-reqs