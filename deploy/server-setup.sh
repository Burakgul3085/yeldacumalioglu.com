#!/usr/bin/env bash
# Hostinger KVM 2 (Ubuntu 24.04) — İLK KURULUM. Yalnızca bir kez, root olarak çalıştırılır.
# Kullanım:  REPO=git@github.com:KULLANICI/yeldacumalioglu.com.git DOMAIN=yeldacumalioglu.com bash server-setup.sh
set -euo pipefail

: "${REPO:?REPO değişkeni gerekli (GitHub depo adresi)}"
DOMAIN="${DOMAIN:-yeldacumalioglu.com}"
APP_DIR=/var/www/yeldacumalioglu
DB_NAME=yeldacumalioglu
DB_USER=yelda

echo "▸ Paketler"
apt-get update
apt-get install -y software-properties-common curl git unzip ufw nginx mysql-server supervisor certbot python3-certbot-nginx
add-apt-repository -y ppa:ondrej/php
apt-get update
apt-get install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip \
    php8.4-gd php8.4-intl php8.4-bcmath php8.4-exif php8.4-imagick
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt-get install -y nodejs
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
apt-get install -y jpegoptim optipng pngquant gifsicle webp

echo "▸ PHP ayarları (büyük arşiv yüklemeleri)"
for ini in /etc/php/8.4/fpm/php.ini /etc/php/8.4/cli/php.ini; do
    sed -i 's/^upload_max_filesize.*/upload_max_filesize = 256M/; s/^post_max_size.*/post_max_size = 256M/; s/^memory_limit.*/memory_limit = 512M/; s/^max_execution_time.*/max_execution_time = 300/' "$ini"
done
# OPcache: derlenmiş PHP bellekte tutulur (her istekte dosyalar yeniden derlenmez)
cat > /etc/php/8.4/fpm/conf.d/99-yeldacumalioglu.ini <<'INI'
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=32
opcache.max_accelerated_files=30000
opcache.validate_timestamps=1
opcache.revalidate_freq=60
realpath_cache_size=4096K
realpath_cache_ttl=600
INI
# PHP-FPM işçi sayısı belleğe göre (her işçi ~100 MB hesabıyla; en az 8, en çok 40): aynı anda gelen
# ziyaretçiler sıra beklemesin. Takılan bir istek 5 dakikada kesilir, işçiler 500 istekte bir tazelenir.
MEM_MB=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
CHILDREN=$(( MEM_MB / 100 )); [ "$CHILDREN" -lt 8 ] && CHILDREN=8; [ "$CHILDREN" -gt 40 ] && CHILDREN=40
POOL=/etc/php/8.4/fpm/pool.d/www.conf
sed -i -e "s/^pm = .*/pm = dynamic/" -e "s/^pm.max_children = .*/pm.max_children = ${CHILDREN}/" \
    -e "s/^pm.start_servers = .*/pm.start_servers = 4/" -e "s/^pm.min_spare_servers = .*/pm.min_spare_servers = 2/" \
    -e "s/^pm.max_spare_servers = .*/pm.max_spare_servers = 8/" -e "s/^;\?pm.max_requests = .*/pm.max_requests = 500/" \
    -e "s/^;\?request_terminate_timeout = .*/request_terminate_timeout = 300/" "$POOL"
systemctl restart php8.4-fpm

echo "▸ MySQL belleği"
# InnoDB tampon havuzu: belleğin ~%25'i (veriler diskten değil bellekten okunur)
BUF_MB=$(( MEM_MB / 4 )); [ "$BUF_MB" -lt 256 ] && BUF_MB=256
printf '[mysqld]
innodb_buffer_pool_size = %sM
' "$BUF_MB" > /etc/mysql/mysql.conf.d/zz-yeldacumalioglu.cnf
systemctl restart mysql

echo "▸ Güvenlik duvarı"
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

echo "▸ Dağıtım kullanıcısı"
id deploy &>/dev/null || adduser --disabled-password --gecos "" deploy
usermod -aG www-data deploy
echo "deploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm" > /etc/sudoers.d/deploy-fpm
mkdir -p /home/deploy/.ssh && chown -R deploy:deploy /home/deploy/.ssh
[ -f /home/deploy/.ssh/id_ed25519 ] || sudo -u deploy ssh-keygen -t ed25519 -N "" -f /home/deploy/.ssh/id_ed25519
echo
echo "  ► Aşağıdaki anahtarı GitHub deposuna 'Deploy key' (salt okunur) olarak ekleyin, sonra Enter'a basın:"
cat /home/deploy/.ssh/id_ed25519.pub
read -r _

echo "▸ Veritabanı"
DB_PASS=$(openssl rand -base64 24 | tr -d '/+=')
mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost'; FLUSH PRIVILEGES;"

echo "▸ Kod"
mkdir -p "$APP_DIR" && chown deploy:www-data "$APP_DIR"
sudo -u deploy GIT_SSH_COMMAND="ssh -o StrictHostKeyChecking=accept-new" git clone "$REPO" "$APP_DIR"
cd "$APP_DIR"
sudo -u deploy cp .env.example .env
sudo -u deploy sed -i \
    -e "s|^APP_ENV=.*|APP_ENV=production|" \
    -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
    -e "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" \
    -e "s|^LOG_LEVEL=.*|LOG_LEVEL=warning|" \
    -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" \
    -e "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|" \
    -e "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=database|" \
    .env
chmod 640 .env && chown deploy:www-data .env

sudo -u deploy composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
sudo -u deploy php8.4 artisan key:generate --force
sudo -u deploy npm ci --no-audit --no-fund
sudo -u deploy npm run build
chown -R deploy:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
find storage bootstrap/cache -type d -exec chmod g+s {} +

echo
echo "  ► Şimdi $APP_DIR/.env içine ADMIN_EMAIL / ADMIN_PASSWORD ve MAIL_* ayarlarını yazın, sonra Enter'a basın."
read -r _
sudo -u deploy php8.4 artisan migrate --force --seed
sudo -u deploy php8.4 artisan storage:link
sudo -u deploy php8.4 artisan optimize
sudo -u deploy php8.4 artisan filament:optimize

echo "▸ Nginx"
sed "s/yeldacumalioglu.com/${DOMAIN}/g" deploy/nginx.conf > /etc/nginx/sites-available/${DOMAIN}
ln -sf /etc/nginx/sites-available/${DOMAIN} /etc/nginx/sites-enabled/${DOMAIN}
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

echo "▸ Kuyruk ve zamanlayıcı"
cp deploy/supervisor.conf /etc/supervisor/conf.d/yeldacumalioglu.conf
supervisorctl reread && supervisorctl update
echo "* * * * * cd ${APP_DIR} && php8.4 artisan schedule:run >> /dev/null 2>&1" | crontab -u deploy -

echo "▸ SSL"
certbot --nginx -d "${DOMAIN}" -d "www.${DOMAIN}" --redirect --agree-tos -m "admin@${DOMAIN}" -n || \
    echo "  ! SSL alınamadı: DNS kayıtlarının sunucuya yönlendiğinden emin olup 'certbot --nginx' komutunu tekrar çalıştırın."

echo
echo "✓ Kurulum tamam: https://${DOMAIN}  —  Yönetim: https://${DOMAIN}/yonetim"
echo "  Veritabanı şifresi yalnızca .env dosyasında saklandı."
