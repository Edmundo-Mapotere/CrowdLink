<?php
require_once dirname(__DIR__, 2) . '/dao/UtilizadorDAO.php';
require_once dirname(__DIR__, 2) . '/model/Utilizador.php';
require_once __DIR__ . '/../helpers/ValidarDados.php';

class UtilizadorService {
    use ValidarDados;

    private $dao;

    public function __construct() {
        $this->dao = new UtilizadorDAO();
    }

    // CREATE: só criador ou apoiador (o administrador insere-se à mão no SQL)
    public function registar($nome, $email, $password, $tipo) {
        if ($this->texto($nome, 100)
            && $this->emailObrigatorio($email)
            && $this->passwordValida($password)
            && ($tipo == 'criador' || $tipo == 'apoiador')) {

            if ($this->dao->existeEmail($email)) {
                throw new Exception("Este email já está registado.");
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $utilizador = new Utilizador(null, $nome, $email, $hash, 'activo', null);
            return $this->dao->registar($utilizador, $tipo);
        }
        return false;
    }

    // Devolve o objecto (Administrador, Criador ou Apoiador). A sessão é feita no ficheiro que chama.
    public function login($email, $password) {
        $utilizador = $this->dao->buscarPorEmail($email);

        if ($utilizador == null || !password_verify($password, $utilizador->getPassword())) {
            throw new Exception("Email ou password incorrectos.");
        }
        if ($utilizador->getEstado() != 'activo') {
            throw new Exception("Esta conta está bloqueada.");
        }
        return $utilizador;
    }

    // READ
    public function buscarPorId($id) {
        return $this->dao->buscarPorId((int) $id);
    }

    public function listar($pesquisa = null) {
        return $this->dao->getAll($pesquisa);
    }

    // UPDATE: perfil
    public function editarPerfil($id, $nome, $email) {
        if ($id > 0 && $this->texto($nome, 100) && $this->emailObrigatorio($email)) {
            if ($this->dao->existeEmailOutro($email, $id)) {
                throw new Exception("Este email já está a ser usado por outra conta.");
            }
            return $this->dao->atualizarPerfil($id, $nome, $email);
        }
        return false;
    }

    // UPDATE: password
    public function alterarPassword($id, $passwordActual, $passwordNova) {
        $utilizador = $this->dao->buscarPorId((int) $id);

        if ($utilizador == null || !password_verify($passwordActual, $utilizador->getPassword())) {
            throw new Exception("A password actual está incorrecta.");
        }
        if (!$this->passwordValida($passwordNova)) {
            return false;
        }
        $hash = password_hash($passwordNova, PASSWORD_DEFAULT);
        return $this->dao->atualizarPassword($id, $hash);
    }

    // Recuperação de password: gera um link de uso único para contas activas
    public function solicitarRecuperacaoPassword($email, $urlBase) {
        $generico = ["link" => null, "enviado" => false, "expiraEmMinutos" => null];
        $email = trim((string) $email);
        if (!$this->emailObrigatorio($email)) {
            return $generico;
        }

        $utilizador = $this->dao->buscarPorEmail($email);
        if ($utilizador === null || $utilizador->getEstado() !== "activo") {
            return $generico;
        }

        $minutos = max(5, (int) configRecuperacao("validadeMinutos", 30));
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash("sha256", $token);
        $expiraEm = date("Y-m-d H:i:s", time() + $minutos * 60);

        if (!$this->dao->substituirTokenRecuperacao((int) $utilizador->getIdUtilizador(), $tokenHash, $expiraEm)) {
            return $generico;
        }

        $link = rtrim((string) $urlBase, "/") . "/frontend/redefinir-password.html?token=" . rawurlencode($token);
        $entrega = enviarEmailRecuperacaoPassword($utilizador->getNome(), $utilizador->getEmail(), $link, $minutos);

        return [
            "link" => !empty($entrega["exporLink"]) ? $link : null,
            "enviado" => !empty($entrega["enviado"]),
            "expiraEmMinutos" => $minutos,
        ];
    }

    public function validarTokenRecuperacao($token) {
        $token = trim((string) $token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        return $this->dao->recuperacaoValida(hash("sha256", $token));
    }

    public function redefinirPasswordComToken($token, $passwordNova) {
        $token = trim((string) $token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token) || !$this->passwordValida($passwordNova)) {
            return false;
        }
        $novoHash = password_hash($passwordNova, PASSWORD_DEFAULT);
        return $this->dao->redefinirPasswordPorToken(hash("sha256", $token), $novoHash);
    }

    // UPDATE: activar e bloquear (administrador)
    public function activar($id) {
        return $this->dao->mudarEstado((int) $id, 'activo');
    }

    public function bloquear($id) {
        return $this->dao->mudarEstado((int) $id, 'bloqueado');
    }

    // DELETE (administrador)
    public function apagarUtilizador($id) {
        if ($id > 0) {
            if ($this->dao->temRegistos($id)) {
                throw new Exception("Não é possível remover este utilizador pois tem campanhas ou doações. Bloqueie a conta.");
            }
            return $this->dao->delete($id);
        }
        return false;
    }
}
