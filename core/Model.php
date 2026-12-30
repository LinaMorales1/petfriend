<?php
class Model
{
    protected static $db;

    protected function getDB()
    {
        if (self::$db) {
            return self::$db;
        }

        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            // Conexión cifrada (TLS) y verificación del certificado del servidor.
            if (DB_SSL_CA !== '') {
                $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
            }
            self::$db = new PDO($dsn, DB_USER, DB_PASS, $options);
            return self::$db;
        } catch (PDOException $e) {
            die("Error en la conexión: " . $e->getMessage());
        }
    }
}
