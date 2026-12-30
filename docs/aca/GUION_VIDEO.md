# Guion del video (máximo 5 minutos)

ACA – Computación en la Nube · Pet Friend en AWS

**Reglas que califica el docente:** los 3 integrantes salen en cámara, se explica
cómo se creó la instancia, se muestra funcionando y se prueba una conexión real
a la base de datos. Duración máxima: 5 minutos.

## Cómo grabarlo

**Demostración guiada (recomendado):** abran `http://IP_PUBLICA/petfriend/public/demo.php`.
Es una sola pantalla para compartir mientras graban: muestra la aplicación en
vivo, los subtítulos con lo que dice cada integrante, el cronómetro de 5 minutos
y botones hacia la consola de AWS. En **⚙ Preparar** escriben sus nombres y la
página arma el enlace para compartir con el equipo. Se avanza con **Av Pág** o
con el botón ▶.

- Hagan una reunión (Meet, Teams o Zoom) con las **3 cámaras encendidas** y
  graben la reunión con pantalla compartida. Así los tres aparecen todo el
  tiempo, que es lo más seguro frente a la rúbrica.
- Dejen la infraestructura **ya creada** antes de grabar. Crear RDS tarda hasta
  10 minutos y no cabe en el video: se muestra en la consola lo que ya existe y
  se explica cómo se hizo.
- Tengan abiertas estas pestañas, en este orden: consola EC2 (instancia), grupos
  de seguridad, consola RDS, terminal conectada a la instancia, `conexion.php`
  y la aplicación en la pantalla de registro.
- En Learner Lab la **IP pública cambia** cada vez que se inicia el laboratorio:
  antes de grabar, inicien el lab, copien la IP nueva de la instancia y abran la
  aplicación escribiendo `http://` al principio (no hay HTTPS).
- Al iniciar el laboratorio revisen en RDS que `petfriend-db` esté **Disponible**.
  Si aparece *Detenida*: Acciones → **Iniciar** y esperen unos minutos.
- Ensayen una vez con cronómetro. Si se pasan, recorten la parte 2.

## Reparto y tiempos

Cada integrante habla cerca de minuto y medio: el **1** presenta y explica la
instancia EC2, el **2** explica la base de datos, la seguridad y cierra con las
conclusiones, y el **3** hace la demostración en vivo.

| # | Tiempo | Quién | Qué se ve en pantalla | Qué dice |
|---|---|---|---|---|
| 1 | 0:00 – 0:35 | **Integrante 1** | Las 3 cámaras; luego el diagrama de arquitectura del informe | Presenta al equipo (cada uno dice su nombre). "Desplegamos Pet Friend, una aplicación web de adopción de mascotas hecha en PHP con arquitectura MVC, en Amazon Web Services. Usamos una instancia EC2 como servidor web y una base de datos MariaDB en Amazon RDS." |
| 2 | 0:35 – 1:45 | **Integrante 1** | Consola EC2: instancia `petfriend-web` en ejecución; pestaña de detalles; grupo `petfriend-web-sg` | "Lanzamos la instancia desde EC2, Lanzar instancias. Elegimos la imagen Ubuntu Server 24.04, el tipo t3.micro y el par de claves del laboratorio. Le asignamos IP pública, el rol del laboratorio para administrarla con Session Manager desde el navegador, y este grupo de seguridad, que funciona como cortafuegos: deja entrar HTTP por el puerto 80 desde cualquier lugar y SSH por el 22 solo desde nuestra IP." Muestra el estado *En ejecución* y la IP pública. |
| 3 | 1:45 – 2:45 | **Integrante 2** | Consola RDS: `petfriend-db` disponible, endpoint; grupo `petfriend-db-sg`; terminal con el final del script | "La base de datos está en Amazon RDS con motor MariaDB, sin acceso público. Su grupo de seguridad solo acepta el puerto 3306 cuando la conexión viene del grupo de seguridad del servidor web, así que desde Internet nadie puede llegar a la base." Pasa a la terminal: "Nos conectamos a la instancia con Session Manager y ejecutamos un script que instala Apache y PHP, descarga el proyecto desde GitHub, crea la base y las tablas en RDS y guarda el endpoint y las credenciales en un archivo de configuración que no está en el repositorio. La conexión entre el servidor y la base viaja cifrada con TLS." |
| 4 | 2:45 – 4:25 | **Integrante 3** | Navegador: `conexion.php` → registro → login → publicar → `conexion.php` otra vez → consulta en terminal | "Esta página consulta la base en vivo: dice conexión exitosa, muestra el ID de nuestra instancia y el endpoint de RDS. Miren cuántos usuarios y publicaciones hay ahora." (dice los números que se ven) Registra un usuario, inicia sesión y crea una publicación con foto. Recarga `conexion.php`: "Los contadores subieron en uno y aparece el usuario que acabamos de crear: los datos se escribieron en RDS." Ejecuta en la terminal la consulta `SELECT` de la guía y se ve la fila recién creada. |
| 5 | 4:25 – 4:55 | **Integrante 2** | Las 3 cámaras | "Aprendimos a separar el servidor web de la base de datos, a controlar el acceso con grupos de seguridad y a no dejar credenciales en el código. El mayor reto fue que la aplicación venía configurada para un computador local y hubo que adaptarla a Linux y a una base remota que solo acepta conexiones cifradas. Gracias." |

## Lista de verificación antes de entregar

- [ ] Dura 5:00 o menos.
- [ ] Los 3 aparecen en cámara y cada uno habla.
- [ ] Se explicó cómo se creó la instancia (AMI, tipo, par de claves, rol, grupo de seguridad).
- [ ] Se ve la instancia *En ejecución* y la aplicación abriendo por la IP pública.
- [ ] Se ve una conexión real a la base: `conexion.php` antes y después, y la consulta SQL.
- [ ] En el video no se ve ninguna contraseña (ojo con la terminal al pegar el comando).
- [ ] El enlace del video abre sin iniciar sesión (YouTube "no listado" o Drive "cualquier persona con el enlace").
- [ ] Recursos de AWS eliminados después de grabar (paso 8 de la guía).
