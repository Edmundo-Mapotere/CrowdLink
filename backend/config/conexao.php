<?php
/* Ligação à base de dados (PDO/MySQL).
   Configuração por variáveis de ambiente (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
   ou, para desenvolvimento local, em backend/config/conexao.local.php (ignorado pelo Git). */

class Database
{
    private function valor($nome, $porOmissao = "")
    {
        $valor = getenv($nome);
        if (($valor === false || $valor === "") && isset($_SERVER[$nome])) {
            $valor = $_SERVER[$nome];
        }
        if (($valor === false || $valor === "") && isset($_ENV[$nome])) {
            $valor = $_ENV[$nome];
        }
        return is_string($valor) && $valor !== "" ? $valor : $porOmissao;
    }

    public function getConnection()
    {
        $config = [
            "host" => $this->valor("DB_HOST", "127.0.0.1"),
            "port" => (int) $this->valor("DB_PORT", "3306"),
            "name" => $this->valor("DB_NAME", "apoia"),
            "user" => $this->valor("DB_USER", ""),
            "pass" => $this->valor("DB_PASS", ""),
        ];

        $local = __DIR__ . "/conexao.local.php";
        if (is_file($local)) {
            $extra = require $local;
            if (is_array($extra)) {
                $config = array_merge($config, $extra);
            }
        }

        $dsn = "mysql:host=" . $config["host"]
            . ";port=" . (int) $config["port"]
            . ";dbname=" . $config["name"]
            . ";charset=utf8mb4";

        return new PDO($dsn, (string) $config["user"], (string) $config["pass"], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
