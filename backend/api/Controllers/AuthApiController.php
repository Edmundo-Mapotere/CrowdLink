<?php
class AuthApiController {
    public function me() {
        return ["utilizador" => utilizadorApi(), "csrf" => csrfApi()];
    }

    public function entrar($dados) {
        limitarApi("login", 20, 300);
        $email = trim((string) valor($dados, "email", ""));
        $password = (string) valor($dados, "password", "");

        if ($email === "" || $password === "") {
            falha("Indique o e-mail e a password.", 422, [
                "email" => $email === "" ? "O e-mail é obrigatório." : null,
                "password" => $password === "" ? "A password é obrigatória." : null,
            ]);
        }

        try {
            $conta = (new UtilizadorService())->login($email, $password);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 401);
        }

        iniciarSessaoApi($conta);
        return ["utilizador" => utilizadorApi(), "csrf" => csrfApi()];
    }

    public function registo($dados) {
        $nome = exigirTexto($dados, "nome", "Nome", 100);
        $email = exigirEmail($dados, "email");
        $password = (string) valor($dados, "password", "");
        $tipo = (string) valor($dados, "tipo", "");
        $termos = booleano($dados, "termos", false);

        if (!$termos) {
            falha("Tem de aceitar os termos de utilização.", 422, ["termos" => "Aceite os termos para continuar."]);
        }
        if (!in_array($tipo, ["criador", "apoiador"], true)) {
            falha("Escolha o tipo de conta.", 422, ["tipo" => "Escolha criador ou apoiador."]);
        }
        if (strlen($password) < 8) {
            falha("A password deve ter pelo menos 8 caracteres.", 422, ["password" => "Mínimo de 8 caracteres."]);
        }

        try {
            $resultado = (new UtilizadorService())->registar($nome, $email, $password, $tipo);
            if ($resultado === false) {
                falha("Não foi possível criar a conta. Verifique os dados.", 422);
            }
            $conta = (new UtilizadorService())->login($email, $password);
        } catch (Exception $ex) {
            falha($ex->getMessage(), 422);
        }

        iniciarSessaoApi($conta);
        return ["utilizador" => utilizadorApi(), "csrf" => csrfApi()];
    }

    public function recuperarPassword($dados) {
        limitarApi("recuperacao", 5, 900);
        $email = exigirEmail($dados, "email");

        try {
            (new UtilizadorService())->solicitarRecuperacaoPassword($email, urlBaseRecuperacao());
        } catch (Throwable $ex) {
            error_log("Recuperação de password: " . $ex->getMessage());
        }

        return [
            "mensagem" => "Se existir uma conta activa com este e-mail, enviámos instruções para redefinir a password. Verifique a caixa de entrada e a pasta de spam.",
        ];
    }

    public function validarToken($dados) {
        $token = (string) valor($dados, "token", "");
        return ["valido" => (new UtilizadorService())->validarTokenRecuperacao($token)];
    }

    public function redefinirPassword($dados) {
        $token = trim((string) valor($dados, "token", ""));
        $passwordNova = (string) valor($dados, "passwordNova", "");
        $passwordConfirma = (string) valor($dados, "passwordConfirma", "");
        $service = new UtilizadorService();

        if (!$service->validarTokenRecuperacao($token)) {
            falha("O link de recuperação é inválido ou expirou. Peça um novo link.", 422, [
                "token" => "Link inválido ou expirado.",
            ]);
        }
        if (strlen($passwordNova) < 8) {
            falha("A nova password deve ter pelo menos 8 caracteres.", 422, [
                "passwordNova" => "Mínimo de 8 caracteres.",
            ]);
        }
        if ($passwordNova !== $passwordConfirma) {
            falha("A nova password e a confirmação não coincidem.", 422, [
                "passwordConfirma" => "Não coincide.",
            ]);
        }

        if (!$service->redefinirPasswordComToken($token, $passwordNova)) {
            falha("O link de recuperação é inválido ou expirou. Peça um novo link.", 422, [
                "token" => "Link inválido ou expirado.",
            ]);
        }

        limparSessaoApi();
        return ["mensagem" => "Password redefinida com sucesso."];
    }

    public function sair() {
        limparSessaoApi();
        return null;
    }
}
