<?php
/**
 * La Chingada - Conexión a Base de Datos
 * Singleton PDO con reconexión automática y manejo de errores
 */

class Database {
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    private function __construct() {}

    /**
     * Obtener instancia única de la base de datos (Singleton)
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtener conexión PDO
     */
    public function getConnection(): PDO {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Establecer conexión con la base de datos
     */
    private function connect(): void {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // No exponer detalles de la BD en producción
            error_log('Error de conexión BD: ' . $e->getMessage());
            die('Error de conexión con la base de datos. Por favor intenta más tarde.');
        }
    }

    /**
     * Prevenir clonación del Singleton
     */
    private function __clone() {}
}

/**
 * Función helper para obtener la conexión PDO directamente
 */
function db(): PDO {
    return Database::getInstance()->getConnection();
}

/**
 * Ejecutar una consulta con parámetros y retornar todos los resultados
 */
function dbQuery(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Ejecutar una consulta y retornar un solo registro
 */
function dbQueryOne(string $sql, array $params = []): ?array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Ejecutar una consulta INSERT/UPDATE/DELETE
 * Retorna el número de filas afectadas
 */
function dbExecute(string $sql, array $params = []): int {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Insertar un registro y retornar el ID insertado
 */
function dbInsert(string $sql, array $params = []): string {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return db()->lastInsertId();
}
