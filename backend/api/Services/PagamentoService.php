<?php
require_once dirname(__DIR__, 2) . '/dao/PagamentoDAO.php';
require_once dirname(__DIR__, 2) . '/dao/DoacaoDAO.php';
require_once dirname(__DIR__, 2) . '/dao/CampanhaDAO.php';
require_once dirname(__DIR__, 2) . '/model/Pagamento.php';
require_once dirname(__DIR__, 2) . '/dao/UtilizadorDAO.php';

class PagamentoService {
    private $pagamentos;
    private $doacoes;
    private $campanhas;

    public function __construct() {
        $this->pagamentos = new PagamentoDAO();
        $this->doacoes = new DoacaoDAO();
        $this->campanhas = new CampanhaDAO();
    }

    public function buscarPorDoacao($idDoacao) {
        return $this->pagamentos->buscarPorDoacao((int) $idDoacao);
    }

    /* Cria a doação pendente e inicia a cobrança mobile money (ePay ou simulação local). */
    public function iniciarDoacaoMobile(
        $idApoiador,
        $idCampanha,
        $idMetodoPagamento,
        $valor,
        $anonima,
        $metodoCodigo,
        $telefone,
        $nomeDoador = "",
        $emailDoador = ""
    ) {
        $modo = pagamentoModoActivo();
        if ($modo === "epay" && pagamentoUrlBasePublica() === "") {
            throw new ApiException("Os pagamentos online não estão configurados: defina a URL pública nos pagamentos.", 503);
        }

        if (!$this->doacoes->aceitaDoacoes($idCampanha)) {
            throw new ApiException("Esta campanha já não está a receber doações (encerrada, suspensa ou fora do prazo).", 422);
        }

        $validacao = pagamentoValidarTelefone($metodoCodigo, $telefone);
        if (empty($validacao["ok"])) {
            throw new ApiException($validacao["erro"], 422, ["telefone" => $validacao["erro"]]);
        }
        $telefoneNormalizado = $validacao["telefone"];

        $tecto = pagamentoTecto($metodoCodigo);
        if ((float) $valor > $tecto) {
            $nomeMetodo = pagamentoNomeMetodo($metodoCodigo);
            $mensagem = "O valor máximo por pagamento em " . $nomeMetodo . " é " . number_format($tecto, 2, ",", ".") . " MT.";
            throw new ApiException($mensagem, 422, ["valor" => $mensagem]);
        }

        $servicoDoacoes = new DoacaoService();
        try {
            $idDoacao = $servicoDoacoes->criarPendente(
                (int) $idApoiador,
                (int) $idCampanha,
                (int) $idMetodoPagamento,
                (float) $valor,
                (bool) $anonima
            );
        } catch (ApiException $ex) {
            throw $ex;
        } catch (Exception $ex) {
            throw new ApiException($ex->getMessage(), 422);
        }
        if ($idDoacao === false || (int) $idDoacao <= 0) {
            throw new ApiException("Não foi possível registar a doação. Verifique os dados indicados.", 422);
        }
        $idDoacao = (int) $idDoacao;

        $agora = date("Y-m-d H:i:s");
        $referencia = "DOA-" . str_pad((string) $idDoacao, 8, "0", STR_PAD_LEFT) . "-" . strtoupper(bin2hex(random_bytes(4)));
        $pagamento = new Pagamento(
            null,
            $idDoacao,
            $modo,
            $referencia,
            null,
            $metodoCodigo,
            $telefoneNormalizado,
            "pendente",
            null,
            null,
            null,
            $agora,
            $agora,
            null
        );
        $idPagamento = $this->pagamentos->criar($pagamento);
        if ($idPagamento === false || (int) $idPagamento <= 0) {
            $this->doacoes->marcarFalhada($idDoacao);
            throw new ApiException("Não foi possível iniciar o pagamento. Tente novamente.", 500);
        }
        $idPagamento = (int) $idPagamento;

        if ($modo === "simulado") {
            $idTransacao = "sim_" . $idDoacao . "_" . bin2hex(random_bytes(5));
            $this->pagamentos->registarTransacao($idPagamento, $idTransacao, null, $metodoCodigo, $telefoneNormalizado, "simulado");
            $pag = $this->pagamentos->buscarPorId($idPagamento);
            $atraso = max(1, (int) configPagamentos("simuladoAtrasoSegundos", 5));
            return $this->respostaInicio(
                $pag,
                $idDoacao,
                (int) configPagamentos("intervaloPollingSegundos", 5),
                $atraso,
                "Modo de simulação local: o pagamento será confirmado automaticamente dentro de alguns segundos."
            );
        }

        return $this->iniciarEpay($idPagamento, $idDoacao, $idCampanha, $valor, $metodoCodigo, $telefoneNormalizado, $nomeDoador, $emailDoador);
    }

    private function iniciarEpay($idPagamento, $idDoacao, $idCampanha, $valor, $metodoCodigo, $telefone, $nomeDoador, $emailDoador) {
        if (pagamentoUrlBasePublica() === "") {
            throw new ApiException("Os pagamentos online não estão configurados: defina a URL pública nos pagamentos.", 503);
        }
        $campanha = $this->campanhas->buscarPorId($idCampanha);
        $tituloCampanha = $campanha === null ? ("Campanha #" . (int) $idCampanha) : $campanha->getTitulo();
        $descricao = mb_substr("Doação: " . $tituloCampanha, 0, 255);
        $pagamento = $this->pagamentos->buscarPorId($idPagamento);
        $referencia = $pagamento === null ? ("DOA-" . $idDoacao) : $pagamento->getReferenciaExterna();

        $payload = [
            "amount" => round((float) $valor, 2),
            "currency" => "MZN",
            "description" => $descricao,
            "external_reference" => $referencia,
            "metadata" => [
                "idDoacao" => (string) $idDoacao,
                "idCampanha" => (string) $idCampanha,
            ],
        ];
        $nomeDoador = trim((string) $nomeDoador);
        if ($nomeDoador !== "") {
            $payload["customer_name"] = $nomeDoador;
        }
        $emailDoador = trim((string) $emailDoador);
        if ($emailDoador !== "" && filter_var($emailDoador, FILTER_VALIDATE_EMAIL) !== false) {
            $payload["customer_email"] = $emailDoador;
        }
        $retorno = pagamentoUrlRetorno($idCampanha);
        if ($retorno !== "") {
            $payload["return_url"] = $retorno;
            $payload["cancel_url"] = $retorno;
        }
        $callback = pagamentoCallbackUrl();
        if ($callback !== null && $callback !== "") {
            $payload["callback_url"] = $callback;
        }

        $criar = epayPedido(
            "POST",
            "/payments",
            $payload,
            "crowdlink-doacao-" . $idPagamento . "-create"
        );
        if (empty($criar["ok"])) {
            $mensagem = $this->mensagemErroProvedor($criar, "criar");
            $this->abortarPagamento($idPagamento, $idDoacao, $mensagem, "create_failed");
            throw new ApiException($mensagem, 502);
        }

        $dadosCriacao = is_array($criar["dados"]) ? $criar["dados"] : [];
        $idTransacao = trim((string) ($dadosCriacao["id"] ?? ""));
        if ($idTransacao === "") {
            $mensagem = "O serviço de pagamentos devolveu uma resposta inválida. Tente novamente.";
            $this->abortarPagamento($idPagamento, $idDoacao, $mensagem, "invalid_response");
            throw new ApiException($mensagem, 502);
        }
        $paymentUrl = isset($dadosCriacao["payment_url"]) ? (string) $dadosCriacao["payment_url"] : null;
        $this->pagamentos->registarTransacao($idPagamento, $idTransacao, $paymentUrl, $metodoCodigo, $telefone, "epay");

        $chargePayload = [
            "method" => $metodoCodigo,
            "phone" => $telefone,
        ];
        if (isset($payload["customer_name"])) {
            $chargePayload["customer_name"] = $payload["customer_name"];
        }
        if (isset($payload["customer_email"])) {
            $chargePayload["customer_email"] = $payload["customer_email"];
        }
        $ip = trim((string) ($_SERVER["REMOTE_ADDR"] ?? ""));
        if ($ip !== "" && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            $chargePayload["customer_ip"] = $ip;
        }

        $cobrar = epayPedido(
            "POST",
            "/payments/" . rawurlencode($idTransacao) . "/charge",
            $chargePayload,
            "crowdlink-doacao-" . $idPagamento . "-charge-1"
        );

        if (empty($cobrar["ok"])) {
            $http = (int) ($cobrar["http"] ?? 0);
            if ($http === 409) {
                /* Já existe um pedido de PIN em curso (ou o pagamento já foi pago):
                   mantém pendente e deixa o polling/status resolver o estado real. */
                $pag = $this->pagamentos->buscarPorId($idPagamento);
                return $this->respostaInicio(
                    $pag,
                    $idDoacao,
                    (int) configPagamentos("intervaloPollingSegundos", 5),
                    90,
                    "Já existe um pedido de confirmação em curso no telemóvel. Aguarde a confirmação."
                );
            }
            if (!empty($cobrar["rede"])) {
                /* A rede pode ter caído depois de a ePay aceitar o charge; não marca
                   como falhado: o estado real será confirmado por polling/consulta. */
                $pag = $this->pagamentos->buscarPorId($idPagamento);
                return $this->respostaInicio(
                    $pag,
                    $idDoacao,
                    (int) configPagamentos("intervaloPollingSegundos", 5),
                    90,
                    "O pedido foi enviado, mas não foi possível confirmar a resposta do serviço. Aguarde a confirmação no telemóvel."
                );
            }

            $mensagem = $this->mensagemErroProvedor($cobrar, "charge");
            $this->abortarPagamento($idPagamento, $idDoacao, $mensagem, "charge_failed");
            $campos = $this->mapearCamposErro(isset($cobrar["campos"]) && is_array($cobrar["campos"]) ? $cobrar["campos"] : []);
            if (count($campos) > 0) {
                throw new ApiException($mensagem, 422, $campos);
            }
            throw new ApiException($mensagem, 422);
        }

        $dadosCobranca = is_array($cobrar["dados"]) ? $cobrar["dados"] : [];
        $this->aplicarDadosProvedor($idPagamento, $dadosCobranca);
        if (isset($dadosCobranca["status"])) {
            $this->aplicarEstadoProvedor($idPagamento, $dadosCobranca);
        }

        $pag = $this->pagamentos->buscarPorId($idPagamento);
        $intervalo = isset($dadosCobranca["polling_interval"]) && (int) $dadosCobranca["polling_interval"] > 0
            ? (int) $dadosCobranca["polling_interval"]
            : (int) configPagamentos("intervaloPollingSegundos", 5);
        $restante = isset($dadosCobranca["remaining_seconds"]) ? (int) $dadosCobranca["remaining_seconds"] : 90;
        return $this->respostaInicio(
            $pag,
            $idDoacao,
            $intervalo,
            $restante,
            "Pedido enviado. Introduza o PIN no seu telemóvel para confirmar a doação."
        );
    }

    /* Consulta/actualiza o estado do pagamento de uma doação (usado pelo polling do site). */
    public function estadoDoacao($idDoacao) {
        $pagamento = $this->pagamentos->buscarPorDoacao($idDoacao);
        if ($pagamento === null) {
            return null;
        }

        $intervalo = max(1, (int) configPagamentos("intervaloPollingSegundos", 5));
        $restante = null;
        $aviso = null;

        if ($pagamento->getEstado() === "pendente") {
            if ($pagamento->getProvedor() === "simulado") {
                $resultado = $this->resultadoSimulado($pagamento);
                if ($resultado["estado"] === "pago") {
                    $this->pagamentos->confirmarPagamento($pagamento->getIdPagamento(), [
                        "telefone" => $pagamento->getTelefone(),
                        "metodo" => $pagamento->getMetodo(),
                    ]);
                } elseif ($resultado["estado"] === "falhado") {
                    $this->pagamentos->falharPagamento($pagamento->getIdPagamento(), "falhado", [
                        "codigoFalha" => $resultado["codigo"],
                        "mensagemFalha" => $resultado["mensagem"],
                        "telefone" => $pagamento->getTelefone(),
                        "metodo" => $pagamento->getMetodo(),
                    ]);
                } else {
                    $restante = $resultado["restante"];
                }
            } elseif ($pagamento->getProvedor() === "epay" && $pagamento->getIdTransacao() !== null && $pagamento->getIdTransacao() !== "") {
                $resposta = epayPedido("GET", "/payments/" . rawurlencode($pagamento->getIdTransacao()) . "/status");
                if (!empty($resposta["ok"]) && is_array($resposta["dados"])) {
                    $dados = $resposta["dados"];
                    $this->aplicarDadosProvedor($pagamento->getIdPagamento(), $dados);
                    $this->aplicarEstadoProvedor($pagamento->getIdPagamento(), $dados);
                    if (isset($dados["remaining_seconds"])) {
                        $restante = max(0, (int) $dados["remaining_seconds"]);
                    }
                    if (isset($dados["polling_interval"]) && (int) $dados["polling_interval"] > 0) {
                        $intervalo = (int) $dados["polling_interval"];
                    }
                } else {
                    $aviso = "Não foi possível consultar o estado do pagamento. Tente novamente.";
                }
            }
        }

        $pagamento = $this->pagamentos->buscarPorId($pagamento->getIdPagamento());
        $doacao = $this->doacoes->buscarPorId($idDoacao);
        return [
            "pagamento" => $pagamento,
            "doacao" => $doacao,
            "restanteSegundos" => $restante,
            "intervaloSegundos" => $intervalo,
            "aviso" => $aviso,
        ];
    }

    /* Processa o aviso assinado da ePay (callback_url). Devolve true se reconheceu o pagamento. */
    public function processarWebhook(array $dados) {
        $idTransacao = trim((string) ($dados["id"] ?? ""));
        $referencia = trim((string) ($dados["external_reference"] ?? ""));

        $pagamento = $idTransacao !== "" ? $this->pagamentos->buscarPorIdTransacao($idTransacao) : null;
        if ($pagamento === null && $referencia !== "") {
            $pagamento = $this->pagamentos->buscarPorReferenciaExterna($referencia);
        }
        if ($pagamento === null) {
            error_log("Webhook ePay: pagamento não encontrado (id=" . $idTransacao . ", ref=" . $referencia . ").");
            return false;
        }

        $doacao = $this->doacoes->buscarPorId($pagamento->getIdDoacao());
        if ($doacao === null) {
            return false;
        }

        $estadoProvedor = strtolower(trim((string) ($dados["status"] ?? "")));
        $estadoReconhecido = in_array($estadoProvedor, ["paid", "failed", "cancelled", "canceled"], true);
        if (array_key_exists("amount", $dados)) {
            if (!is_numeric($dados["amount"])
                || abs((float) $dados["amount"] - (float) $doacao->getValor()) > 0.009) {
                error_log("Webhook ePay: valor divergente para a doação #" . $doacao->getIdDoacao() . ".");
                return false;
            }
        } elseif ($estadoReconhecido) {
            error_log("Webhook ePay: valor em falta para a doação #" . $doacao->getIdDoacao() . ".");
            return false;
        }

        $referenciaRecebida = trim((string) ($dados["external_reference"] ?? ""));
        if ($referenciaRecebida !== "") {
            $referenciaEsperada = trim((string) $pagamento->getReferenciaExterna());
            if ($referenciaEsperada !== "" && !hash_equals($referenciaEsperada, $referenciaRecebida)) {
                error_log("Webhook ePay: referência divergente para a doação #" . $doacao->getIdDoacao() . ".");
                return false;
            }
        }
        if (isset($dados["metadata"]) && is_array($dados["metadata"])) {
            if (isset($dados["metadata"]["idDoacao"])
                && (string) $dados["metadata"]["idDoacao"] !== (string) $doacao->getIdDoacao()) {
                error_log("Webhook ePay: doação divergente no metadata.");
                return false;
            }
            if (isset($dados["metadata"]["idCampanha"])
                && (string) $dados["metadata"]["idCampanha"] !== (string) $doacao->getIdCampanha()) {
                error_log("Webhook ePay: campanha divergente no metadata.");
                return false;
            }
        }

        if ($idTransacao !== "") {
            $this->pagamentos->actualizarDadosProvedor($pagamento->getIdPagamento(), [
                "idTransacao" => $idTransacao,
            ]);
        }
        $this->aplicarDadosProvedor($pagamento->getIdPagamento(), $dados);
        $this->aplicarEstadoProvedor($pagamento->getIdPagamento(), $dados);
        return true;
    }

    private function aplicarEstadoProvedor($idPagamento, array $dados) {
        $status = strtolower(trim((string) ($dados["status"] ?? "")));
        if ($status === "") {
            return;
        }
        $actual = $this->pagamentos->buscarPorId($idPagamento);
        if ($actual === null || $actual->getEstado() !== "pendente") {
            return;
        }

        if ($status === "paid") {
            $this->pagamentos->confirmarPagamento($idPagamento, [
                "idTransacao" => isset($dados["id"]) ? (string) $dados["id"] : null,
                "metodo" => $this->metodoDeDados($dados),
                "telefone" => $this->telefoneDeDados($dados),
                "pagoEm" => pagamentoDataIsoParaMysql($dados["paid_at"] ?? null),
            ]);
            return;
        }

        if ($status === "failed") {
            $codigo = trim((string) ($dados["failure_code"] ?? $dados["failure_reason"] ?? ""));
            $original = $dados["failure_message"] ?? $dados["rejection_message"] ?? null;
            $mensagem = pagamentoMensagemFalhaProvedor($codigo, $original);
            $this->pagamentos->falharPagamento($idPagamento, "falhado", [
                "idTransacao" => isset($dados["id"]) ? (string) $dados["id"] : null,
                "codigoFalha" => $codigo !== "" ? $codigo : "unknown",
                "mensagemFalha" => $mensagem,
                "metodo" => $this->metodoDeDados($dados),
                "telefone" => $this->telefoneDeDados($dados),
            ]);
            return;
        }

        if ($status === "cancelled" || $status === "canceled") {
            $this->pagamentos->falharPagamento($idPagamento, "cancelado", [
                "idTransacao" => isset($dados["id"]) ? (string) $dados["id"] : null,
                "codigoFalha" => "cancelled",
                "mensagemFalha" => "O pagamento foi cancelado.",
                "metodo" => $this->metodoDeDados($dados),
                "telefone" => $this->telefoneDeDados($dados),
            ]);
        }
    }

    private function aplicarDadosProvedor($idPagamento, array $dados) {
        $campos = [];
        if (isset($dados["payment_type"]) && is_string($dados["payment_type"])) {
            $metodo = pagamentoMetodoCodigo($dados["payment_type"]);
            if ($metodo !== null) {
                $campos["metodo"] = $metodo;
            }
        }
        $telefone = $this->telefoneDeDados($dados);
        if ($telefone !== null) {
            $campos["telefone"] = $telefone;
        }
        if (isset($dados["payment_url"]) && is_string($dados["payment_url"]) && $dados["payment_url"] !== "") {
            $campos["paymentUrl"] = $dados["payment_url"];
        }
        if (count($campos) > 0) {
            $this->pagamentos->actualizarDadosProvedor($idPagamento, $campos);
        }
    }

    private function metodoDeDados(array $dados) {
        $tipos = [];
        if (isset($dados["payment_type"]) && is_string($dados["payment_type"])) {
            $tipos[] = $dados["payment_type"];
        }
        if (isset($dados["payment_method"]) && is_string($dados["payment_method"])) {
            $tipos[] = $dados["payment_method"];
        }
        foreach ($tipos as $tipo) {
            $codigo = pagamentoMetodoCodigo($tipo);
            if ($codigo !== null) {
                return $codigo;
            }
        }
        return null;
    }

    private function telefoneDeDados(array $dados) {
        $candidato = null;
        if (isset($dados["phone"]) && is_string($dados["phone"])) {
            $candidato = $dados["phone"];
        } elseif (isset($dados["customer"]) && is_array($dados["customer"]) && isset($dados["customer"]["phone"])) {
            $candidato = (string) $dados["customer"]["phone"];
        } elseif (isset($dados["buyer"]) && is_array($dados["buyer"]) && isset($dados["buyer"]["phone"])) {
            $candidato = (string) $dados["buyer"]["phone"];
        }
        if ($candidato === null) {
            return null;
        }
        $normalizado = pagamentoNormalizarTelefone($candidato);
        return $normalizado !== null ? $normalizado : trim((string) $candidato);
    }

    private function resultadoSimulado(Pagamento $pagamento) {
        $atraso = max(1, (int) configPagamentos("simuladoAtrasoSegundos", 5));
        $criado = strtotime((string) $pagamento->getCriadoEm());
        if ($criado === false) {
            $criado = time();
        }
        $decorrido = time() - $criado;
        if ($decorrido < $atraso) {
            return [
                "estado" => "pendente",
                "restante" => max(0, $atraso - $decorrido),
            ];
        }

        $telefone = preg_replace('/\D+/', '', (string) $pagamento->getTelefone());
        $sufixo = strlen($telefone) >= 7 ? substr($telefone, -7) : "";
        $falhas = [
            "0000001" => ["customer_timeout", "O pagamento não foi confirmado no telemóvel a tempo."],
            "0000002" => ["insufficient_funds", "Saldo insuficiente ou PIN incorrecto. Pagamento recusado."],
            "0000003" => ["operator_error", "Erro do sistema da operadora. Tente novamente."],
            "0000004" => ["customer_cancelled", "O pagamento foi cancelado no telemóvel."],
        ];
        if (isset($falhas[$sufixo])) {
            return [
                "estado" => "falhado",
                "codigo" => $falhas[$sufixo][0],
                "mensagem" => $falhas[$sufixo][1],
            ];
        }
        return ["estado" => "pago"];
    }

    private function respostaInicio(Pagamento $pagamento, $idDoacao, $intervalo, $restante, $mensagem) {
        return [
            "id" => (int) $idDoacao,
            "estado" => "pendente",
            "pagamento" => pagamentoApi($pagamento),
            "pollingInterval" => max(1, (int) $intervalo),
            "remainingSeconds" => $restante === null ? null : max(0, (int) $restante),
            "mensagem" => $mensagem,
            "simulado" => $pagamento->getProvedor() === "simulado",
        ];
    }

    private function abortarPagamento($idPagamento, $idDoacao, $mensagem, $codigo) {
        if ((int) $idPagamento > 0) {
            $this->pagamentos->falharPagamento($idPagamento, "falhado", [
                "codigoFalha" => $codigo,
                "mensagemFalha" => $mensagem,
            ]);
        } else {
            $this->doacoes->marcarFalhada($idDoacao);
        }
    }

    private function mensagemErroProvedor(array $resposta, $contexto) {
        $http = (int) ($resposta["http"] ?? 0);
        $rede = !empty($resposta["rede"]);
        if ($rede) {
            return "Não foi possível contactar o serviço de pagamentos. Verifique a ligação e tente novamente.";
        }
        if ($http === 401 || $http === 403) {
            return "O serviço de pagamentos recusou a configuração da conta ePay. Contacte a administração.";
        }
        if ($http === 429) {
            return "Demasiados pedidos de pagamento. Aguarde um momento e tente novamente.";
        }
        if ($http === 503) {
            return "O serviço de pagamentos está temporariamente indisponível. Tente novamente mais tarde.";
        }
        $mensagem = trim((string) ($resposta["erro"] ?? ""));
        if ($mensagem !== "" && in_array($http, [400, 409, 422], true)) {
            return $mensagem;
        }
        if ($contexto === "charge") {
            return "Não foi possível enviar o pedido de pagamento para o telemóvel. Verifique o número e tente novamente.";
        }
        return "Não foi possível iniciar o pagamento online. Tente novamente.";
    }

    private function mapearCamposErro(array $camposProvedor) {
        $mapa = [
            "phone" => "telefone",
            "method" => "idMetodoPagamento",
            "amount" => "valor",
            "customer_email" => "email",
            "email" => "email",
        ];
        $resultado = [];
        foreach ($camposProvedor as $campo => $mensagem) {
            if (isset($mapa[$campo])) {
                $resultado[$mapa[$campo]] = is_array($mensagem) ? implode(" ", $mensagem) : (string) $mensagem;
            }
        }
        return $resultado;
    }
}
