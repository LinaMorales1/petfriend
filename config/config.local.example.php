<?php
/**
 * Ejemplo de configuración del servidor.
 *
 * Copiar como config/config.local.php (ese archivo NO se sube a git) y poner
 * los datos reales. En AWS, DB_HOST es el "punto de enlace" (endpoint) de la
 * instancia de Amazon RDS, o "localhost" si MariaDB corre en la misma EC2.
 */
return [
    'DB_HOST' => 'petfriend-db.xxxxxxxxxxxx.us-east-1.rds.amazonaws.com',
    'DB_PORT' => '3306',
    'DB_NAME' => 'pet_friend',
    'DB_USER' => 'petfriend',
    'DB_PASS' => 'CAMBIAR_ESTA_CLAVE',
    // Certificados de Amazon RDS (los descarga deploy/aws/provision.sh).
    'DB_SSL_CA' => '/etc/ssl/certs/rds-global-bundle.pem',
];
