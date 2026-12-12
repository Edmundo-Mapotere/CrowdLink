<?php
require_once __DIR__ . '/../dao/UtilizadorDAO.php';
require_once __DIR__ . '/../model/Utilizador.php';
require_once __DIR__ . '/ValidarDados.php';

class UtilizadorController {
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
