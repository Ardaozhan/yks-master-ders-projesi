FROM debian:bookworm-slim
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends apache2 libapache2-mod-php8.2 php8.2-mysql php8.2-gd php8.2-mbstring php8.2-intl mariadb-server ca-certificates && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY public/ public/
COPY src/ src/
COPY views/ views/
COPY config/config.example.php config/config.example.php
COPY database/schema.sql database/seed.sql database/
COPY deploy/start.sh deploy/start.sh
RUN mkdir -p /data && bash -n deploy/start.sh && find src views public -name '*.php' -exec php -l {} \; 
EXPOSE 8080
CMD ["bash","deploy/start.sh"]
