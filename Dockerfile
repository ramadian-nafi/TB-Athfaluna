FROM php:8.3-apache

# Ekstensi yang dibutuhkan: PostgreSQL (Supabase) dan cURL (Gemini)
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libcurl4-openssl-dev \
 && docker-php-ext-install pdo_pgsql pgsql \
 && rm -rf /var/lib/apt/lists/*

# Supaya .htaccess (proteksi folder config/includes/database) berfungsi
RUN a2enmod rewrite headers \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf

COPY . /var/www/html/

# Di Render, konfigurasi dibaca dari Environment Variables (bukan dari file rahasia)
RUN cp /var/www/html/config/config.render.php /var/www/html/config/config.php \
 && cp /var/www/html/includes/config_akun.render.php /var/www/html/includes/config_akun.php \
 && chown -R www-data:www-data /var/www/html

# Render memberi port lewat variabel PORT
CMD ["sh", "-c", "sed -ri \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -ri \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
