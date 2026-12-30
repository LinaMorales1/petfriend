<?php
/**
 * Demostración guiada para grabar el video del ACA.
 *
 * Una sola pantalla para compartir mientras se graba: muestra la aplicación
 * funcionando en vivo, los subtítulos con lo que dice cada integrante, el
 * cronómetro de 5 minutos y accesos a la consola de AWS.
 *
 * URL: /petfriend/public/demo.php
 * Nombres en el enlace (opcional): demo.php?n1=Ana&n2=Luis&n3=Sara
 */

/** Lee un dato del servicio de metadatos de EC2 (IMDSv2). Fuera de AWS devuelve null. */
function metadatoEc2($ruta)
{
    static $token = null;
    $base = 'http://169.254.169.254/latest/';
    if ($token === null) {
        $ctx = stream_context_create(['http' => [
            'method'  => 'PUT',
            'header'  => "X-aws-ec2-metadata-token-ttl-seconds: 60\r\n",
            'timeout' => 1,
        ]]);
        $token = @file_get_contents($base . 'api/token', false, $ctx);
        if ($token === false) {
            $token = '';
        }
    }
    if ($token === '') {
        return null;
    }
    $ctx = stream_context_create(['http' => [
        'header'  => "X-aws-ec2-metadata-token: $token\r\n",
        'timeout' => 1,
    ]]);
    $valor = @file_get_contents($base . 'meta-data/' . $ruta, false, $ctx);
    return $valor === false ? null : trim($valor);
}

$zona   = metadatoEc2('placement/availability-zone');
$region = $zona ? substr($zona, 0, -1) : 'us-east-1';
$aws = [
    'instancia' => metadatoEc2('instance-id'),
    'tipo'      => metadatoEc2('instance-type'),
    'zona'      => $zona,
    'ip'        => metadatoEc2('public-ipv4'),
    'region'    => $region,
    'enAws'     => $zona !== null,
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Pet Friend en AWS · Demostración guiada</title>
<style>
*{box-sizing:border-box}
html,body{height:100%;margin:0}
body{font-family:"Segoe UI",Arial,sans-serif;background:#10151c;color:#eef2f6;display:flex;flex-direction:column;overflow:hidden}
button{font:inherit;cursor:pointer}
/* barra superior */
#barra{display:flex;align-items:center;gap:14px;padding:8px 14px;background:#18202b;border-bottom:1px solid #2a3544;flex:none}
#barra h1{font-size:16px;margin:0;font-weight:600;white-space:nowrap}
#barra h1 span{color:#ff9d3c}
#escenas{display:flex;gap:6px;flex:1;min-width:0;overflow:hidden}
.chip{flex:1;min-width:0;padding:5px 8px;border-radius:6px;background:#222c3a;color:#93a1b3;font-size:12.5px;border:1px solid transparent;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:left}
.chip b{color:#c9d3df;margin-right:4px}
.chip.activa{background:#2b3f5c;color:#fff;border-color:#4d8fe0}
.chip.hecha{color:#6fbf8a}
#reloj{font-variant-numeric:tabular-nums;font-size:20px;font-weight:700;padding:3px 12px;border-radius:8px;background:#222c3a;white-space:nowrap}
#reloj small{font-size:12px;font-weight:400;color:#93a1b3}
#reloj.aviso{background:#8a5a00}#reloj.pasado{background:#a12626}
.icono{background:#222c3a;color:#dfe6ee;border:1px solid #2f3b4c;border-radius:8px;padding:5px 10px;font-size:14px}
.icono:hover{background:#2d3a4c}
/* escenario */
#escenario{flex:1;min-height:0;position:relative;background:#0b0f14}
.vista{position:absolute;inset:0;display:none}
.vista.visible{display:flex}
.vista iframe{flex:1;border:0;background:#fff;width:100%;height:100%}
.lamina{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:26px 40px;text-align:center;overflow:auto}
.lamina h2{font-size:38px;margin:0 0 10px;line-height:1.15}
.lamina h2 em{font-style:normal;color:#ff9d3c}
.lamina p.sub{font-size:19px;color:#aab6c4;margin:0 0 26px}
.equipo{display:flex;gap:16px;flex-wrap:wrap;justify-content:center}
.equipo div{background:#1b2431;border:1px solid #2f3b4c;border-radius:12px;padding:14px 22px;min-width:190px}
.equipo small{display:block;color:#8fa0b3;font-size:13px;margin-bottom:3px}
.equipo b{font-size:20px}
.url{margin-top:26px;font-size:15px;color:#8fa0b3}
.url code{color:#9fd0ff;font-size:16px}
/* diagrama */
.dg{display:flex;align-items:stretch;gap:0;width:min(1180px,100%);text-align:center;color:#1b2a3a}
.dg .ext{width:170px;display:flex;flex-direction:column;gap:18px;justify-content:center}
.dg .caja{border:2px solid #44546a;border-radius:10px;padding:10px 12px;background:#f4f6f9}
.dg .caja b{display:block;font-size:16px}.dg .caja span{font-size:13px;color:#3b4a5c;display:block;line-height:1.35}
.dg .fl{width:112px;display:flex;flex-direction:column;justify-content:center;align-items:center;font-size:13px;font-weight:600;color:#9fd0ff}
.dg .fl i{display:block;width:100%;border-top:3px solid #9fd0ff;margin:6px 0;position:relative}
.dg .fl i:after{content:"";position:absolute;right:-2px;top:-8px;border-left:12px solid #9fd0ff;border-top:6.5px solid transparent;border-bottom:6.5px solid transparent}
.dg .aws{flex:1;border:2.5px solid #ff9d3c;border-radius:12px;padding:38px 14px 14px;position:relative;background:#fff}
.dg .et{position:absolute;top:-2px;left:-2px;background:#232f3e;color:#fff;font-size:13px;font-weight:600;padding:4px 10px;border-radius:10px 0 10px 0}
.dg .vpc{border:2px dashed #7a3fb0;border-radius:10px;padding:34px 12px 12px;position:relative;display:flex;align-items:stretch}
.dg .vpc>.et{background:#7a3fb0}
.dg .sg{flex:1;border:2px solid #c0392b;border-radius:10px;padding:34px 10px 10px;position:relative;background:#fdf6f5}
.dg .sg>.et{background:#c0392b}
.dg .sg p{font-size:13px;margin:8px 0 0;color:#7b241c;line-height:1.35}
.dg .vpc .fl{color:#1f4e79}.dg .vpc .fl i{border-color:#1f4e79}.dg .vpc .fl i:after{border-left-color:#1f4e79}
.dg .ec2{border-color:#d86613;background:#fff4ea}.dg .rds{border-color:#2e5bb8;background:#eef3fc}
/* consola */
.consola{max-width:900px}
.consola h2{font-size:30px}
.datos{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:8px 0 24px;width:100%}
.datos div{background:#1b2431;border:1px solid #2f3b4c;border-radius:10px;padding:12px}
.datos small{display:block;color:#8fa0b3;font-size:12.5px}
.datos b{font-size:17px;word-break:break-all}
.boton{display:inline-block;background:#ff9d3c;color:#1a1206;font-weight:700;font-size:18px;padding:12px 22px;border-radius:10px;text-decoration:none;border:0;margin:4px}
.boton.sec{background:#2b3f5c;color:#fff}
.puntos{list-style:none;padding:0;margin:0;text-align:left;font-size:21px;line-height:1.7}
.puntos li:before{content:"✔";color:#6fbf8a;margin-right:12px}
/* subtítulos */
#pie{flex:none;background:#000;border-top:1px solid #2a3544;padding:10px 16px 12px;display:flex;align-items:center;gap:14px}
#quien{flex:none;min-width:150px;max-width:220px;text-align:center;padding:8px 12px;border-radius:10px;font-weight:700;font-size:16px;color:#fff;background:#3566c9}
#quien small{display:block;font-weight:400;font-size:12px;opacity:.85}
#quien.p2{background:#1f8a5b}#quien.p3{background:#b5562a}
#texto{flex:1;min-width:0}
#sub{font-size:25px;line-height:1.3;font-weight:600;min-height:65px;display:flex;align-items:center}
#guia{font-size:14px;color:#ffd27a;margin-top:2px;min-height:20px}
#guia:before{content:"Acción: ";color:#8fa0b3}
#guia:empty:before{content:""}
body.sin-guia #guia{display:none}
#nav{flex:none;display:flex;gap:8px;align-items:center}
#nav button{background:#222c3a;color:#fff;border:1px solid #2f3b4c;border-radius:10px;font-size:22px;width:52px;height:52px}
#nav button:hover{background:#2d3a4c}
#paso{font-size:13px;color:#8fa0b3;min-width:52px;text-align:center}
/* panel de ayuda */
#panel{position:absolute;inset:0;background:rgba(8,11,15,.93);z-index:10;display:none;align-items:center;justify-content:center;padding:20px}
#panel.visible{display:flex}
#panel .tarjeta{background:#18202b;border:1px solid #2f3b4c;border-radius:14px;padding:24px 28px;max-width:760px;width:100%;max-height:100%;overflow:auto}
#panel h3{margin:0 0 12px;font-size:21px}
#panel label{display:block;font-size:14px;color:#aab6c4;margin:10px 0 4px}
#panel input{width:100%;padding:9px 11px;border-radius:8px;border:1px solid #2f3b4c;background:#0f141b;color:#fff;font:inherit}
#panel ol,#panel ul{margin:8px 0;padding-left:20px;line-height:1.6;font-size:15px;color:#d5dde6}
#panel kbd{background:#2b3544;border-radius:5px;padding:1px 7px;font-size:13px}
#panel .fila{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
#panel .enlace{font-size:13px;color:#9fd0ff;word-break:break-all;margin-top:6px}
</style>
</head>
<body>

<div id="barra">
  <h1><span>Pet Friend</span> en AWS</h1>
  <div id="escenas"></div>
  <div id="reloj" title="Clic para iniciar o pausar">0:00 <small>/ 5:00</small></div>
  <button class="icono" id="btnReinicio" title="Volver al inicio y poner el cronómetro en cero">↺</button>
  <button class="icono" id="btnPanel" title="Nombres, atajos y cómo grabar">⚙ Preparar</button>
</div>

<div id="escenario">
  <!-- Portada -->
  <div class="vista" data-vista="portada"><div class="lamina">
    <h2>Despliegue de <em>Pet Friend</em> en Amazon Web Services</h2>
    <p class="sub">Instancia EC2 + base de datos MariaDB en Amazon RDS · Computación en la Nube</p>
    <div class="equipo" id="equipo"></div>
    <p class="url">Aplicación en vivo: <code id="urlApp"></code></p>
  </div></div>

  <!-- Arquitectura -->
  <div class="vista" data-vista="arquitectura"><div class="lamina">
    <div class="dg">
      <div class="ext"><div class="caja"><b>Usuario</b><span>Navegador web</span></div><div class="caja"><b>Equipo</b><span>Consola de AWS y Session Manager</span></div></div>
      <div class="fl"><div>HTTP<br>puerto 80</div><i></i><div>Internet</div></div>
      <div class="aws"><div class="et">Nube de AWS · Región <?= htmlspecialchars($region) ?></div>
        <div class="vpc"><div class="et">VPC predeterminada</div>
          <div class="sg"><div class="et">Grupo de seguridad petfriend-web-sg</div>
            <div class="caja ec2"><b>Amazon EC2 · petfriend-web</b><span>t3.micro · Ubuntu Server 24.04 LTS<br>Apache + PHP · Pet Friend (MVC)</span></div>
            <p>Entrada: TCP 80 desde Internet<br>TCP 22 solo desde una IP autorizada</p></div>
          <div class="fl"><div>MariaDB<br>puerto 3306<br>TLS 1.3</div><i></i><div>Red privada</div></div>
          <div class="sg"><div class="et">Grupo de seguridad petfriend-db-sg</div>
            <div class="caja rds"><b>Amazon RDS · petfriend-db</b><span>db.t4g.micro · MariaDB 11.8<br>Disco cifrado · sin acceso público</span></div>
            <p>Entrada: TCP 3306 únicamente desde<br>el grupo petfriend-web-sg</p></div>
        </div>
      </div>
    </div>
  </div></div>

  <!-- Consola: EC2 -->
  <div class="vista" data-vista="ec2"><div class="lamina"><div class="consola">
    <h2>Instancia <em>petfriend-web</em> en Amazon EC2</h2>
    <p class="sub">Datos leídos en vivo desde el servicio de metadatos de la instancia</p>
    <div class="datos">
      <div><small>ID de la instancia</small><b><?= htmlspecialchars($aws['instancia'] ?? 'fuera de AWS') ?></b></div>
      <div><small>Tipo</small><b><?= htmlspecialchars($aws['tipo'] ?? '—') ?></b></div>
      <div><small>Zona de disponibilidad</small><b><?= htmlspecialchars($aws['zona'] ?? '—') ?></b></div>
      <div><small>IP pública</small><b><?= htmlspecialchars($aws['ip'] ?? '—') ?></b></div>
    </div>
    <a class="boton" target="consola" id="lnkEc2">Abrir la instancia en la consola de AWS ↗</a>
    <a class="boton sec" target="consola" id="lnkSgWeb">Grupo de seguridad web ↗</a>
  </div></div></div>

  <!-- Consola: RDS -->
  <div class="vista" data-vista="rds"><div class="lamina"><div class="consola">
    <h2>Base de datos <em>petfriend-db</em> en Amazon RDS</h2>
    <p class="sub">MariaDB administrada, sin acceso público, cifrada en reposo y en tránsito</p>
    <a class="boton" target="consola" id="lnkRds">Abrir la base en la consola de RDS ↗</a>
    <a class="boton sec" target="consola" id="lnkSgDb">Grupo de seguridad de la base ↗</a>
    <a class="boton sec" target="consola" id="lnkSsm">Terminal del servidor (Session Manager) ↗</a>
  </div></div></div>

  <!-- En vivo -->
  <div class="vista" data-vista="conexion"><iframe id="ifConexion" title="Prueba de conexión"></iframe></div>
  <div class="vista" data-vista="app"><iframe id="ifApp" title="Pet Friend"></iframe></div>

  <!-- Cierre -->
  <div class="vista" data-vista="cierre"><div class="lamina">
    <h2>Lo que <em>aprendimos</em></h2>
    <p class="sub">Pet Friend funcionando en AWS con conexión real a la base de datos</p>
    <ul class="puntos">
      <li>Separar el servidor web (EC2) de la base de datos (RDS)</li>
      <li>Controlar el acceso con grupos de seguridad encadenados</li>
      <li>Conexión cifrada con TLS y credenciales fuera del código</li>
      <li>Despliegue repetible con un script versionado</li>
    </ul>
  </div></div>

  <div id="panel"><div class="tarjeta">
    <h3>Preparar la grabación</h3>
    <div class="fila">
      <div><label>Integrante 1</label><input id="n1" maxlength="40"></div>
      <div><label>Integrante 2</label><input id="n2" maxlength="40"></div>
      <div><label>Integrante 3</label><input id="n3" maxlength="40"></div>
    </div>
    <div class="enlace">Enlace para compartir con el equipo (ya lleva los nombres): <span id="enlace"></span></div>
    <h3 style="margin-top:18px">Cómo grabar</h3>
    <ol>
      <li>Entren los tres a una reunión (Meet, Teams o Zoom) con las <b>cámaras encendidas</b>.</li>
      <li>Quien hace la demostración comparte <b>esta pestaña</b> y deja abierta otra con la consola de AWS ya iniciada.</li>
      <li>Inicien la grabación de la reunión y pulsen <kbd>▶</kbd>: el cronómetro arranca solo.</li>
      <li>Cada uno lee su subtítulo; quien comparte avanza con <kbd>Av Pág</kbd> o el botón <kbd>▶</kbd>.</li>
      <li>En las escenas de consola, abran el botón naranja, muestren la consola y vuelvan a esta pestaña.</li>
    </ol>
    <ul>
      <li><kbd>Av Pág</kbd> / <kbd>Re Pág</kbd>: subtítulo siguiente / anterior (funciona también dentro de la aplicación).</li>
      <li><kbd>→</kbd> / <kbd>←</kbd>: lo mismo, cuando el cursor no está escribiendo en la aplicación.</li>
      <li>Clic en el cronómetro: pausar o reanudar. <kbd>↺</kbd>: volver al inicio.</li>
      <li><kbd>G</kbd>: ocultar o mostrar la línea amarilla de acciones. <kbd>F</kbd>: pantalla completa.</li>
    </ul>
    <button class="boton" id="btnCerrar">Listo</button>
  </div></div>
</div>

<div id="pie">
  <div id="quien"></div>
  <div id="texto"><div id="sub"></div><div id="guia"></div></div>
  <div id="nav"><button id="btnAnt" title="Anterior (Re Pág)">◀</button><div id="paso"></div><button id="btnSig" title="Siguiente (Av Pág)">▶</button></div>
</div>

<script>
const AWS = <?= json_encode($aws, JSON_UNESCAPED_UNICODE) ?>;
const BASE = '/petfriend/public';
const ESCENAS = ['Presentación', 'Instancia EC2', 'Base de datos y seguridad', 'Demostración en vivo', 'Conclusiones'];

// e: escena, q: integrante, v: vista, s: subtítulo, g: acción para quien comparte, ir: página que carga la aplicación
const PASOS = [
  {e:0,q:1,v:'portada',s:'Hola, somos el equipo de Pet Friend. Yo soy {n1}.',g:'Los tres saludan a la cámara.'},
  {e:0,q:2,v:'portada',s:'Yo soy {n2}.'},
  {e:0,q:3,v:'portada',s:'Y yo soy {n3}.'},
  {e:0,q:1,v:'arquitectura',s:'Desplegamos Pet Friend, una aplicación web de adopción de mascotas hecha en PHP, en Amazon Web Services.'},
  {e:0,q:1,v:'arquitectura',s:'Usamos una instancia EC2 como servidor web y una base de datos MariaDB en Amazon RDS, dentro de la misma red privada.'},

  {e:1,q:1,v:'ec2',s:'La instancia la lanzamos desde la consola de EC2, con la opción Lanzar instancias.',g:'Abre el botón naranja y muestra la instancia «En ejecución» en la consola.'},
  {e:1,q:1,v:'ec2',s:'Elegimos la imagen Ubuntu Server 24.04, el tipo t3.micro y el par de claves del laboratorio.',g:'En la consola: pestaña Detalles de la instancia.'},
  {e:1,q:1,v:'ec2',s:'Le asignamos una IP pública y el rol del laboratorio, para administrarla con Session Manager desde el navegador.'},
  {e:1,q:1,v:'ec2',s:'Su grupo de seguridad funciona como cortafuegos: deja entrar HTTP por el puerto 80 y SSH solo desde nuestra IP.',g:'Muestra las reglas de entrada del grupo petfriend-web-sg y vuelve a esta pestaña.'},

  {e:2,q:2,v:'rds',s:'La base de datos está en Amazon RDS con motor MariaDB, sin acceso público y con el disco cifrado.',g:'Abre el botón naranja y muestra petfriend-db «Disponible» y su punto de enlace.'},
  {e:2,q:2,v:'rds',s:'Su grupo de seguridad solo acepta el puerto 3306 cuando la conexión viene del grupo del servidor web.',g:'Muestra la regla de entrada de petfriend-db-sg.'},
  {e:2,q:2,v:'rds',s:'Así, desde Internet nadie puede llegar a la base de datos: solo nuestra instancia.'},
  {e:2,q:2,v:'rds',s:'En la instancia ejecutamos un script que instala Apache y PHP, descarga el proyecto de GitHub y crea las tablas en RDS.',g:'Opcional: muestra la terminal de Session Manager.'},
  {e:2,q:2,v:'rds',s:'Las credenciales quedan en un archivo que no está en el repositorio, y la conexión viaja cifrada con TLS.',g:'Vuelve a esta pestaña.'},

  {e:3,q:3,v:'conexion',s:'Esta página consulta la base de datos en vivo. Dice conexión exitosa y muestra el ID de nuestra instancia.',g:'Señala el mensaje verde y el ID de la instancia.'},
  {e:3,q:3,v:'conexion',s:'Aquí está el punto de enlace de RDS, la versión de MariaDB y el cifrado TLS de la conexión.',g:'Señala el cuadro «Base de datos».'},
  {e:3,q:3,v:'conexion',s:'Fíjense en cuántos usuarios y publicaciones hay ahora.',g:'Baja hasta la tabla de conteos y di los números en voz alta.'},
  {e:3,q:3,v:'app',ir:'/auth/register',s:'Ahora registramos un usuario nuevo en la aplicación.',g:'Llena el formulario y pulsa Registrarse.'},
  {e:3,q:3,v:'app',s:'Iniciamos sesión con ese usuario.',g:'Escribe el correo y la clave, y pulsa Ingresar.'},
  {e:3,q:3,v:'app',s:'Y creamos una publicación de adopción con fotografía.',g:'Menú Adopciones → Publicar. Llena título, descripción, foto y especie.'},
  {e:3,q:3,v:'conexion',recargar:true,s:'Recargamos la prueba: los contadores subieron en uno y aparece el usuario que acabamos de crear.',g:'Baja a la tabla de conteos y a «Últimos usuarios registrados».'},
  {e:3,q:3,v:'conexion',s:'Los datos se escribieron y se leyeron en Amazon RDS: la conexión es real y funcional.'},

  {e:4,q:2,v:'cierre',s:'Aprendimos a separar el servidor web de la base de datos y a controlar el acceso con grupos de seguridad.'},
  {e:4,q:2,v:'cierre',s:'El mayor reto fue adaptar la aplicación a Linux y a una base remota que solo acepta conexiones cifradas.'},
  {e:4,q:2,v:'cierre',s:'Gracias por su atención.',g:'Los tres se despiden. Detengan la grabación.'},
];

const $ = (id) => document.getElementById(id);
const params = new URLSearchParams(location.search);
const nombres = [1, 2, 3].map((i) => params.get('n' + i) || localStorage.getItem('pf_n' + i) || 'Integrante ' + i);
let actual = 0, segundos = 0, corriendo = false, vistaActual = null, appCargada = false;

function escapar(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
function conNombres(t) { return t.replace(/\{n(\d)\}/g, (_, i) => nombres[i - 1]); }

function pintarFijos() {
  $('equipo').innerHTML = nombres.map((n, i) => '<div><small>Integrante ' + (i + 1) + '</small><b>' + escapar(n) + '</b></div>').join('');
  $('urlApp').textContent = location.origin + '/';
  $('escenas').innerHTML = ESCENAS.map((t, i) => '<button class="chip" data-e="' + i + '"><b>' + (i + 1) + '</b>' + t + '</button>').join('');
  const r = AWS.region, c = 'https://' + r + '.console.aws.amazon.com';
  $('lnkEc2').href = c + '/ec2/home?region=' + r + (AWS.instancia ? '#InstanceDetails:instanceId=' + AWS.instancia : '#Instances:');
  $('lnkSgWeb').href = c + '/ec2/home?region=' + r + '#SecurityGroups:group-name=petfriend-web-sg';
  $('lnkSgDb').href = c + '/ec2/home?region=' + r + '#SecurityGroups:group-name=petfriend-db-sg';
  $('lnkRds').href = c + '/rds/home?region=' + r + '#database:id=petfriend-db;is-cluster=false';
  $('lnkSsm').href = AWS.instancia ? c + '/systems-manager/session-manager/' + AWS.instancia + '?region=' + r : c + '/systems-manager/session-manager?region=' + r;
  [1, 2, 3].forEach((i) => { $('n' + i).value = nombres[i - 1]; });
  pintarEnlace();
}

function pintarEnlace() {
  const q = new URLSearchParams();
  nombres.forEach((n, i) => { if (n !== 'Integrante ' + (i + 1)) q.set('n' + (i + 1), n); });
  const s = q.toString();
  $('enlace').textContent = location.origin + location.pathname + (s ? '?' + s : '');
}

function mostrar(i) {
  actual = Math.max(0, Math.min(PASOS.length - 1, i));
  const p = PASOS[actual];
  if (p.v !== vistaActual) {
    document.querySelectorAll('.vista').forEach((v) => v.classList.toggle('visible', v.dataset.vista === p.v));
    if (p.v === 'conexion') $('ifConexion').src = BASE + '/conexion.php?t=' + Date.now();
    if (p.v === 'app' && !appCargada && !p.ir) { $('ifApp').src = BASE + '/'; appCargada = true; }
    vistaActual = p.v;
  } else if (p.recargar) {
    $('ifConexion').src = BASE + '/conexion.php?t=' + Date.now();
  }
  if (p.ir) { $('ifApp').src = BASE + p.ir; appCargada = true; }
  $('quien').className = 'p' + p.q;
  $('quien').innerHTML = escapar(nombres[p.q - 1]) + '<small>Integrante ' + p.q + '</small>';
  $('sub').textContent = conNombres(p.s);
  $('guia').textContent = p.g || '';
  $('paso').textContent = (actual + 1) + ' / ' + PASOS.length;
  document.querySelectorAll('.chip').forEach((c) => {
    const e = +c.dataset.e;
    c.classList.toggle('activa', e === p.e);
    c.classList.toggle('hecha', e < p.e);
  });
}

function avanzar(d) {
  if (d > 0 && !corriendo && actual === 0 && segundos === 0) corriendo = true;
  mostrar(actual + d);
}

function pintarReloj() {
  const m = Math.floor(segundos / 60), s = String(segundos % 60).padStart(2, '0');
  $('reloj').innerHTML = m + ':' + s + ' <small>/ 5:00' + (corriendo ? '' : ' · pausa') + '</small>';
  $('reloj').className = segundos >= 300 ? 'pasado' : segundos >= 270 ? 'aviso' : '';
}
setInterval(() => { if (corriendo) { segundos++; } pintarReloj(); }, 1000);

function tecla(ev, dentroDeApp) {
  if ($('panel').classList.contains('visible')) { if (ev.key === 'Escape') $('panel').classList.remove('visible'); return; }
  const escribiendo = /^(INPUT|TEXTAREA|SELECT)$/.test((ev.target && ev.target.tagName) || '');
  if (ev.key === 'PageDown') { ev.preventDefault(); avanzar(1); return; }
  if (ev.key === 'PageUp') { ev.preventDefault(); avanzar(-1); return; }
  if (dentroDeApp || escribiendo) return;
  if (ev.key === 'ArrowRight' || ev.key === ' ') { ev.preventDefault(); avanzar(1); }
  else if (ev.key === 'ArrowLeft') { ev.preventDefault(); avanzar(-1); }
  else if (ev.key === 'g' || ev.key === 'G') document.body.classList.toggle('sin-guia');
  else if (ev.key === 'f' || ev.key === 'F') { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen(); }
}
document.addEventListener('keydown', (ev) => tecla(ev, false));
// Los atajos Av Pág / Re Pág también funcionan cuando el cursor está dentro de la aplicación.
['ifApp', 'ifConexion'].forEach((id) => {
  $(id).addEventListener('load', () => {
    try { $(id).contentWindow.document.addEventListener('keydown', (ev) => tecla(ev, true)); } catch (e) { /* otra página */ }
  });
});

$('btnSig').onclick = () => avanzar(1);
$('btnAnt').onclick = () => avanzar(-1);
$('reloj').onclick = () => { corriendo = !corriendo; pintarReloj(); };
$('btnReinicio').onclick = () => { corriendo = false; segundos = 0; vistaActual = null; mostrar(0); pintarReloj(); };
$('btnPanel').onclick = () => $('panel').classList.add('visible');
$('btnCerrar').onclick = () => $('panel').classList.remove('visible');
$('escenas').onclick = (ev) => {
  const c = ev.target.closest('.chip');
  if (c) mostrar(PASOS.findIndex((p) => p.e === +c.dataset.e));
};
[1, 2, 3].forEach((i) => {
  $('n' + i).addEventListener('input', () => {
    nombres[i - 1] = $('n' + i).value.trim() || 'Integrante ' + i;
    localStorage.setItem('pf_n' + i, nombres[i - 1]);
    $('equipo').innerHTML = nombres.map((n, k) => '<div><small>Integrante ' + (k + 1) + '</small><b>' + escapar(n) + '</b></div>').join('');
    pintarEnlace();
    mostrar(actual);
  });
});

pintarFijos();
mostrar(0);
pintarReloj();
if (!params.has('n1') && !localStorage.getItem('pf_n1')) $('panel').classList.add('visible');
</script>
</body>
</html>
