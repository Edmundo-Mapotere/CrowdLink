<?php
/* Validações comuns aos controllers */
trait ValidarDados {

    /* Texto obrigatório com limite de caracteres */
    protected function texto($valor, $max = 255) {
        if (!is_string($valor)) {
            return false;
        }
        $valor = trim($valor);
        return $valor !== "" && mb_strlen($valor) <= $max;
    }

    /* E-mail obrigatório e válido */
    protected function emailObrigatorio($email) {
        return filter_var(trim((string) $email), FILTER_VALIDATE_EMAIL) !== false;
    }

    /* Password com pelo menos 6 caracteres */
    protected function passwordValida($password) {
        return is_string($password) && strlen($password) >= 6;
    }

    /* Número maior que zero */
    protected function numeroPositivo($valor) {
        return is_numeric($valor) && $valor > 0;
    }

    /* Data no formato AAAA-MM-DD */
    protected function dataValida($data) {
        return is_string($data)
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) === 1
            && strtotime($data) !== false;
    }

    /* Valor dentro de uma lista de opções permitidas */
    protected function opcao($valor, array $permitidas) {
        return in_array($valor, $permitidas, true);
    }
}
