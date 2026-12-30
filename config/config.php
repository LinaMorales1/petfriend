<?php
/**
 * Configuración de la base de datos.
 *
 * Orden de prioridad de cada valor:
 *   1. Variable de entorno (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS).
 *   2. Archivo config/config.local.php (no se versiona; lo crea el script de
 *      despliegue en el servidor con las credenciales reales).
 *   3. Valores por defecto de desarrollo local (XAMPP).
 *
 * Así la misma aplicación funciona en XAMPP y en AWS (EC2 + RDS) sin tocar
 * el código ni subir contraseñas al repositorio.
 */
$localFile = __DIR__ . '/config.local.php';
$local = file_exists($localFile) ? (array) require $localFile : [];

$defaults = [
    'DB_HOST' => 'localhost',
    'DB_PORT' => '3306',
    'DB_NAME' => 'pet_friend',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    // Ruta del certificado de la autoridad (CA) para cifrar la conexión con TLS.
    // Amazon RDS exige conexiones cifradas; en local se deja vacío.
    'DB_SSL_CA' => '',
];

foreach ($defaults as $key => $default) {
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        $value = $env;
    } elseif (array_key_exists($key, $local)) {
        $value = $local[$key];
    } else {
        $value = $default;
    }
    define($key, (string) $value);
}
