<?php
class Database {
    private $host;
    private $porta;
    private $base;
    private $utilizador;
    private $password;

    public function __construct() {
        // Permite configurar por variáveis de ambiente (útil para testes).
        $this->host = getenv("DB_HOST") !== false ? getenv("DB_HOST") : "localhost";
        $this->porta = getenv("DB_PORT") !== false ? getenv("DB_PORT") : "3306";
        $this->base = getenv("DB_NAME") !== false ? getenv("DB_NAME") : "apoia";
        $this->utilizador = getenv("DB_USER") !== false ? getenv("DB_USER") : "root";
        $this->password = getenv("DB_PASS") !== false ? getenv("DB_PASS") : "";
    }

    public function getConnection() {
        try {
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->porta
                 . ";dbname=" . $this->base . ";charset=utf8mb4";
            $db = new PDO($dsn, $this->utilizador, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return $db;
        } catch (PDOException $e) {
            die("Erro na ligação à base de dados: " . $e->getMessage());
        }
    }
}
