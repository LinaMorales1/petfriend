<?php
/**
 * Prueba de conexión a la base de datos (evidencia para el ACA).
 *
 * Muestra en qué instancia de AWS corre la aplicación, a qué servidor de
 * base de datos se conecta y cuántos registros hay en cada tabla, leyendo
 * todo en vivo. Nunca muestra la contraseña.
 *
 * URL: /petfriend/public/conexion.php
 */
require_once __DIR__ . '/../config/config.php';

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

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

$conectado = false;
$error     = null;
$servidor  = [];
$tablas    = [];
$usuarios  = [];
$ms        = null;
$cifrado   = null;

try {
    $inicio = microtime(true);
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ];
    if (DB_SSL_CA !== '') {
        $opciones[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
    }
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        $opciones
    );
    $servidor = $pdo->query(
        'SELECT VERSION() AS version, @@hostname AS hostname, DATABASE() AS base, CURRENT_USER() AS usuario, NOW() AS hora'
    )->fetch();
    $ms = round((microtime(true) - $inicio) * 1000, 1);
    $conectado = true;
    $tls = $pdo->query("SHOW SESSION STATUS WHERE Variable_name IN ('Ssl_version', 'Ssl_cipher')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $cifrado = !empty($tls['Ssl_cipher']) ? $tls['Ssl_version'] . ' · ' . $tls['Ssl_cipher'] : null;

    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tabla) {
        $tablas[$tabla] = (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $tabla) . '`')->fetchColumn();
    }

    if (isset($tablas['usuarios'])) {
        $usuarios = $pdo->query(
            'SELECT ID_USUARIO, NOMBRES, CIUDAD, ROL FROM usuarios ORDER BY ID_USUARIO DESC LIMIT 5'
        )->fetchAll();
    }
} catch (PDOException $ex) {
    $error = $ex->getMessage();
}

$instancia = [
    'ID de la instancia'     => metadatoEc2('instance-id'),
    'Tipo de instancia'      => metadatoEc2('instance-type'),
    'Zona de disponibilidad' => metadatoEc2('placement/availability-zone'),
    'IP pública'             => metadatoEc2('public-ipv4'),
    'IP privada'             => metadatoEc2('local-ipv4'),
];
$enAws = $instancia['ID de la instancia'] !== null;
$esRds = stripos(DB_HOST, '.rds.amazonaws.com') !== false;

http_response_code($conectado ? 200 : 503);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prueba de conexión - Pet Friend</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 900px;">
    <h1 class="h3 mb-1">Pet Friend · Prueba de conexión a la base de datos</h1>
    <p class="text-muted">Consulta en vivo. Recargue la página después de registrar un usuario o publicar para ver cambiar los conteos.</p>

    <?php if ($conectado): ?>
        <div class="alert alert-success fs-5">
            ✅ Conexión exitosa a la base de datos en <?= e($ms) ?> ms
        </div>
    <?php else: ?>
        <div class="alert alert-danger fs-5">
            ❌ No se pudo conectar a la base de datos
            <div class="small mt-2"><code><?= e($error) ?></code></div>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Servidor de aplicación (EC2)</div>
                <table class="table table-sm mb-0">
                    <?php if ($enAws): ?>
                        <?php foreach ($instancia as $nombre => $valor): ?>
                            <tr><th class="ps-3"><?= e($nombre) ?></th><td><?= e($valor ?? '—') ?></td></tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td class="ps-3 text-muted">Este servidor no es una instancia de AWS (entorno local).</td></tr>
                    <?php endif; ?>
                    <tr><th class="ps-3">Nombre del equipo</th><td><?= e(gethostname()) ?></td></tr>
                    <tr><th class="ps-3">Servidor web</th><td><?= e($_SERVER['SERVER_SOFTWARE'] ?? 'desconocido') ?></td></tr>
                    <tr><th class="ps-3">PHP</th><td><?= e(PHP_VERSION) ?></td></tr>
                </table>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Base de datos</div>
                <table class="table table-sm mb-0">
                    <tr><th class="ps-3">Host (punto de enlace)</th><td class="text-break"><?= e(DB_HOST) ?></td></tr>
                    <tr><th class="ps-3">Puerto</th><td><?= e(DB_PORT) ?></td></tr>
                    <tr><th class="ps-3">Tipo</th><td><?= $esRds ? 'Amazon RDS (servicio administrado)' : (in_array(DB_HOST, ['localhost', '127.0.0.1'], true) ? 'Motor instalado en el mismo servidor' : 'Servidor remoto') ?></td></tr>
                    <?php if ($conectado): ?>
                        <tr><th class="ps-3">Motor y versión</th><td><?= e($servidor['version']) ?></td></tr>
                        <tr><th class="ps-3">Nombre del servidor de BD</th><td class="text-break"><?= e($servidor['hostname']) ?></td></tr>
                        <tr><th class="ps-3">Base de datos</th><td><?= e($servidor['base']) ?></td></tr>
                        <tr><th class="ps-3">Conexión cifrada</th><td><?= $cifrado ? '🔒 ' . e($cifrado) : 'No (sin TLS)' ?></td></tr>
                        <tr><th class="ps-3">Usuario conectado</th><td class="text-break"><?= e($servidor['usuario']) ?></td></tr>
                        <tr><th class="ps-3">Hora del servidor de BD</th><td><?= e($servidor['hora']) ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <?php if ($conectado): ?>
        <div class="row g-3 mt-1">
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header fw-bold">Tablas y cantidad de registros</div>
                    <table class="table table-sm table-striped mb-0">
                        <?php if (!$tablas): ?>
                            <tr><td class="ps-3 text-danger">La base no tiene tablas: falta importar db/schema.sql</td></tr>
                        <?php endif; ?>
                        <?php foreach ($tablas as $tabla => $total): ?>
                            <tr><td class="ps-3"><?= e($tabla) ?></td><td class="text-end pe-3 fw-bold"><?= e($total) ?></td></tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header fw-bold">Últimos usuarios registrados</div>
                    <table class="table table-sm table-striped mb-0">
                        <tr><th class="ps-3">ID</th><th>Nombre</th><th>Ciudad</th><th>Rol</th></tr>
                        <?php if (!$usuarios): ?>
                            <tr><td colspan="4" class="ps-3 text-muted">Aún no hay usuarios. Regístrese y recargue esta página.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td class="ps-3"><?= e($u['ID_USUARIO']) ?></td>
                                <td><?= e($u['NOMBRES']) ?></td>
                                <td><?= e($u['CIUDAD']) ?></td>
                                <td><?= e($u['ROL']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <p class="mt-4">
        <a class="btn btn-primary" href="/petfriend/public/auth/login">Ir a la aplicación</a>
        <a class="btn btn-outline-secondary" href="">Recargar</a>
    </p>
</div>
</body>
</html>
