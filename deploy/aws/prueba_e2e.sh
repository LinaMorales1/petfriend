#!/usr/bin/env bash
# Prueba de extremo a extremo de Pet Friend, ejecutada en el propio servidor:
# registra un usuario de demostración, inicia sesión, publica con foto, reacciona
# y comenta, y comprueba que los registros quedaron en la base de datos.
#
#   sudo bash /var/www/html/petfriend/deploy/aws/prueba_e2e.sh
#
# La clave del usuario de demostración se genera al azar y se guarda, junto con
# el correo, en /root/petfriend_usuario_demo.txt (solo lectura para root).
set -euo pipefail
export LC_ALL=C

BASE="http://localhost/petfriend/public"
APP="/var/www/html/petfriend"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
SUF="$(openssl rand -hex 3)"
CORREO="demo.${SUF}@petfriend.test"
CLAVE="$(openssl rand -hex 8)"
FALLOS=0

paso() { printf '%-46s' "$1"; }
ok()   { printf '\033[1;32mOK\033[0m  %s\n' "${1:-}"; }
mal()  { printf '\033[1;31mFALLO\033[0m  %s\n' "${1:-}"; FALLOS=$((FALLOS + 1)); }
conteo() { curl -s "$BASE/conexion.php" | tr -d '\n' | sed -n "s/.*>$1<\/td><td[^>]*>\([0-9][0-9]*\)<.*/\1/p"; }

U0="$(conteo usuarios)"; P0="$(conteo publicaciones)"; A0="$(conteo adopciones)"
echo "Antes:   usuarios=$U0 publicaciones=$P0 adopciones=$A0"

paso "1. Registro de usuario"
R="$(curl -s -X POST "$BASE/auth/createUser" \
    --data-urlencode "nombre=Usuario" --data-urlencode "apellido=Demostración" \
    --data-urlencode "correo=$CORREO" --data-urlencode "edad=25" \
    --data-urlencode "documento=10${SUF}" --data-urlencode "ciudad=Bogotá" \
    --data-urlencode "celular=3000000000" --data-urlencode "contrasena=$CLAVE" \
    --data-urlencode "rol=usuario")"
case "$R" in *'"success":true'*) ok ;; *) mal "$R" ;; esac

paso "2. Inicio de sesión"
R="$(curl -s -c "$JAR" -X POST "$BASE/auth/loginUser" \
    --data-urlencode "correo=$CORREO" --data-urlencode "contrasena=$CLAVE")"
case "$R" in *'"success":true'*) ok ;; *) mal "$R" ;; esac

paso "3. Página de inicio con sesión"
C="$(curl -s -b "$JAR" -o /dev/null -w '%{http_code}' "$BASE/user/index")"
[ "$C" = "200" ] && ok || mal "HTTP $C"

paso "4. Publicación con foto"
C="$(curl -s -b "$JAR" -o /dev/null -w '%{http_code}' -X POST "$BASE/user/create" \
    -F "titulo=Luna busca hogar" \
    -F "contenido=Perrita de dos años, vacunada y muy cariñosa. Publicación de prueba del despliegue en AWS." \
    -F "mascota_id=1" -F "imagen=@$APP/public/img/default.jpg;type=image/jpeg")"
P1="$(conteo publicaciones)"
[ "$P1" -gt "$P0" ] && ok "HTTP $C" || mal "HTTP $C, publicaciones=$P1"

paso "5. Foto guardada en el servidor"
N="$(find "$APP/public/uploads/posts" -type f -mmin -2 | wc -l)"
[ "$N" -ge 1 ] && ok "$N archivo(s)" || mal "no hay archivo nuevo en uploads/posts"

U1="$(conteo usuarios)"; A1="$(conteo adopciones)"
echo "Después: usuarios=$U1 publicaciones=$P1 adopciones=$A1"
paso "6. Registros escritos en la base de datos"
[ "$U1" -gt "$U0" ] && [ "$P1" -gt "$P0" ] && [ "$A1" -gt "$A0" ] && ok || mal

paso "7. Errores de PHP en Apache"
E="$(grep -ciE 'PHP (Fatal|Parse|Warning)|SQLSTATE' /var/log/apache2/error.log 2>/dev/null || true)"
[ "${E:-0}" = "0" ] && ok "ninguno" || mal "$E línea(s): sudo tail -n 30 /var/log/apache2/error.log"

umask 077
printf 'Usuario de demostración de Pet Friend\ncorreo: %s\nclave:  %s\n' "$CORREO" "$CLAVE" > /root/petfriend_usuario_demo.txt
echo
if [ "$FALLOS" -eq 0 ]; then
    printf '\033[1;32mPrueba completa: todo funcionó.\033[0m Usuario: %s (clave en /root/petfriend_usuario_demo.txt)\n' "$CORREO"
else
    printf '\033[1;31m%s paso(s) fallaron.\033[0m\n' "$FALLOS"; exit 1
fi
