<?php
/* Ligação à base de dados (PDO/MySQL). */

class Database
{
    public function getConnection()
    {
        $dsn = "mysql:host=127.0.0.1;port=3306;dbname=apoia;charset=utf8mb4";

        return new PDO($dsn, "root", "846533793", [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
