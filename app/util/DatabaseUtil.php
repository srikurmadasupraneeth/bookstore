<?php
if (array_key_exists('__firebase_config', $GLOBALS)) {
    $firebaseConfig = json_decode($GLOBALS['__firebase_config'], true) ?? [];
} else {
    $firebaseConfig = [];
}
$isCanvasEnvironment = !empty($firebaseConfig);

class DatabaseUtil {
    private static $instance = null;
    private $conn;

    private $host = 'localhost';
    private $db_name = 'bookstore_db';
    private $username = 'root';
    private $password = ''; 

    private function __construct() {
        $this->conn = null;
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,    
                PDO::ATTR_EMULATE_PREPARES   => false,                 
            ];
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $exception) {
            die("Connection error: " . $exception->getMessage());
        }
    }

    private function __clone() {}

    public static function getConnection() {
        if (self::$instance === null) {
            self::$instance = new DatabaseUtil();
        }
        return self::$instance->conn;
    }
}

function sendJsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}