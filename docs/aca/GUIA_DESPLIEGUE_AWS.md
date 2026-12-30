# Guía de despliegue de Pet Friend en AWS

ACA – Computación en la Nube: instancia EC2 + conexión probada a base de datos.

Esta guía es el paso a paso para crear la infraestructura en la consola de AWS,
dejar la aplicación funcionando y demostrar la conexión a la base de datos.
Sirve también como libreto técnico para el video.

## Arquitectura

```
                Internet
                   │  HTTP 80
                   ▼
   ┌──────────────────────────────┐
   │ Grupo de seguridad  petfriend-web-sg        │
   │   entra: 80 desde 0.0.0.0/0                 │
   │          22 solo desde "Mi IP"              │
   │ ┌──────────────────────────┐ │
   │ │ EC2 t3.micro · Ubuntu 24.04              │ │
   │ │ Apache + PHP 8 · Pet Friend              │ │
   │ └──────────────┬───────────┘ │
   └────────────────┼─────────────┘
                    │  MySQL 3306 (red privada de la VPC)
                    ▼
   ┌──────────────────────────────┐
   │ Grupo de seguridad  petfriend-db-sg         │
   │   entra: 3306 SOLO desde petfriend-web-sg   │
   │ ┌──────────────────────────┐ │
   │ │ Amazon RDS · MariaDB · db.t3.micro       │ │
   │ │ Base pet_friend · sin acceso público     │ │
   │ └──────────────────────────┘ │
   └──────────────────────────────┘
```

- **Opción A (recomendada):** la base de datos va en **Amazon RDS**, separada del
  servidor web. Es la que mejor demuestra "conexión a una base de datos" porque
  son dos recursos distintos que se comunican por la red privada.
- **Opción B (más simple y sin costo adicional):** MariaDB instalada dentro de la
  misma instancia EC2. Si eligen esta, sáltense el paso 3 y usen el comando de la
  opción B en el paso 5.

> **Costos.** `t3.micro` (o `t2.micro`) y `db.t3.micro` entran en la capa gratuita
> de las cuentas nuevas y funcionan en AWS Academy Learner Lab. Fuera de la capa
> gratuita generan cobro por hora. **Al terminar el video eliminen los recursos**
> (paso 8).

## Antes de empezar

- Región: usen la misma para todo (por ejemplo **us-east-1, Norte de Virginia**).
- El código debe estar publicado en GitHub (`main`), porque la instancia lo
  descarga de ahí.

## Paso 1. Grupo de seguridad del servidor web

EC2 → Red y seguridad → **Grupos de seguridad** → Crear grupo de seguridad.

| Campo | Valor |
|---|---|
| Nombre | `petfriend-web-sg` |
| Descripción | Servidor web Pet Friend |
| VPC | la VPC predeterminada |

Reglas de entrada:

| Tipo | Puerto | Origen | Para qué |
|---|---|---|---|
| HTTP | 80 | `0.0.0.0/0` | Que cualquiera pueda abrir la página |
| SSH | 22 | **Mi IP** | Administrar el servidor solo desde nuestro equipo |

## Paso 2. Grupo de seguridad de la base de datos

Crear otro grupo:

| Campo | Valor |
|---|---|
| Nombre | `petfriend-db-sg` |
| Descripción | Base de datos Pet Friend |

Regla de entrada:

| Tipo | Puerto | Origen |
|---|---|---|
| MYSQL/Aurora | 3306 | **el grupo `petfriend-web-sg`** (se escribe `sg-` y se elige de la lista) |

Así la base de datos **no** queda abierta a Internet: solo acepta conexiones que
vengan del servidor web.

## Paso 3. Base de datos en Amazon RDS (opción A)

RDS → **Crear base de datos**.

| Campo | Valor |
|---|---|
| Método | Creación estándar |
| Motor | **MariaDB** (versión que proponga la consola) |
| Plantilla | **Capa gratuita** |
| Identificador | `petfriend-db` |
| Usuario maestro | `admin` |
| Contraseña maestra | una propia; anótenla |
| Clase | `db.t3.micro` (o `db.t4g.micro`) |
| Almacenamiento | 20 GB gp3, sin escalado automático |
| Acceso público | **No** |
| Grupo de seguridad de VPC | Elegir existente → `petfriend-db-sg` (quitar `default`) |
| Autenticación | Con contraseña |

Crear y esperar a que el estado sea **Disponible** (5 a 10 minutos). En la pestaña
*Conectividad y seguridad* copien el **Punto de enlace** (endpoint), algo como
`petfriend-db.abc123xyz.us-east-1.rds.amazonaws.com`.

## Paso 4. Instancia EC2

EC2 → Instancias → **Lanzar instancias**.

| Campo | Valor |
|---|---|
| Nombre | `petfriend-web` |
| Imagen (AMI) | **Ubuntu Server 24.04 LTS** (64 bits x86) |
| Tipo | `t3.micro` (o `t2.micro`), apto para capa gratuita |
| Par de claves | En AWS Academy Learner Lab: `vockey` (ya existe). En una cuenta propia: crear uno nuevo |
| Red | VPC predeterminada, **asignar IP pública: habilitar** |
| Firewall | Seleccionar grupo existente → `petfriend-web-sg` |
| Almacenamiento | 8 GB gp3 |
| Detalles avanzados → Perfil de instancia de IAM | En Learner Lab: `LabInstanceProfile` (permite abrir la terminal con Session Manager) |

Lanzar y esperar a que diga **En ejecución** y *2/2 comprobaciones superadas*.
Copien la **dirección IPv4 pública**.

## Paso 5. Conectarse e instalar la aplicación

Conectarse: seleccionar la instancia → **Conectar** → pestaña **Session
Manager** → Conectar. Abre una terminal en el navegador sin usar SSH ni archivos
de claves (funciona porque la instancia tiene el perfil `LabInstanceProfile`).
Si la pestaña aparece deshabilitada, esperen un par de minutos después de lanzar
la instancia.

Ya dentro de la instancia, dos comandos instalan todo. Cambien el endpoint por
el suyo. **La clave maestra de RDS no va en el comando:** el script la pide por
teclado y no la muestra. La clave del usuario de la aplicación la genera el
propio script.

**Opción A – con Amazon RDS:**

```bash
curl -fsSL https://raw.githubusercontent.com/LinaMorales1/petfriend/main/deploy/aws/provision.sh -o provision.sh
sudo DB_HOST=petfriend-db.abc123xyz.us-east-1.rds.amazonaws.com DB_ADMIN_USER=admin bash provision.sh
```

**Opción B – base de datos en la misma instancia:**

```bash
curl -fsSL https://raw.githubusercontent.com/LinaMorales1/petfriend/main/deploy/aws/provision.sh -o provision.sh
sudo bash provision.sh
```

El script se puede volver a ejecutar las veces que haga falta; no borra datos.

### Qué hace el script (para explicarlo en el video)

1. Instala **Apache**, **PHP** y el cliente de MariaDB.
2. Clona el repositorio en `/var/www/html/petfriend` y crea las carpetas de
   imágenes subidas.
3. Configura Apache: activa `mod_rewrite` y `.htaccess`, bloquea el acceso web a
   `app/`, `config/`, `core/`, `db/` y `.git`, e impide ejecutar PHP en la carpeta
   de subidas.
4. Descarga el paquete de certificados de Amazon RDS (RDS exige conexiones
   cifradas con TLS), crea la base `pet_friend` y un usuario `petfriend` que solo
   tiene permisos sobre esa base, e importa `db/schema.sql` (8 tablas y los
   catálogos).
5. Escribe `config/config.local.php` con el endpoint y las credenciales. Ese
   archivo no está en git; solo lo pueden leer `root` y Apache.
6. Abre la página de prueba desde la propia instancia y confirma que responde.

Al terminar imprime la dirección de la aplicación.

## Paso 6. Probar la conexión a la base de datos

En el navegador:

1. `http://IP_PUBLICA/petfriend/public/conexion.php`
   Debe decir **Conexión exitosa** y mostrar el ID de la instancia EC2, el
   endpoint de RDS, la versión del motor, la fila **Conexión cifrada** (TLS 1.3)
   y las tablas con la cantidad de registros de cada una. Anoten los números.
2. `http://IP_PUBLICA/` → **Registrarse** → crear un usuario → iniciar sesión.
3. Adopciones → **Publicar** → crear una publicación con foto.
4. Volver a `conexion.php` y recargar: los conteos de `usuarios`,
   `publicaciones` y `adopciones` aumentaron en uno. **Esa es la evidencia de escritura
   y lectura reales en la base.**

Prueba adicional por terminal, desde la instancia (se ve muy bien en el video):

```bash
mariadb --ssl-ca=/etc/ssl/certs/rds-global-bundle.pem -h ENDPOINT_RDS -u admin -p pet_friend -e "SELECT ID_USUARIO, NOMBRES, CIUDAD, ROL FROM usuarios; SELECT id, titulo, estado, fecha FROM publicaciones;"
```

Prueba de que la base no está expuesta: desde el computador de la casa,

```powershell
Test-NetConnection ENDPOINT_RDS -Port 3306
```

debe fallar (`TcpTestSucceeded : False`), porque el grupo de seguridad solo
deja entrar al servidor web.

Para tener un usuario administrador: en el registro elegir rol *Administrador*
y escribir el código de administrador del proyecto.

## Paso 7. Capturas para el informe

Tomen estas capturas mientras hacen el despliegue (el informe tiene el espacio
marcado para cada una):

1. Grupo de seguridad `petfriend-web-sg` con sus reglas de entrada.
2. Grupo de seguridad `petfriend-db-sg` con la regla 3306 desde el otro grupo.
3. RDS: base `petfriend-db` en estado *Disponible* con su endpoint.
4. EC2: instancia `petfriend-web` *En ejecución* con su IP pública.
5. Terminal con el final del script ("Listo: Pet Friend está funcionando…").
6. `conexion.php` con *Conexión exitosa*.
7. La aplicación: registro, inicio y una publicación creada.
8. `conexion.php` o la consulta por terminal mostrando los registros nuevos.

## Paso 8. Eliminar los recursos al terminar

Para que no se generen cobros:

1. EC2 → Instancias → `petfriend-web` → Estado de la instancia → **Terminar**.
2. RDS → `petfriend-db` → Acciones → **Eliminar** (sin instantánea final).
3. EC2 → Grupos de seguridad → eliminar `petfriend-db-sg` y luego
   `petfriend-web-sg`.
4. Si crearon un par de claves propio, eliminarlo en EC2 → Pares de claves
   (`vockey` es del laboratorio y no se toca).

## Problemas frecuentes

| Síntoma | Causa y solución |
|---|---|
| La página no abre (se queda cargando) | Falta la regla HTTP 80 en `petfriend-web-sg`, o el navegador cambió la dirección a `https://`. Escriban la dirección completa empezando por `http://`. |
| Error `3159 Connections using insecure transport are prohibited` | RDS exige TLS. Actualicen el proyecto y vuelvan a ejecutar el script: descarga los certificados y activa la conexión cifrada. |
| El script dice que no pudo entrar a RDS | El endpoint o la clave están mal, RDS aún no está *Disponible*, o `petfriend-db-sg` no tiene la regla 3306 desde `petfriend-web-sg`. |
| `conexion.php` muestra error de conexión | Revisen `sudo cat /var/www/html/petfriend/config/config.local.php` y vuelvan a ejecutar el script. |
| Error al subir la foto | Vuelvan a ejecutar el script: recrea `public/uploads` con permisos para Apache. |
| Tras reiniciar el laboratorio `conexion.php` no conecta | La base puede haber quedado *Detenida*. RDS → `petfriend-db` → Acciones → **Iniciar** y esperar a *Disponible*. |
| En Learner Lab la IP cambió | Al detener e iniciar la instancia cambia la IP pública. Usen la nueva; no hay que reinstalar nada. |
| Ver errores de PHP | `sudo tail -n 50 /var/log/apache2/error.log` |

## Probar en el computador (XAMPP)

1. Copiar o enlazar el proyecto en `C:\xampp\htdocs\petfriend`.
2. Iniciar Apache y MySQL desde el panel de XAMPP.
3. Crear la base e importar el esquema:
   ```
   C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE IF NOT EXISTS pet_friend CHARACTER SET utf8mb4"
   C:\xampp\mysql\bin\mysql --default-character-set=utf8mb4 -u root pet_friend < db\schema.sql
   ```
4. Abrir `http://localhost/petfriend/public/`.
