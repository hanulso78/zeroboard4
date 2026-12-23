#!/bin/bash
# Zeroboard 4 (modern) - AlmaLinux / Rocky / RHEL 8 서버 준비 스크립트
#   sudo bash almalinux8-setup.sh
#
# 하는 일
#  1. PHP 8.2 (dnf module) + php-fpm, mysqlnd, mbstring, xml, gd(썸네일) 설치
#  2. MariaDB 켜기, DB/계정 만들기 (비밀번호는 무작위, ~/zb4/db.env 에 저장)
#  3. /var/www/zb4 준비 (storage 는 apache 쓰기 가능 + SELinux 컨텍스트)
#  4. Apache 에 /zb4 경로 추가 (/etc/httpd/conf.d/zb4.conf - 기존 설정은 건드리지 않음)
set -euo pipefail

APP_USER="${SUDO_USER:-$(logname 2>/dev/null || echo root)}"
APP_HOME=$(getent passwd "$APP_USER" | cut -d: -f6)
APP_DIR=/var/www/zb4
DB_NAME=zb4
DB_USER=zb4

if [ "$(id -u)" -ne 0 ]; then echo "sudo 로 실행하세요"; exit 1; fi

echo "[1/5] PHP 8.2 설치"
dnf -y module reset php
dnf -y module enable php:8.2
dnf -y install php php-fpm php-cli php-mysqlnd php-pdo php-mbstring php-xml php-gd

cat > /etc/php.d/99-zb4.ini <<'EOF'
expose_php = Off
display_errors = Off
upload_max_filesize = 20M
post_max_size = 24M
session.use_strict_mode = 1
EOF

echo "[2/5] MariaDB"
systemctl enable --now mariadb
DB_PASS=$(openssl rand -hex 16)
mysql <<SQL
CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
mkdir -p "$APP_HOME/zb4"
chown "$APP_USER:$APP_USER" "$APP_HOME/zb4"
install -m 600 -o "$APP_USER" -g "$APP_USER" /dev/null "$APP_HOME/zb4/db.env"
printf 'DB_NAME=%s\nDB_USER=%s\nDB_PASS=%s\n' "$DB_NAME" "$DB_USER" "$DB_PASS" > "$APP_HOME/zb4/db.env"

echo "[3/5] 디렉터리 / SELinux"
mkdir -p "$APP_DIR/storage"
chown "$APP_USER:$APP_USER" "$APP_DIR"
chown apache:"$APP_USER" "$APP_DIR/storage"
chmod 2770 "$APP_DIR/storage"
semanage fcontext -a -t httpd_sys_rw_content_t "$APP_DIR/storage(/.*)?" 2>/dev/null \
  || semanage fcontext -m -t httpd_sys_rw_content_t "$APP_DIR/storage(/.*)?"
restorecon -R "$APP_DIR"
setsebool -P httpd_can_network_connect_db on

echo "[4/5] Apache"
cat > /etc/httpd/conf.d/zb4.conf <<EOF
# Zeroboard 4 (modern) - 문서 루트는 public/ 만 공개
Alias /zb4 ${APP_DIR}/public
<Directory ${APP_DIR}>
    AllowOverride None
    Require all denied
</Directory>
<Directory ${APP_DIR}/public>
    AllowOverride None
    Options -Indexes
    DirectoryIndex index.php
    Require all granted
</Directory>
EOF
systemctl enable --now php-fpm
apachectl configtest
systemctl restart httpd

echo "[5/5] 완료"
echo "  PHP   : $(php -r 'echo PHP_VERSION;')"
echo "  DB    : ${DB_NAME} / ${DB_USER} (비밀번호: ${APP_HOME}/zb4/db.env)"
echo "  경로  : ${APP_DIR}  →  http://<서버IP>/zb4/"
