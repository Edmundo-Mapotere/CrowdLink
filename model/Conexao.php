<?php
/* =========================================================
   Apoia — Ligação à base de dados (PDO/MySQL)
   Altere as constantes abaixo para a sua instalação.
   ========================================================= */

class Conexao
{
    private const HOST = "localhost";
    private const BASE = "apoia";
    private const UTILIZADOR = "root";
    private const PASSWORD = "";

    private static $instancia = null;

    public static function obter()
    {
        if (self::$instancia === null) {
            $dsn = "mysql:host=" . self::HOST . ";dbname=" . self::BASE . ";charset=utf8mb4";
            self::$instancia = new PDO($dsn, self::UTILIZADOR, self::PASSWORD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instancia;
    }
}
