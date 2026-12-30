#!/usr/bin/env bash
# Publica Pet Friend con una dirección HTTPS válida usando un túnel rápido de
# Cloudflare (no requiere dominio, cuenta ni abrir puertos). Hace falta HTTPS
# para que el navegador permita usar la cámara y grabar la pestaña en demo.php.
#
#   sudo bash /var/www/html/petfriend/deploy/aws/https_tunel.sh
#
# La dirección cambia cada vez que se reinicia el servicio o la instancia; queda
# guardada en config/https_url.txt y demo.php la muestra automáticamente.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecute con sudo." >&2; exit 1; }
APP="/var/www/html/petfriend"

if ! command -v cloudflared >/dev/null 2>&1; then
    curl -fsSL https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb -o /tmp/cloudflared.deb
    dpkg -i /tmp/cloudflared.deb >/dev/null
    rm -f /tmp/cloudflared.deb
fi

cat > /usr/local/bin/petfriend-https-url <<'SH'
#!/usr/bin/env bash
# Espera a que el túnel publique su dirección y la guarda para la aplicación.
for _ in $(seq 1 60); do
    URL="$(journalctl -u petfriend-tunel -b --no-pager -o cat 2>/dev/null | grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' | tail -n1)"
    if [ -n "$URL" ]; then
        echo "$URL" > /var/www/html/petfriend/config/https_url.txt
        chgrp www-data /var/www/html/petfriend/config/https_url.txt 2>/dev/null || true
        chmod 640 /var/www/html/petfriend/config/https_url.txt
        echo "$URL"
        exit 0
    fi
    sleep 2
done
echo "El túnel no publicó ninguna dirección." >&2
exit 1
SH
chmod 755 /usr/local/bin/petfriend-https-url

cat > /etc/systemd/system/petfriend-tunel.service <<'UNIT'
[Unit]
Description=Tunel HTTPS de Pet Friend (Cloudflare)
After=network-online.target apache2.service
Wants=network-online.target

[Service]
ExecStartPre=/bin/rm -f /var/www/html/petfriend/config/https_url.txt
ExecStart=/usr/bin/cloudflared tunnel --no-autoupdate --url http://localhost:80
ExecStartPost=/bin/sh -c '/usr/local/bin/petfriend-https-url >/dev/null 2>&1 &'
Restart=always
RestartSec=5
User=root

[Install]
WantedBy=multi-user.target
UNIT

systemctl daemon-reload
systemctl enable petfriend-tunel >/dev/null 2>&1
systemctl restart petfriend-tunel
URL="$(/usr/local/bin/petfriend-https-url)"
printf '\n\033[1;32mHTTPS listo:\033[0m %s/petfriend/public/demo.php\n' "$URL"
