#!/usr/bin/env bash
# =====================================================================
#  Pet Friend - aprovisionamiento de la instancia EC2
#
#  Deja la aplicación funcionando en una instancia nueva:
#    1. Instala Apache, PHP y el cliente de MariaDB/MySQL.
#    2. Descarga el proyecto en /var/www/html/petfriend.
#    3. Configura Apache (mod_rewrite, .htaccess, carpetas protegidas).
#    4. Prepara la base de datos (Amazon RDS o MariaDB local) e importa
#       db/schema.sql.
#    5. Escribe config/config.local.php con las credenciales.
#    6. Comprueba la conexión desde la propia instancia.
#
#  Sistemas soportados: Ubuntu Server 22.04/24.04 y Amazon Linux 2023.
#  Se puede ejecutar varias veces sin dañar nada.
#
#  --- Opción A: base de datos en Amazon RDS (recomendada) -------------
#    sudo DB_HOST=mi-base.xxxx.us-east-1.rds.amazonaws.com \
#         DB_ADMIN_USER=admin bash provision.sh
#    (pide por teclado la clave maestra de RDS; la clave del usuario de la
#     aplicación se genera sola)
#
#  --- Opción B: MariaDB dentro de la misma EC2 ------------------------
#    sudo DB_PASS='ClaveDeLaApp' bash provision.sh
#
#  Variables (todas opcionales salvo las indicadas):
#    DB_HOST        Endpoint de RDS. Por defecto "localhost" (opción B).
#    DB_PORT        Por defecto 3306.
#    DB_NAME        Por defecto pet_friend.
#    DB_USER        Usuario de la aplicación. Por defecto petfriend.
#    DB_PASS        Clave del usuario de la aplicación. Si se omite se
#                   genera una aleatoria.
#    DB_ADMIN_USER  Usuario maestro de RDS (solo opción A). Si se omite,
#                   se usa DB_USER/DB_PASS directamente y deben existir.
#    DB_ADMIN_PASS  Clave del usuario maestro de RDS.
#    REPO_URL       Repositorio a desplegar.
#    REPO_BRANCH    Rama. Por defecto main.
# =====================================================================
set -euo pipefail

DB_HOST="${DB_HOST:-localhost}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-pet_friend}"
DB_USER="${DB_USER:-petfriend}"
DB_PASS="${DB_PASS:-}"
DB_ADMIN_USER="${DB_ADMIN_USER:-}"
DB_ADMIN_PASS="${DB_ADMIN_PASS:-}"
REPO_URL="${REPO_URL:-https://github.com/LinaMorales1/petfriend.git}"
REPO_BRANCH="${REPO_BRANCH:-main}"
APP_DIR="/var/www/html/petfriend"

paso() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
fallo() { printf '\n\033[1;31mERROR: %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || fallo "Ejecute el script con sudo."

# Si se indica el usuario maestro de RDS sin su clave, se pide por teclado
# (no queda escrita en el comando ni en el historial de la terminal).
if [ -n "$DB_ADMIN_USER" ] && [ -z "$DB_ADMIN_PASS" ]; then
    read -r -s -p "Clave del usuario maestro de RDS ($DB_ADMIN_USER): " DB_ADMIN_PASS < /dev/tty
    echo
    [ -n "$DB_ADMIN_PASS" ] || fallo "La clave del usuario maestro no puede estar vacía."
fi

case "$DB_NAME$DB_USER" in
    *[!A-Za-z0-9_]*) fallo "DB_NAME y DB_USER solo pueden tener letras, números y guion bajo." ;;
esac

if [ -z "$DB_PASS" ]; then
    DB_PASS="$(head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)"
    echo "Se generó una clave aleatoria para el usuario '$DB_USER' (queda guardada en config/config.local.php)."
fi
case "$DB_PASS$DB_ADMIN_PASS" in
    *\'*|*\\*) fallo "Las claves no pueden contener comilla simple (') ni barra invertida (\\)." ;;
esac

BD_LOCAL=0
case "$DB_HOST" in
    localhost|127.0.0.1) BD_LOCAL=1; DB_HOST="127.0.0.1" ;;
esac

# Amazon RDS exige conexiones cifradas (TLS). Se usa el paquete de
# certificados que publica AWS para verificar la identidad del servidor.
DB_SSL_CA=""
OPC_TLS=()
if [ "$BD_LOCAL" -eq 0 ]; then
    DB_SSL_CA="/etc/ssl/certs/rds-global-bundle.pem"
    OPC_TLS=(--ssl-ca="$DB_SSL_CA")
fi

# ---------------------------------------------------------------------
paso "1/6 Instalando Apache, PHP y cliente de base de datos"
# ---------------------------------------------------------------------
if command -v apt-get >/dev/null 2>&1; then
    SISTEMA="ubuntu"
    WEB_USER="www-data"
    WEB_SERVICIO="apache2"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -y
    apt-get install -y apache2 php libapache2-mod-php php-mysql git curl mariadb-client
    if [ "$BD_LOCAL" -eq 1 ]; then
        apt-get install -y mariadb-server
    fi
    a2enmod rewrite >/dev/null
elif command -v dnf >/dev/null 2>&1; then
    SISTEMA="amazon"
    WEB_USER="apache"
    WEB_SERVICIO="httpd"
    dnf install -y httpd php php-mysqlnd git
    dnf install -y mariadb105 || dnf install -y mariadb1011 || dnf install -y mariadb
    if [ "$BD_LOCAL" -eq 1 ]; then
        dnf install -y mariadb105-server || dnf install -y mariadb1011-server || dnf install -y mariadb-server
    fi
else
    fallo "Sistema no soportado: use Ubuntu Server o Amazon Linux 2023."
fi

if command -v mariadb >/dev/null 2>&1; then
    CLIENTE_SQL="mariadb"
else
    CLIENTE_SQL="mysql"
fi

if [ -n "$DB_SSL_CA" ]; then
    curl -fsSL https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem -o "$DB_SSL_CA" \
        || fallo "No se pudo descargar el paquete de certificados de Amazon RDS."
    chmod 644 "$DB_SSL_CA"
fi

# ---------------------------------------------------------------------
paso "2/6 Descargando el proyecto en $APP_DIR"
# ---------------------------------------------------------------------
mkdir -p /var/www/html
git config --global --add safe.directory "$APP_DIR"
if [ -d "$APP_DIR/.git" ]; then
    git -C "$APP_DIR" fetch --depth 1 origin "$REPO_BRANCH"
    git -C "$APP_DIR" checkout -q -B "$REPO_BRANCH" FETCH_HEAD
else
    rm -rf "$APP_DIR"
    git clone --depth 1 --branch "$REPO_BRANCH" "$REPO_URL" "$APP_DIR"
fi
[ -f "$APP_DIR/db/schema.sql" ] || fallo "El repositorio no trae db/schema.sql (¿rama equivocada?)."

# Carpetas de imágenes subidas por los usuarios (no están en git).
mkdir -p "$APP_DIR/public/uploads/posts" "$APP_DIR/public/uploads/perfiles"
chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR/public/uploads"
chmod -R 755 "$APP_DIR/public/uploads"

# ---------------------------------------------------------------------
paso "3/6 Configurando Apache y PHP"
# ---------------------------------------------------------------------
CONF_APACHE='# Pet Friend - generado por deploy/aws/provision.sh
<Directory /var/www/html/petfriend/public>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

# El código, la configuración y el historial de git no se sirven por web.
<DirectoryMatch "^/var/www/html/petfriend/(\.git|app|config|core|db|deploy|docs)(/|$)">
    Require all denied
</DirectoryMatch>

# En la carpeta de imágenes subidas nunca se ejecuta PHP.
<Directory /var/www/html/petfriend/public/uploads>
    <FilesMatch "\.(?i:php\d?|phtml|phar)$">
        Require all denied
    </FilesMatch>
</Directory>

# La raíz del sitio lleva a la aplicación.
RedirectMatch 302 ^/$ /petfriend/public/
RedirectMatch 302 ^/petfriend/?$ /petfriend/public/
'
CONF_PHP='; Pet Friend: las fotos de mascotas superan el límite de 2 MB por defecto.
upload_max_filesize = 10M
post_max_size = 12M
display_errors = Off
log_errors = On
'
if [ "$SISTEMA" = "ubuntu" ]; then
    printf '%s' "$CONF_APACHE" > /etc/apache2/conf-available/petfriend.conf
    a2enconf petfriend >/dev/null
    for d in /etc/php/*/apache2/conf.d; do
        printf '%s' "$CONF_PHP" > "$d/99-petfriend.ini"
    done
else
    printf '%s' "$CONF_APACHE" > /etc/httpd/conf.d/petfriend.conf
    printf '%s' "$CONF_PHP" > /etc/php.d/99-petfriend.ini
    # Permite a Apache/PHP abrir conexiones de red hacia la base de datos si SELinux está activo.
    setsebool -P httpd_can_network_connect_db 1 2>/dev/null || true
    systemctl enable --now php-fpm
    systemctl restart php-fpm
fi
systemctl enable "$WEB_SERVICIO"
systemctl restart "$WEB_SERVICIO"

# ---------------------------------------------------------------------
paso "4/6 Preparando la base de datos en $DB_HOST"
# ---------------------------------------------------------------------
SQL_BASE="CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if [ "$BD_LOCAL" -eq 1 ]; then
    systemctl enable --now mariadb
    # En una instalación nueva, root entra por socket sin clave usando sudo.
    "$CLIENTE_SQL" --protocol=socket -u root <<SQL
$SQL_BASE
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
elif [ -n "$DB_ADMIN_USER" ]; then
    # Con el usuario maestro de RDS se crea la base y un usuario propio de
    # la aplicación que solo tiene permisos sobre esa base (mínimo privilegio).
    MYSQL_PWD="$DB_ADMIN_PASS" "$CLIENTE_SQL" ${OPC_TLS[@]+"${OPC_TLS[@]}"} -h "$DB_HOST" -P "$DB_PORT" -u "$DB_ADMIN_USER" --connect-timeout=15 <<SQL \
        || fallo "No se pudo entrar a RDS con el usuario maestro. Revise el endpoint, la clave y que el grupo de seguridad de la base permita el puerto $DB_PORT desde el grupo de seguridad de esta instancia."
$SQL_BASE
CREATE USER IF NOT EXISTS '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'%' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'%';
FLUSH PRIVILEGES;
SQL
else
    MYSQL_PWD="$DB_PASS" "$CLIENTE_SQL" ${OPC_TLS[@]+"${OPC_TLS[@]}"} -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" --connect-timeout=15 -e "$SQL_BASE" \
        || fallo "No se pudo conectar a $DB_HOST con el usuario $DB_USER. Revise el endpoint, la clave y el grupo de seguridad de la base."
fi

MYSQL_PWD="$DB_PASS" "$CLIENTE_SQL" --default-character-set=utf8mb4 ${OPC_TLS[@]+"${OPC_TLS[@]}"} -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" < "$APP_DIR/db/schema.sql"
echo "Esquema importado. Tablas:"
MYSQL_PWD="$DB_PASS" "$CLIENTE_SQL" ${OPC_TLS[@]+"${OPC_TLS[@]}"} -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" -e "SHOW TABLES;"

# ---------------------------------------------------------------------
paso "5/6 Escribiendo config/config.local.php"
# ---------------------------------------------------------------------
PF_HOST="$DB_HOST" PF_PORT="$DB_PORT" PF_NAME="$DB_NAME" PF_USER="$DB_USER" PF_PASS="$DB_PASS" PF_SSL_CA="$DB_SSL_CA" \
php -r 'echo "<?php\n// Generado por deploy/aws/provision.sh. No subir a git.\nreturn " . var_export([
    "DB_HOST" => getenv("PF_HOST"),
    "DB_PORT" => getenv("PF_PORT"),
    "DB_NAME" => getenv("PF_NAME"),
    "DB_USER" => getenv("PF_USER"),
    "DB_PASS" => getenv("PF_PASS"),
    "DB_SSL_CA" => (string) getenv("PF_SSL_CA"),
], true) . ";\n";' > "$APP_DIR/config/config.local.php"
chown root:"$WEB_USER" "$APP_DIR/config/config.local.php"
chmod 640 "$APP_DIR/config/config.local.php"

# ---------------------------------------------------------------------
paso "6/6 Comprobando la aplicación"
# ---------------------------------------------------------------------
CODIGO="$(curl -s -o /tmp/petfriend-conexion.html -w '%{http_code}' http://localhost/petfriend/public/conexion.php || true)"
if [ "$CODIGO" != "200" ]; then
    grep -o '<code>[^<]*</code>' /tmp/petfriend-conexion.html 2>/dev/null || true
    fallo "La página de prueba respondió $CODIGO. Revise los registros de $WEB_SERVICIO (journalctl -u $WEB_SERVICIO)."
fi

TOKEN="$(curl -s -m 2 -X PUT http://169.254.169.254/latest/api/token -H 'X-aws-ec2-metadata-token-ttl-seconds: 60' || true)"
IP_PUBLICA="$(curl -s -m 2 -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-ipv4 || true)"
case "$IP_PUBLICA" in
    ""|*[!0-9.]*) IP_PUBLICA="<IP-publica-de-la-instancia>" ;;
esac

printf '\n\033[1;32mListo: Pet Friend está funcionando y conectado a la base de datos.\033[0m\n'
echo "  Aplicación:          http://$IP_PUBLICA/"
echo "  Prueba de conexión:  http://$IP_PUBLICA/petfriend/public/conexion.php"
echo "  Base de datos:       $DB_HOST:$DB_PORT / $DB_NAME (usuario $DB_USER)"
