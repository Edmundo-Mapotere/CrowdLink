# Apoia — Documentação Técnica

**Projecto:** Plataforma de Financiamento Colectivo (pasta `CrowdLink`)
**Stack:** PHP 8 + MySQL/MariaDB + HTML5 + CSS3 + Bootstrap 5.3.3 + jQuery 3.7.1 (locais)
**Arquitectura:** frontend HTML/CSS/JS puro em `frontend/` + API JSON em `backend/api/` sobre as camadas `model` → `dao` → `services` e controllers HTTP da API
**Revisão:** 29 de Dezembro de 2026

> Este documento explica **como o sistema funciona por dentro**: o percurso de um
> pedido, o papel de cada camada, o que cada página faz, o que está no CSS e no
> JavaScript, o que está na base de dados e **o que já não é usado**.
> Para instalar e arrancar o projecto, ver `README.md`.
>
> **Estado actual (19/12/2026):** a interface antiga em PHP (`views/`,
> `public/css/estilo.css`, `public/js/app.js` e `bootstrap.php` da raiz) foi
> **removida**. A aplicação actual está em `frontend/` (HTML puro, sem PHP) e comunica
> com o backend através da API JSON em `backend/api/` — ver secção 13. As secções 2, 4, 6,
> 8, 9 e 12 que descrevem a interface antiga mantêm-se apenas como registo
> histórico da arquitectura anterior.

---

## Índice

1. [O que é a aplicação](#1-o-que-é-a-aplicação)
2. [Percurso de um pedido](#2-percurso-de-um-pedido)
3. [Estrutura de pastas](#3-estrutura-de-pastas)
4. [Backend](#4-backend)
5. [Base de dados](#5-base-de-dados)
6. [Frontend](#6-frontend)
7. [Fluxos principais](#7-fluxos-principais)
8. [Código morto](#8-código-morto)
9. [Inconsistências e riscos](#9-inconsistências-e-riscos)
10. [Executar e testar](#10-executar-e-testar)
11. [Simplificações recomendadas](#11-simplificações-recomendadas)
12. [Correções aplicadas](#12-correções-aplicadas)
13. [Nova interface HTML + API JSON](#13-nova-interface-html--api-json)

---

## 1. O que é a aplicação

Plataforma onde um **criador** publica uma campanha de recolha de fundos, um
**administrador** valida essa campanha e um **apoiador** contribui. O criador
publica depois a prestação de contas das despesas.

Existem três perfis, guardados em tabelas próprias:

| Perfil        | Tabela de papel   | O que pode fazer                                           |
| ------------- | ----------------- | ---------------------------------------------------------- |
| Administrador | `administrador` | Validar campanhas, gerir utilizadores, ver relatórios     |
| Criador       | `criador`       | Criar e encerrar campanhas, lançar despesas, ver o painel |
| Apoiador      | `apoiador`      | Doar, ver histórico e recibos                             |

A conta base vive sempre em `utilizador`. A tabela do papel tem exactamente o
mesmo `id` (relação 1:1). O `UtilizadorDAO` descobre o perfil com `LEFT JOIN`
nas três tabelas de papel e devolve um objecto `Administrador`, `Criador` ou
`Apoiador`.

As doações por **Transferência bancária** e **Cartão** são registadas como
`pendente` (sem creditar a campanha) até confirmação. As doações por **M-Pesa**
e **e-Mola** podem ser processadas pela API da **ePay** (mobile money): nascem
como `pendente`, só creditam a campanha depois da confirmação do pagamento
(webhook assinado ou consulta de estado server-to-server) e passam a `falhada`
sem crédito se o pagamento falhar ou for cancelado. Sem chave ePay em ambiente
local (ou com `modo = "simulado"`), o fluxo é simulado localmente sem
movimentar dinheiro real — ver secção 13.8.

---

## 2. Percurso de um pedido

Não existe um `index.php` central nem um *router*. **Cada ficheiro em `views/`
é uma entrada directa da aplicação.** O URL é o caminho do ficheiro:

```
http://localhost/CrowdLink/views/publico/campanha.php?id=5
```

O percurso é sempre o mesmo:

```
Browser
  │  GET/POST para views/<área>/<página>.php
  ▼
VIEW (PHP + HTML)
  ├── require bootstrap.php
  │     ├── session_start() com cookie HttpOnly + SameSite=Lax
  │     ├── require backend/config/conexao.php  (classe Database)
  │     ├── require de todos os backend/model/, backend/dao/ e controller/
  │     ├── require backend/api/helpers/foto_campanha.php
  │     └── define as funções globais (e, flash, cartaoCampanha, ...)
  ├── cria os controllers de que precisa
  ├── se for POST: lê $_POST, chama o controller, faz flash + redirect
  └── desenha o HTML, escapando tudo com e()
        │
        ▼
CONTROLLER  →  valida regras de negócio (trait ValidarDados)
        │
        ▼
DAO         →  SQL com prepared statements e transacções
        │
        ▼
PDO         →  MySQL (base `apoia`)
```

### Consequências deste desenho

- A view **orquestra** o pedido: é ela que instancia controllers, trata do POST
  e redesenha a página. Não há camada de serviços separada.
- Todos os redireccionamentos usam caminhos relativos a partir de
  `views/<área>/`, por exemplo `../auth/entrar.php`. Isto só funciona porque
  todas as páginas estão exactamente um nível abaixo de `views/`.
- O padrão POST → flash → redirect evita reenvio do formulário ao actualizar a
  página (padrão *Post/Redirect/Get*).

---

## 3. Estrutura de pastas

```text
CrowdLink/
├── frontend/                      # frontend HTML puro (sem PHP)
│   ├── index.html, entrar.html, registo.html, explorar.html, campanha.html
│   ├── nova-campanha.html, editar-campanha.html, minhas-doacoes.html, painel.html
│   ├── prestacao-contas.html, perfil.html, recibo.html
│   ├── admin/                     # pendentes.html, publicadas.html, validar.html, utilizadores.html, perfis.html, relatorios.html
│   └── assets/
│       ├── css/                   # apoia.css (claro + escuro) e bootstrap.min.css
│       ├── js/                    # apoia.js, publicas.js, auth.js, painel.js, admin.js,
│       │                          # jquery.min.js e bootstrap.bundle.min.js
│       └── img/
├── backend/                       # backend PHP + API JSON
│   ├── api/
│   │   ├── index.php              # ponto de entrada único: ?object=...&funcao=...
│   │   ├── bootstrap.php          # arranque da API (sessão, PDO, modelos, DAOs, services, controllers e helpers)
│   │   ├── Auth.php               # utilizador autenticado e CSRF da API
│   │   ├── serializers.php        # conversão de modelos em arrays JSON
│   │   ├── Controllers/           # *ApiController.php (12 controllers HTTP/JSON, inclui PagamentoApiController e PerfilApiController)
│   │   ├── Services/              # *Service.php (10 services de regras de negócio, inclui PagamentoService e PerfilService)
│   │   └── helpers/
│   │       ├── basic.php          # respostas e validações comuns da API
│   │       ├── ValidarDados.php   # trait com validações reutilizáveis
│   │       ├── recuperacao.php    # envio de e-mail via Resend e URL da recuperação de password
│   │       ├── pagamentos.php     # regras e cliente HTTP da ePay (normalização/validação de telefone, estados, etc.)
│   │       └── foto_campanha.php  # upload/localização da foto da campanha
│   ├── config/
│   │   ├── conexao.php            # classe Database (PDO/MySQL)
│   │   ├── recuperacao.php        # chave Resend, validade, remetente e fallback local da recuperação
│   │   ├── pagamentos.php         # ePay (chave/URLs), modo simulado, limites e polling
│   │   └── upload.php             # validação/upload de anexos
│   ├── dao/                       # acesso à base de dados (SQL + transacções)
│   │   └── *DAO.php
│   ├── model/                     # objectos de domínio (só campos e getters)
│   │   └── *.php
│   ├── uploads/
│   │   └── campanhas/             # fotos das campanhas e anexos carregados
│   └── database/
│       ├── apoia.sql              # schema + dados iniciais (inclui pagamento e perfis)
│       ├── migracao_pagamentos.sql # migração da tabela pagamento/índice para bases existentes
│       └── migracao_perfis.sql    # migração das tabelas de perfis e funcionalidades
├── docs/
│   └── DOCUMENTACAO.md            # este ficheiro
├── .gitignore
├── LICENSE
└── README.md                      # instalação e visão geral
### Regra de dependências
```

frontend/*.html  →  JS (Apoia.api)  →  backend/api/index.php
                                      ↓
                          backend/api/Controllers/*ApiController.php
                                      ↓
                   backend/api/Services/*Service.php (regras de negócio)
                                      ↓
                        backend/dao/ (*DAO.php)  →  PDO  →  MySQL
                                      ↓
                        backend/model/ (só dados)

```

- `model` não conhece ninguém.
- `dao` conhece `model` e `config`.
- Os services de regras de negócio (`backend/api/Services/*Service.php`) conhecem `dao`, `model` e `backend/api/helpers/ValidarDados.php`.
- Os `*ApiController.php` em `backend/api/Controllers/` tratam do pedido HTTP/JSON, sessão/CSRF e respostas, chamando os services de regras de negócio.
- O frontend (`frontend/`) só conhece a API JSON; não há PHP nas páginas HTML.

---

## 4. Backend

### 4.1 `backend/api/bootstrap.php` — o arranque comum da API

O antigo `bootstrap.php` da raiz (usado pelas views PHP) foi removido em
19/12/2026. O arranque actual é `backend/api/bootstrap.php`, descrito em detalhe na
secção 13.4: inicia a sessão com cookie `HttpOnly`/`SameSite=Lax`, liga ao PDO,
carrega modelos, DAOs, os 10 services de regras de negócio, os helpers
(`backend/api/helpers/foto_campanha.php`, `backend/api/helpers/recuperacao.php`,
`backend/api/helpers/recibo_email.php`, `backend/api/helpers/pagamentos.php`,
`backend/config/pagamentos.php`,
`backend/config/upload.php`, `backend/api/helpers/basic.php`),
`backend/api/Auth.php`, `backend/api/serializers.php` e os `*ApiController.php`.
Por fim, chama `CampanhaService::fecharExpiradas()` em cada pedido: as campanhas
`aprovada` cujo `dataLimite` já passou passam a `encerrada` e o criador recebe
uma notificação com o resultado da meta.

Listas de carregamento:

| Lista       | Ficheiros                                                                                                                                  |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| Modelos     | Utilizador, Administrador, Criador, Apoiador, Campanha, Notificacao, Doacao, Pagamento, Validacao, Categoria, PrestacaoContas, Anexo, MetodoPagamento |
| DAOs        | Utilizador, Campanha, Doacao, Pagamento, Categoria, Notificacao, Validacao, PrestacaoContas, Anexo, MetodoPagamento                                              |
| Services    | Utilizador, Campanha, Doacao, Pagamento, Categoria, Notificacao, Validacao, PrestacaoContas, Anexo (`backend/api/Services/`)                                                      |

> As subsecções seguintes descrevem funções do antigo `bootstrap.php` e das
> views PHP, mantidas como registo histórico da arquitectura anterior.

#### Funções globais de `bootstrap.php`

| Função                                                         | Para que serve                                           |
| ---------------------------------------------------------------- | -------------------------------------------------------- |
| `e($valor)`                                                    | Escapa HTML com `htmlspecialchars(ENT_QUOTES, UTF-8)`  |
| `redirecionar($url)`                                           | `header("Location: ...")` + `exit`                   |
| `flash($tipo, $msg)` / `lerFlash()` / `mostrarFlash()`     | Mensagem de uma só vez entre pedidos                    |
| `utilizadorActual()`                                           | Devolve o array da sessão ou `null`                   |
| `dadosSessao()` / `iniciarSessao()` / `actualizarSessao()` | Constroem e refrescam a sessão                          |
| `tipoUtilizador()`                                             | `administrador`, `criador`, `apoiador` ou `null` |
| `exigirLogin()`                                                | Redirecciona para `../auth/entrar.php`                 |
| `exigirTipo([...])`                                            | Devolve HTTP 403 se o perfil não estiver na lista       |
| `iniciais($nome)`                                              | Duas letras para o avatar                                |
| `mt()` / `mt2()`                                             | Formata meticais com vírgula decimal                    |
| `dataCurta()` / `dataLonga()`                                | `dd/mm/aaaa` e `d Mmm aaaa`                          |
| `pct($valor, $meta)`                                           | Percentagem limitada a 100                               |
| `prazoTexto()`                                                 | “Termina em N dias”, “Último dia”, etc.             |
| `icone($nome)`                                                 | `<svg><use href="#i-nome"></use></svg>`                |
| `nomeEstado()` / `badgeEstado()`                             | Texto e etiqueta do estado da campanha                   |
| `categoriaIcone($nome)`                                        | Mapa categoria → ícone                                 |
| `resumoCampanha()`                                             | Corta a descrição e acrescenta `…`                  |
| `provinciasMocambique()`                                       | Lista fixa das 11 províncias                            |
| `cartaoCampanha()`                                             | Desenha o cartão usado no catálogo                     |
| `normalizarFicheiros()`                                        | Achata `$_FILES` de campos múltiplos                  |
| `ficheiroValido()`                                             | Valida anexos (10 MB, PDF/JPG/PNG)                       |
| `guardarAnexo()`                                               | Move o ficheiro e grava a linha em `anexo`             |
| `campanhaAceitaDoacoes(Campanha $c)`                           | `true` se `aprovada` e dentro do prazo                   |
| `csrfToken()`                                                  | Devolve (ou cria) o token CSRF da sessão                 |
| `csrfCampo()`                                                  | Campo escondido `csrf_token` para os formulários         |
| `verificarCsrf()`                                              | Compara o token recebido com `hash_equals()`; 403 se falhar |
| `papelDaConta(Utilizador $conta)`                              | Devolve chave e nome do papel (`administrador`/`criador`/`apoiador`) |

### 4.2 `backend/config/conexao.php` — ligação PDO

Classe `Database` que lê `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS`
do ambiente (ou lê os overrides de `backend/config/conexao.local.php`, ignorado
pelo Git). As credenciais não ficam no repositório:

```php
$dsn = "mysql:host=" . $config["host"] . ";port=" . (int) $config["port"]
    . ";dbname=" . $config["name"] . ";charset=utf8mb4";
return new PDO($dsn, (string) $config["user"], (string) $config["pass"], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
```

- `ERRMODE_EXCEPTION` → erros SQL lançam excepção; os DAOs apanham com `try/catch`.
- `FETCH_ASSOC` → resultados em arrays associativos.
- `EMULATE_PREPARES = false` → *prepared statements* reais no servidor.

Cada DAO faz `new Database()` no construtor, o que abre **uma ligação PDO por
DAO**. Numa página que usa seis DAOs, são seis ligações.

### 4.3 Modelos (`backend/model/`)

São apenas contentores de dados: propriedades privadas, construtor e getters.
**Não têm setters nem lógica.**

| Classe              | Tabela               | Campos                                                                                |
| ------------------- | -------------------- | ------------------------------------------------------------------------------------- |
| `Utilizador`      | `utilizador`       | id, nome, email, password, estado, dataRegisto                                        |
| `Administrador`   | `administrador`    | herda `Utilizador` + idAdministrador                                                |
| `Criador`         | `criador`          | herda `Utilizador` + idCriador                                                      |
| `Apoiador`        | `apoiador`         | herda `Utilizador` + idApoiador                                                     |
| `Campanha`        | `campanha`         | id, idCriador, titulo, descricao, meta, arrecadado, inicio, limite, estado, provincia |
| `Categoria`       | `categoria`        | id, nome                                                                              |
| `MetodoPagamento` | `metodo_pagamento` | id, nome, activo                                                                      |
| `Doacao`          | `doacao`           | id, idApoiador, idCampanha, idMetodo, valor, data, anonima, estado (`confirmada`/`pendente`/`falhada`/...) |
| `Pagamento`       | `pagamento`        | id, idDoacao, provedor, referenciaExterna, idTransacao, metodo, telefone, estado, paymentUrl, codigoFalha, mensagemFalha, criadoEm, actualizadoEm, pagoEm |
| `Validacao`       | `validacao`        | id, idAdministrador, idCampanha, data, decisao, motivo                                |
| `PrestacaoContas` | `prestacao_contas` | id, idCampanha, descricao, valor, data                                                |
| `Anexo`           | `anexo`            | id, idCampanha, idPrestacao, tipo, nome, caminho, data                                |
| `Notificacao`     | `notificacao`      | id, idUtilizador, tipo, mensagem, data, lida                                          |

O `Utilizador` guarda a **password já com hash**; o hashing é feito no
`UtilizadorService`, não no modelo.

### 4.4 DAOs (`backend/dao/`)

Toda a SQL está aqui. Usam sempre *prepared statements* (`?`) e transacções nas
operações que tocam mais do que uma tabela.

| DAO                    | Operações                                                                                                                   | Transacções                                       |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------- |
| `UtilizadorDAO`      | email duplicado, registo, login, listagem, perfil, password, estado, remoção                                                | registo (utilizador + papel), remoção             |
| `CampanhaDAO`        | criar, criar com categoria, buscar, listar, por estado, por criador, por categoria, idCategoria, editar, mudar estado, eliminar, fechar expiradas, totais | `criarComCategoria`, `actualizarComCategoria`, `eliminar`, `fecharExpiradas` |
| `DoacaoDAO`          | registar, marcar falhada, buscar, por campanha (só confirmadas), por apoiador, contadores (só confirmadas), totais, por mês, aceita doações | `registar` (verificação com lock + doação + valor arrecadado apenas se confirmada) |
| `PagamentoDAO`       | criar, buscar (id, doação, transacção, referência), registar/actualizar dados do provedor, confirmar, falhar | `confirmarPagamento` (pagamento + doação + crédito da campanha), `falharPagamento` |
| `CategoriaDAO`       | listar, buscar                                                                                                                | —                                                  |
| `NotificacaoDAO`     | enviar, enviar aos administradores, listar, não lidas, marcar como lida                                                      | —                                                  |
| `ValidacaoDAO`       | aprovar, rejeitar, suspender, listar                                                                                          | aprovar/rejeitar/suspender (validação + estado da campanha) |
| `PrestacaoContasDAO` | registar, buscar, listar, total, apagar                                                                                       | —                                                  |
| `AnexoDAO`           | criar, buscar, por campanha, por prestação, apagar                                                                          | —                                                  |
| `MetodoPagamentoDAO` | listar activos, buscar                                                                                                        | —                                                  |

#### Detalhes importantes da SQL

- **Registar doação** (`DoacaoDAO::registar`):
  1. `beginTransaction()`
  2. `SELECT estado, dataLimite FROM campanha WHERE idCampanha = ? FOR UPDATE` — repete a verificação de estado (`aprovada`) e de prazo (`dataLimite >= hoje`) com a linha bloqueada, para impedir doações concorrentes no instante em que o prazo termina ou a campanha é encerrada; se falhar, `rollBack()` e devolve `false`
  3. `INSERT` em `doacao` com estado `pendente` (transferência/cartão e mobile money)
  4. `UPDATE campanha SET valorArrecadado = valorArrecadado + ?` **apenas se** a doação estiver `confirmada`
  5. `commit()`; em erro, `rollBack()`
- **Confirmar pagamento** (`PagamentoDAO::confirmarPagamento`):
  1. `beginTransaction()`
  2. Bloqueia com `FOR UPDATE` a linha de `pagamento`, a `doacao` associada e a `campanha`
  3. Se a doação ainda não estiver `confirmada`, marca-a `confirmada` e incrementa `campanha.valorArrecadado` uma única vez
  4. Actualiza o pagamento para `pago` (com `idTransacao`, método, telefone e `pagoEm`), limpa falhas
  5. `commit()`; em erro, `rollBack()`
  - É idempotente: webhooks/consultas repetidos não voltam a creditar a campanha.
- **Falhar pagamento** (`PagamentoDAO::falharPagamento`): marca o pagamento como `falhado`/`cancelado` e a doação pendente como `falhada`, sem creditar a campanha; nunca recua um pagamento já `pago`.
- **Fecho automático** (`CampanhaDAO::fecharExpiradas`):
  1. `beginTransaction()`
  2. `SELECT ... FROM campanha WHERE estado = 'aprovada' AND dataLimite < hoje ORDER BY idCampanha FOR UPDATE`
  3. `UPDATE campanha SET estado = 'encerrada' WHERE idCampanha = ? AND estado = 'aprovada'`
  4. `commit()`; devolve as linhas fechadas (para o service notificar os criadores) ou `[]`
  - É idempotente: uma segunda chamada não encontra campanhas `aprovada` expiradas.
  - Só fecha campanhas `aprovada`; `pendente`, `rejeitada`, `suspensa` e prazos ainda válidos ficam intactos.
- **Aprovar/rejeitar/suspender** (`ValidacaoDAO`):
  1. `INSERT` em `validacao` (`decisao` = `aprovada`, `rejeitada` ou `suspensa`)
  2. `UPDATE campanha SET estado = 'aprovada'|'rejeitada'|'suspensa'`
  3. `commit()`
  - A suspensão só se aplica a campanhas já publicadas (`aprovada` ou `encerrada`), com motivo obrigatório (≥ 15 caracteres) guardado em `motivoRejeicao`, e usa `SELECT ... FOR UPDATE` para evitar corridas.
- **Registar utilizador** (`UtilizadorDAO::registar`):
  1. `INSERT` em `utilizador`
  2. `INSERT` em `criador` **ou** `apoiador`
  3. `commit()`
- **Remover utilizador** (`UtilizadorDAO::delete`): apaga notificações, papel e
  utilizador. Só é chamado depois de `temRegistos()` confirmar que não há
  campanhas, doações, comentários ou validações.
- **Valores monetários** usam `DECIMAL(12,2)`; o PHP converte com `(float)`.

### 4.5 Services de regras de negócio (`backend/api/Services/`)

Cada service de regras de negócio (`*Service.php`) embrulha um DAO e aplica as
regras de negócio. Usam o trait `ValidarDados` (`backend/api/helpers/ValidarDados.php`)
para as verificações básicas. Os `*ApiController.php` em `backend/api/Controllers/`
expõem estas operações em JSON.

#### `UtilizadorService`

| Método                    | Regras                                                                                   |
| -------------------------- | ---------------------------------------------------------------------------------------- |
| `registar`               | nome ≤ 100, e-mail válido, password ≥ 8, tipo `criador`/`apoiador`, e-mail único |
| `login`                  | e-mail existe, `password_verify`, conta `activo`                                     |
| `editarPerfil`           | id > 0, nome ≤ 100, e-mail válido e não usado por outra conta                         |
| `alterarPassword`        | password actual correcta, nova ≥ 8                                                      |
| `solicitarRecuperacaoPassword` | conta activa; gera token aleatório (256 bits), guarda só o hash SHA-256, expira em 30 min e invalida tokens anteriores |
| `validarTokenRecuperacao` | token com 64 hex, hash existente, não expirado e conta activa                           |
| `redefinirPasswordComToken` | novo hash bcrypt, consome o token (uso único) e apaga os restantes do utilizador        |
| `activar` / `bloquear` | muda `estado`                                                                          |
| `apagarUtilizador`       | bloqueia se `temRegistos()` for verdadeiro                                             |

Lança `Exception` com mensagens prontas para o utilizador em caso de e-mail
duplicado, credenciais erradas, conta bloqueada ou password actual errada.

A recuperação de password usa `backend/config/recuperacao.php`: o envio é feito
pelo transporte configurado em `transporte` — `resend` por omissão (API Resend,
`https://api.resend.com/emails`) ou `smtp` para desenvolvimento local (ex.:
Mailpit em `127.0.0.1:1025`, configurável por `MAIL_TRANSPORTE`, `MAIL_HOST` e
`MAIL_PORT`). A chave Resend é lida de `RESEND_API_KEY` ou de
`backend/config/recuperacao.local.php` (não versionado), tal como o remetente
(`RESEND_FROM`). A raiz pública dos links vem de `urlBase`/`APP_URL_BASE`
(fallback `http://localhost/`). O link **nunca** é devolvido na resposta da API
nem mostrado na interface; o endpoint responde sempre com mensagem genérica
para não revelar se o e-mail existe e aplica rate limiting (5 pedidos por
900 s). O mesmo transporte é usado no envio de recibos.

#### `CampanhaService`

| Método                                                                                                              | Regras                                                                                                                                    |
| -------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `criar`                                                                                                            | criador > 0, título ≤ 150, descrição ≤ 5000, meta > 0, datas válidas, limite > início, categoria > 0, província obrigatória e da lista; checklist de 5 itens na API (documento obrigatório, título único, sem conteúdo suspeito) |
| `buscarPorId`, `listar`, `porCategoria`, `porEstado`, `porCriador`, `idCategoria`, `totalPorCategoria` | leitura                                                                                                                                   |
| `editar`                                                                                                           | dono, estado pendente/rejeitada; corrige dados, categoria e volta a `pendente`; exige a mesma checklist (documento existente ou novo; título único excluindo a própria campanha) |
| `eliminar`                                                                                                         | existência apenas de uso compensatório interno: remove uma campanha acabada de criar quando não foi possível guardar o documento obrigatório |
| `encerrar`                                                                                                         | muda estado para `encerrada`                                                                                                            |
| `fecharExpiradas`                                                                                                  | encerra campanhas `aprovada` com `dataLimite < hoje` e notifica cada criador com o resultado da meta (ver regra abaixo)                 |
| `suspender` (em `ValidacaoService`)                                                                                | administrador, campanha publicada (`aprovada`/`encerrada`), motivo 15–500 caracteres; passa a `suspensa` e notifica o criador        |

A campanha nasce sempre com estado `pendente` e valor `0`. A categoria é gravada
em `campanha_categoria` na mesma transacção.

Regra de fim de campanha: o prazo é **inclusivo** até ao fim de `dataLimite`; a
partir do dia seguinte a campanha é fechada automaticamente (`aprovada` →
`encerrada`) e deixa de aceitar doações. Quando a meta não é atingida
(`valorArrecadado < metaFinanceira`), **o criador fica com o valor arrecadado e
as doações não são reembolsadas**. O resultado é derivado
(`metaAtingida = valorArrecadado >= metaFinanceira`) e exposto pela API; a
notificação ao criador explica o resultado e a regra de não reembolso. O fecho
corre no arranque da API, em cada pedido, sem depender de cron.

#### `DoacaoService`

| Método                                                                                                    | Regras                                                       |
| ---------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| `criarPendente`                                                                                          | ids > 0, valor numérico e ≥ 50 MT, campanha não encerrada; regista a doação com estado `pendente` (sem creditar a campanha) |
| `listarPorCampanha`, `listarPorApoiador`, `buscarPorId`                                              | leitura (a listagem pública da campanha só expõe `confirmada`) |
| `contarApoiadoresPorCampanha`, `contarApoiadores`, `totalPorCriador`, `contarApoiadoresPorCriador` | indicadores                                                  |
| `totalGeralDesde`, `contarGeralDesde`, `porMesDesde`                                                 | relatórios                                                  |

Se a campanha estiver encerrada ou o prazo tiver terminado, a doação é recusada
por `aceitaDoacoes()` no service e novamente dentro da transacção de
`DoacaoDAO::registar()` com `SELECT ... FOR UPDATE` sobre a campanha, evitando
corridas no limite do prazo ou com o fecho automático.

#### `PagamentoService`

Orquestra os pagamentos online / mobile money (ePay) — ver secção 13.8 para o
fluxo completo:

| Método | Regras |
| --- | --- |
| `iniciarDoacaoMobile` | valida o modo de pagamento activo (`epay`/`simulado`), aceitação da campanha, telefone/prefixos e tecto do método (M-Pesa 250 000 MT; e-Mola 25 000 MT), cria doação `pendente` e pagamento, e inicia a cobrança (ePay `POST /payments` + `POST /payments/{id}/charge`) ou a simulação local |
| `estadoDoacao` | consulta/actualiza o estado de uma doação: no modo simulado confirma/falha após o atraso; na ePay consulta `GET /payments/{id}/status` e aplica `paid`/`failed`/`cancelled` com `PagamentoDAO` |
| `processarWebhook` | localiza o pagamento por `id`/`external_reference`, valida o valor da doação quando `paid` e aplica o estado recebido; idempotente |
| `buscarPorDoacao` | leitura do pagamento associado a uma doação |

Os erros do provedor são traduzidos em mensagens para o utilizador (chave
recusada, limite de pedidos, serviço indisponível, falha de rede), e os códigos
de falha da ePay (`customer_timeout`, `insufficient_funds`, `pin_incorrect`,
`operator_error`, `customer_cancelled`, etc.) em mensagens em português.

#### `ValidacaoService`

| Método                           | Regras                                   |
| --------------------------------- | ---------------------------------------- |
| `aprovar`                       | ids > 0; DAO grava validação + publica |
| `rejeitar`                      | ids > 0, motivo obrigatório ≤ 500      |
| `listar`, `listarPorCampanha` | histórico                               |

O mínimo de **15 caracteres** para o motivo é verificado na interface
(`frontend/admin/validar.html` + `frontend/assets/js/admin.js`) e novamente na API,
não no controller. A checklist de coerência é preenchida automaticamente a partir
dos dados da campanha; o administrador limita-se a confirmar a informação e o
conteúdo antes de aprovar. A API `campanha/aprovar` recalcula os 5 itens e recusa
a publicação com `422` enquanto algum não estiver conforme. A submissão pelo
criador (`campanha/criar`/`campanha/editar`) também é recusada se qualquer item
da checklist falhar: conteúdo/categoria/província coerentes, meta, prazo futuro,
pelo menos um documento de suporte válido (PDF/JPG/PNG até 10 MB) e título único
(sem distinguir maiúsculas/minúsculas) sem elementos suspeitos.

#### `PrestacaoContasService`

| Método                                                                | Regras                                                                                   |
| ---------------------------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| `registar`                                                           | campanha > 0, **estado `aprovada` ou `encerrada`**, descrição ≤ 5000, valor > 0 e ≤ saldo, data `AAAA-MM-DD` não futura |
| `listarPorCampanha`, `buscarPorId`, `totalUtilizado`, `apagar` | leitura/remoção                                                                        |

Recusa datas futuras e despesas acima do saldo recebido.

#### `NotificacaoService`

`enviar` exige utilizador > 0, tipo ≤ 50 e mensagem ≤ 5000. É chamado pelo
administrador ao aprovar/rejeitar e pelos criadores ao criar/corrigir campanhas
para avisar os administradores. `marcarComoLida` valida o dono da notificação.

#### `CategoriaService` / `AnexoService`

Só leitura (listar, buscar, listar por campanha/prestação).

### 4.6 Validações — `backend/api/helpers/ValidarDados.php`

Trait com seis funções protegidas, usadas pelos services de regras de
negócio (e incluído pelos mesmos a partir de `backend/api/helpers/`):

| Função                                                           | Regra                                        |
| ------------------------------------------------------------------ | -------------------------------------------- |
| `texto($v, $max)` | string, não vazia, até `$max` caracteres |                                              |
| `emailObrigatorio($v)`                                           | `filter_var(..., FILTER_VALIDATE_EMAIL)`   |
| `passwordValida($v)`                                             | string com ≥ 8 caracteres                   |
| `numeroPositivo($v)`                                             | numérico e > 0                              |
| `dataValida($v)`                                                 | `AAAA-MM-DD` e `strtotime` válido       |
| `opcao($v, $lista)`                                              | pertence à lista — **não é usada** |

Além do trait, existem validações próprias no JavaScript da interface (e
revalidação na API): termos aceites no registo, confirmação de password no
perfil, categoria obrigatória na nova campanha, motivo ≥ 15 caracteres na
rejeição, e verificação de perfil/estado antes de doar.

### 4.7 Sessão e controlo de acesso

Estrutura de `$_SESSION["utilizador"]`:

```php
[
  "id"         => 0,
  "idPapel"    => 0,            // id na tabela criador/apoiador/administrador
  "nome"       => "Nome do utilizador",
  "email"      => "utilizador@exemplo.invalid",
  "tipo"       => "apoiador",
  "iniciais"   => "NU",
  "estado"     => "activo",
  "dataRegisto"=> "AAAA-MM-DD",
]
```

- `iniciarSessao()` chama `session_regenerate_id(true)` antes de gravar.
- `exigirLogin()` protege páginas privadas.
- `exigirTipo(["administrador"])` protege a área de administração com HTTP 403.
- `views/painel/nova-campanha.php` tem um **workaround**: volta a procurar a
  conta na base de dados e destrói a sessão se o criador já não existir. Isto
  cobre o caso de a base ser reposta com a sessão aberta.

### 4.8 Uploads

#### Foto da campanha — `backend/api/helpers/foto_campanha.php`

- Opcional.
- Máximo **5 MB**.
- Verifica o **conteúdo real** com `finfo` + `getimagesize()`.
- Aceita JPG, PNG e WebP.
- Guarda como `backend/uploads/campanhas/<idCampanha>.<ext>` (pasta `backend/uploads/campanhas/`, dentro de `backend/`).
- Se já existir foto da campanha, apaga a antiga.
- Não precisa de coluna na base: o nome do ficheiro é o id da campanha.
- `backend/api/serializers.php` (`fotoUrlApi()`) devolve `backend/uploads/campanhas/<id>.<ext>?v=...`
  para evitar cache; o JavaScript resolve-o com `Apoia.url()`.

#### Anexos e comprovativos — `backend/config/upload.php`

- Máximo **10 MB** por ficheiro.
- Extensão PDF, JPG, JPEG ou PNG.
- `normalizarFicheiros()` achata `$_FILES["ficheiros"]` (campo múltiplo).
- `guardarAnexo()` cria `backend/uploads/`, gera nome aleatório
  (`bin2hex(random_bytes(10))`), move o ficheiro e grava a linha em `anexo`
  com `caminho = uploads/<nome>` (relativo a `backend/`); a API expõe-no com
  o prefixo `backend/`.
- Se a gravação na base falhar, o ficheiro é apagado (`@unlink`).
- Ao remover uma despesa, os comprovativos são apagados do disco antes da linha
  (remoção em cascata na base).

### 4.9 Segurança — o que existe e o que falta

**Existe:**

- Prepared statements em todas as consultas.
- Escape de saída no JavaScript com `Apoia.esc()` e no PHP da API com
  `htmlspecialchars()`/`e()`.
- `password_hash()` / `password_verify()` com bcrypt; password mínima de 8
  caracteres no registo/alteração/redefinição.
- Cookies de sessão `HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS,
  `use_strict_mode` e `use_only_cookies`; timeout de 7200 s; revalidação da
  conta activa e da versão da password em cada pedido.
- Regeneração de sessão no login.
- Controlo de acesso por perfil e por funcionalidades activas.
- Validação real dos anexos (MIME com `finfo`, cabeçalho `%PDF-`, `getimagesize`,
  extensão coerente), limite de 10 MB por ficheiro, 10 por pedido e 30 por
  campanha.
- `.htaccess` em `backend/uploads/` bloqueia execução de scripts; `backend/.htaccess`
  bloqueia configurações/DAOs/modelos/controladores e `.htaccess` na raiz bloqueia
  ficheiros sensíveis.
- Credenciais da base de dados e chaves de API fora do repositório (ambiente ou
  ficheiros `*.local.php` ignorados pelo Git).
- Rate limiting em login (20/300 s), recuperação de password (5/900 s) e envio
  de recibos (5/600 s).
- Sanitização de exportações CSV contra CSV injection.
- Transacções nas operações multi-tabela.
- **Protecção CSRF** — header `X-CSRF-Token` em todos os POST da API
  (`exigirCsrfApi()` em `backend/api/Auth.php`); sem token válido o pedido recebe 403. As rotas de mutação só aceitam POST (as restantes recebem `405`). A única excepção é o webhook `pagamento/webhook`, que não tem sessão/CSRF mas exige a assinatura HMAC-SHA256 válida da ePay (`X-EducavelPay-Signature`, comparada em tempo constante com `hash_equals()`), além de validar valor, referência e metadata.
- **Pagamentos** — a chave secreta da ePay (`EPAY_SECRET_KEY`/`pagamentos.local.php`) fica apenas no servidor; o browser nunca recebe a chave nem decide o estado do pagamento; a confirmação (`pago`) é sempre feita no servidor por webhook assinado ou consulta de estado autenticada à ePay, apenas a partir do estado `pendente`.

**Limitações actuais:**

- **Paginação** — listagens carregam tudo para memória.
- **Testes automatizados** — a verificação é manual.

---

## 5. Base de dados

### 5.1 Tabelas

O `backend/database/apoia.sql` cria **19 tabelas**. A base de dados em uso tem **21**:
além das 19, existem `pais` e `provincia`, que não são criadas pelo SQL.
A tabela `pagamento` e o índice `idx_doacao_estado` podem ser adicionados a uma
base existente com `backend/database/migracao_pagamentos.sql` (sem apagar dados);
as tabelas `perfil`, `funcionalidade` e `perfil_funcionalidade` com
`backend/database/migracao_perfis.sql` (também sem apagar dados).

| Tabela                   | Papel                                              |
| ------------------------ | -------------------------------------------------- |
| `utilizador`           | Conta base (nome, e-mail, hash, estado, data)      |
| `recuperacao_password` | Tokens de recuperação (hash SHA-256, criação, expiração) |
| `administrador`        | Papel 1:1 com `utilizador`                       |
| `criador`              | Papel 1:1 com `utilizador`                       |
| `apoiador`             | Papel 1:1 com `utilizador`                       |
| `perfil`               | Catálogo administrativo de perfis (nome, descrição) |
| `funcionalidade`       | Catálogo de funcionalidades (nome, descrição)      |
| `perfil_funcionalidade`| Associação N:M entre perfis e funcionalidades      |
| `categoria`            | 14 categorias de referência                       |
| `metodo_pagamento`     | M-Pesa, e-Mola, transferência, cartão            |
| `campanha`             | Campanhas e estado                                 |
| `campanha_categoria`   | N:M entre campanha e categoria                     |
| `doacao`               | Contribuições (estado `confirmada`, `pendente`, `falhada`, ...) |
| `pagamento`            | Pagamento online associado a uma doação mobile money (ePay/simulado) |
| `validacao`            | Decisões do administrador                         |
| `prestacao_contas`     | Despesas da campanha                               |
| `anexo`                | Documentos e comprovativos                         |
| `notificacao`          | Mensagens ao criador                               |
| `comentario`           | **Sem uso** — funcionalidade removida       |
| `pais` / `provincia` | **Sem uso** — dados de referência externos |

### 5.2 Relações

```
utilizador 1 ─── 1 administrador
utilizador 1 ─── 1 criador
utilizador 1 ─── 1 apoiador
utilizador 1 ─── N recuperacao_password

criador 1 ─── N campanha
campanha N ─── N categoria        (via campanha_categoria)

apoiador 1 ─── N doacao
campanha 1 ─── N doacao
metodo_pagamento 1 ─── N doacao
doacao 1 ─── 0..1 pagamento       (pagamento.idDoacao UNIQUE; ON DELETE CASCADE)

administrador 1 ─── N validacao
campanha 1 ─── N validacao

campanha 1 ─── N prestacao_contas
campanha 1 ─── N anexo
prestacao_contas 1 ─── N anexo    (opcional)

utilizador 1 ─── N notificacao
apoiador 1 ─── N comentario       (tabela sem uso)
```

Regras de integridade relevantes:

- `campanha.idCriador` → `ON DELETE RESTRICT` (não apaga criador com campanhas).
- `doacao.idApoiador` → `ON DELETE RESTRICT` (não apaga apoiador com doações).
- `doacao.idCampanha`, `anexo.idCampanha`, `prestacao_contas.idCampanha`,
  `validacao.idCampanha` → `ON DELETE CASCADE`.
- `utilizador.email` é `UNIQUE`.
- `categoria.nome` e `metodo_pagamento.nome` são `UNIQUE`.
- `pagamento.referenciaExterna` e `pagamento.idTransacao` são `UNIQUE`; `pagamento.idDoacao` é `UNIQUE` e `ON DELETE CASCADE` sobre `doacao`.

### 5.3 Estado actual vs `apoia.sql`

O ficheiro SQL está **atrasado** em relação à base em uso:

| Dado           | `apoia.sql`         | Base actual                         |
| -------------- | --------------------- | ----------------------------------- |
| Utilizadores   | 8                     | 9                                   |
| Campanhas      | 11 (ids 1–7, 16–19) | 13 (inclui 20 e 21)                 |
| Doações      | 9                     | 16                                  |
| Validações   | 9                     | 12                                  |
| Notificações | 9                     | 12                                  |
| Tabelas        | 19 (inclui `pagamento` e perfis) | 21 (`pais`, `provincia` a mais) |

**Importar `apoia.sql` apaga a base actual** (`DROP TABLE` no início). Serve
para instalação nova, não para actualizar uma base com dados.

### 5.4 Dados de referência

- **Categorias:** Saúde, Educação, Água, Emergência, Ambiente, Cultura,
  Emprego, Tecnologia, Desporto, Habitação, Agricultura, Solidariedade Social,
  Infraestruturas Comunitárias e Protecção Animal.
- **Documentos por categoria:** o mapa em
  `backend/config/documentos_categoria.php` associa cada categoria aos
  documentos de suporte importantes, devolvidos em `categoria/listar`
  (`documentos`) e em `categoria` na API das campanhas. Os formulários de
  nova/editar campanha mostram essa lista automaticamente ao escolher a
  categoria; a página de validação do administrador mostra a mesma orientação.
- **Métodos:** M-Pesa, e-Mola, Transferência bancária, Cartão.
- **Províncias:** lista fixa em PHP (`provinciasMocambique()`), não vem da base.
  A coluna `campanha.provincia` é `VARCHAR(100)`.

### 5.5 Contas de demonstração

O SQL inclui contas de demonstração para os três perfis (administrador, criador
e apoiador). As credenciais não são documentadas aqui e devem ser alteradas ou
removidas antes de qualquer utilização real.

---

## 6. Frontend

### 6.1 Três layouts

| Layout                   | Ficheiros                                     | Usado em                               |
| ------------------------ | --------------------------------------------- | -------------------------------------- |
| **Público**       | `views/layout/header.php` + `footer.php`  | index, explorar, campanha              |
| **Autenticação** | `views/layout/auth-side.php`                | entrar, registo                        |
| **Painel**         | `views/layout/sidebar.php` + `topbar.php` | painel, admin, perfil, contas, recibos |

- **Público:** cabeçalho com marca, navegação, botão de tema e acção de conta;
  rodapé com quatro colunas (plataforma, apoiador, administração, créditos).
- **Autenticação:** duas colunas — lado esquerdo com mensagem, lado direito com
  o cartão do formulário.
- **Painel:** `app-shell` com barra lateral fixa (menu por perfil), barra
  superior com migalhas, sino de notificações e avatar.

Todos os layouts são incluídos com `require __DIR__ . "/../layout/..."`.

### 6.2 Mapa de páginas

| Ficheiro                              | Acesso                                         | Função                                                      |
| ------------------------------------- | ---------------------------------------------- | ------------------------------------------------------------- |
| `views/publico/index.php`           | Público                                       | Hero, estatísticas, destaques, categorias, “como funciona” |
| `views/publico/explorar.php`        | Público                                       | Catálogo com pesquisa, filtro e ordenação                  |
| `views/publico/campanha.php`        | Público (aprovada/encerrada)                  | Detalhe, documentos, contribuições, contas, doação        |
| `views/auth/entrar.php`             | Só visitantes                                 | Login                                                         |
| `views/auth/registo.php`            | Só visitantes                                 | Registo de criador/apoiador                                   |
| `views/auth/sair.php`               | Autenticado                                    | Termina a sessão                                             |
| `views/painel/painel.php`           | Criador                                        | Indicadores e lista das campanhas                             |
| `views/painel/nova-campanha.php`    | Criador                                        | Formulário com foto e documentos                             |
| `views/painel/prestacao-contas.php` | Criador                                        | Despesas e comprovativos                                      |
| `views/painel/minhas-doacoes.php`   | Autenticado (dados só para apoiador)          | Histórico e filtro por método                               |
| `views/painel/perfil.php`           | Autenticado                                    | Dados, password e notificações                              |
| `views/painel/recibo.php`           | Dono da doação, criador da campanha ou admin | Recibo imprimível                                            |
| `views/admin/pendentes.php`         | Administrador                                  | Fila de validação e decisões recentes                      |
| `views/admin/validar.php`           | Administrador                                  | Análise de uma campanha                                      |
| `views/admin/utilizadores.php`      | Administrador                                  | Activar, bloquear e remover contas                            |
| `views/admin/relatorios.php`        | Administrador                                  | Indicadores, gráficos e exportação CSV                     |

### 6.3 Página a página

#### `index.php`

- Carrega todas as campanhas e filtra as `aprovada` em PHP.
- Calcula total arrecadado e apoiadores distintos.
- Usa dois *closures* com cache (`$nomeCriador`, `$apoiadoresDe`) para não
  repetir consultas por cartão.
- Mostra hero com a primeira campanha aprovada, grelha de destaques, chips de
  categorias, grelha de “novas campanhas” e secção “como funciona”.
- **Destaques:** as três campanhas aprovadas com prazo mais próximo.
- **Recentes:** as três mais novas que não estão já em destaque, para as duas
  grelhas nunca repetirem a mesma campanha.

#### `explorar.php`

- `q` → pesquisa SQL (`LIKE` em título/descrição).
- `cat` → filtro por categoria (join em `campanha_categoria`).
- `ordem` → `recentes`, `financiadas`, `prazo`, `meta` (ordenação em PHP com
  `usort`).
- Só mostra campanhas `aprovada`.
- Quando há categoria **e** texto, o texto é filtrado em PHP com `mb_stripos`.

#### `campanha.php`

- 400 linhas; a página mais complexa.
- Se a campanha não existir, ou não for pública e o visitante não for admin nem
  o dono, devolve **404** com uma página simples.
- POST `acao=doar`: exige login, perfil apoiador e campanha `aprovada`.
- Separações por abas: descrição, documentos, contribuições, prestação de contas.
- Calcula percentagem, falta, gasto, saldo e execução.
- Mostra três campanhas relacionadas (mesma categoria primeiro).
- Modal de doação com valores rápidos (200 a 10 000 MT), método e opção anónima.

#### `entrar.php` / `registo.php`

- Se já houver sessão, redireccionam para a área do perfil.
- `entrar` chama `UtilizadorService::login()` e `iniciarSessao()`.
- `registo` exige termos, chama `registar()`, faz login automático e redirecciona.
- Erros são mostrados por `flash` no topo do cartão.

#### `painel.php`

- Só criador; admin vai para `pendentes.php`, apoiador para `minhas-doacoes.php`.
- Quatro indicadores: total arrecadado, campanhas, activas, apoiadores.
- Tabela com filtro por estado (JavaScript) e acção **Encerrar** (POST com
  confirmação).
- Mostra foto da campanha quando existe.

#### `nova-campanha.php`

- Só criador; valida a sessão contra a base (workaround descrito em 4.7).
- Categoria obrigatória na view; restantes regras no controller.
- `dataInicio` é sempre `date("Y-m-d")`.
- Envia `foto` e `ficheiros[]` (`multipart/form-data`).
- Se a campanha for gravada mas um ficheiro falhar, mostra aviso e mantém a
  campanha.
- Pré-visualização em tempo real: contador de descrição, meta formatada e foto.

#### `prestacao-contas.php`

- Só criador.
- Selector de campanha (só as do próprio criador).
- POST `adicionar`: regista despesa e guarda comprovativos.
- POST `remover`: apaga ficheiros do disco e a linha da despesa.
- Calcula recebido, gasto, saldo e execução.

#### `minhas-doacoes.php`

- Qualquer utilizador autenticado, mas só o apoiador vê o histórico.
- Criador/admin recebem uma mensagem explicativa.
- Total, número, média e campanhas distintas.
- Filtro por método é JavaScript (linhas têm `data-metodo`).

#### `perfil.php`

- Dados pessoais (nome/e-mail) e alteração de password.
- Confirmação de password é verificada na view.
- Mostra as cinco notificações mais recentes, com etiqueta “Nova”/“Lida”.
- Botões “Marcar como lida” e “Marcar todas como lidas”; a coluna `lida` passa
  a 1 e a topbar deixa de mostrar o ponto de aviso.

#### `recibo.php`

- Autorização: administrador; apoiador dono da doação; criador dono da campanha.
- Caso contrário, 404 em texto simples.
- Botão de impressão usa `window.print()`.

#### `admin/pendentes.php`

- Só administrador.
- Quatro indicadores e fila de campanhas `pendente`.
- Tabela de decisões recentes (8 últimas) com campanha, criador, decisão, data e
  administrador.

#### `admin/validar.php`

- Só administrador.
- Se a campanha já não estiver `pendente`, qualquer POST é recusado.
- O botão **Abrir checklist de validação** (cartão Decisão) abre o popup
  `#modal-checklist` com a **checklist de verificação de coerência** de cinco
  itens (título/descrição/categoria, meta/orçamento, prazo, documentos, conteúdo
  falso/proibido/duplicado), cada um com Sim/Não.
- A aprovação exige os cinco itens conformes; a API `campanha/aprovar` recalcula
  a checklist e recusa a publicação com `422` se algum item falhar. Se algum
  falhar, o administrador deve rejeitar com justificação.
- O formulário de aprovação está dentro do popup da checklist e mantém
  `csrfCampo()`.
- Aprovar → `ValidacaoService::aprovar()` + `NotificacaoService::enviar()`.
- Rejeitar → exige motivo ≥ 15 caracteres (view) e ≤ 500 (controller).
- Mostra documentos, dados do criador e histórico de decisões.

#### `admin/utilizadores.php`

- Só administrador.
- Não permite alterar a própria conta.
- Bloquear/activar e remover (com `temRegistos()` como barreira).
- Pesquisa e filtro de perfil são feitos no browser.

#### `admin/relatorios.php`

- Período: últimos 6 meses, este ano ou tudo.
- Indicadores: arrecadado, contribuições, taxa de conclusão, doação média.
- Gráfico de barras mensal (CSS puro).
- Gráfico de donut por categoria com `conic-gradient`.
- Top 5 campanhas por arrecadação.
- `?export=csv` gera CSV com BOM UTF-8 e separador `;`.

### 6.4 CSS — `public/css/estilo.css`

693 linhas, organizadas em 21 secções comentadas:

| #  | Secção                               |
| -- | -------------------------------------- |
| 1  | Variáveis e base                      |
| — | Tema escuro (`[data-tema="escuro"]`) |
| 2  | Utilitários                           |
| 3  | Botões                                |
| 4  | Cabeçalho público                    |
| 5  | Hero                                   |
| 6  | Secções                              |
| 7  | Cartões de campanha                   |
| 8  | Cartões genéricos                    |
| 9  | Alertas e toast                        |
| 10 | Modal                                  |
| 11 | Tabelas                                |
| 15 | App shell (painéis)                   |
| 16 | Abas e passos                          |
| 17 | Detalhe de campanha                    |
| 18 | Autenticação                         |
| 19 | Gráficos simples                      |
| 20 | Rodapé                                |
| 21 | Responsivo                             |

#### Sistema de design

- Variáveis CSS em `:root`: cores (`--primary`, `--accent`, `--ink`, `--muted`,
  `--line`, `--bg`, `--card`, estados), raios, sombras, anel de foco e fonte.
- Modo claro: fundo `#f7f9fb`, cartões brancos, primário verde-azulado `#0f766e`.
- Modo escuro: fundo `#000`, cartões `#0a0a0a`, primário azul `#3b82f6`,
  sidebar e hero em azul escuro.
- O tema é aplicado por `data-tema="escuro"` no `<html>`.

#### Responsivo

- `1080px` — reduz colunas de grelhas.
- `900px` — esconde a navegação pública atrás do botão; sidebar passa a gaveta.
- `720px` — uma coluna, tabelas com scroll, cabeçalho compacto.

#### Estilos removidos

A limpeza retirou as regras sem uso listadas na secção [8.4](#84-removido-do-css).

### 6.5 JavaScript — `public/js/app.js`

406 linhas, uma IIFE com jQuery. **Não faz validação de dados**: só interface.
Expõe `window.Apoia` com `icone`, `mt` e `toast`.

| Bloco                | O que faz                                                                                                                                |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Sprite SVG           | Injecta 35 ícones no `<body>` e permite `<use href="#i-...">`                                                                       |
| Tema                 | Lê `localStorage["apoia-tema"]`, aplica, alterna pelo botão `#btn-tema`; usa `prefers-color-scheme` quando não há preferência |
| `Apoia.toast`      | Notificação flutuante com fecho e temporizador                                                                                         |
| Modais               | Abre/fecha por `data-modal-open`/`data-modal-close`, clique no fundo e `Escape`                                                    |
| Abas                 | `data-tab` / `data-panel` no detalhe da campanha                                                                                     |
| Menus                | `nav-toggle` (público) e `data-sidebar-toggle` (painel)                                                                             |
| Âncoras             | Scroll suave dentro da mesma página                                                                                                     |
| Confirmação        | `form[data-confirmar]` pede confirmação antes de submeter                                                                            |
| Upload de documentos | Clique, arrastar, lista de nomes e aviso de > 10 MB                                                                                      |
| Foto da campanha     | Pré-visualização, validação de tipo/tamanho, remoção                                                                              |
| Nova campanha        | Contador de descrição e meta formatada                                                                                                 |
| Doação             | Botões de montante preenchem o campo                                                                                                    |
| Filtros              | Campanhas por estado, doações por método, utilizadores por nome/perfil                                                                |

Como o script está no fim do `<body>`, o tema é aplicado **depois** do primeiro
desenho. Em ligações lentas pode haver um breve flash claro antes do escuro.

### 6.6 Regras de saída HTML

- Todo o texto vindo da base passa por `e()`.
- Números formatados por `mt()`, `mt2()`, `number_format()`.
- Datas por `dataCurta()` / `dataLonga()`.
- HTML construído em PHP (`cartaoCampanha`, `badgeEstado`) já recebe texto
  escapado.
- No frontend actual, todas as interpolações de dados em HTML passam por
  `Apoia.esc()`; as imagens de campanha são aplicadas via CSS/URL controlada.
- `mostrarFlash()` escapa a mensagem.
- Conteúdo de utilizador em atributos (`value`, `data-*`) também usa `e()`.

---

## 7. Fluxos principais

### 7.1 Registo e login

```
Registo
  formulário → valida termos (view)
             → UtilizadorService::registar()
                 → valida campos
                 → password_hash()
                 → UtilizadorDAO::registar()  [transacção: utilizador + papel]
             → login automático
             → redireccionamento por perfil

Login
  formulário → UtilizadorService::login()
                 → buscarPorEmail()
                 → password_verify()
                 → estado == activo
             → iniciarSessao() (regenera id)
             → redireccionamento por perfil
```

### 7.2 Ciclo de vida da campanha

```
criador submete
      │
      ▼
  [pendente] ──aprovar──▶ [aprovada] ──encerrar──▶ [encerrada]
      │                        │   │
      │                        │   └──dataLimite passou──▶ [encerrada] (automático)
      │                        └──suspender──▶ [suspensa]
      └──rejeitar──▶ [rejeitada]
```

- Só `aprovada` recebe doações.
- `dataLimite` é inclusiva até ao fim desse dia; `aceitaDoacoes` exige
  `estado = aprovada` e `dataLimite >= hoje`.
- No primeiro pedido à API após o prazo, `CampanhaService::fecharExpiradas()`
  fecha automaticamente as `aprovada` com `dataLimite < hoje` e notifica o
  criador.
- `encerrada` continua visível, mas o botão de doação fica desactivado e a
  página mostra o resultado da meta.
- Se a meta não for atingida, o valor arrecadado **fica com o criador** e as
  doações **não são reembolsadas**.
- `rejeitada` só é visível para o dono e para o administrador.
- Cada decisão grava uma linha em `validacao` e uma notificação ao criador.

### 7.3 Doação

**Transferência bancária / Cartão (doação pendente):**

```
Página campanha.html → Apoia.api('doacao', 'criar', POST + CSRF)
  → exige login e perfil apoiador
  → DoacaoService::criarPendente()
      → valida ids, valor ≥ 50
      → verifica aceitaDoacoes() (estado = aprovada e dataLimite ≥ hoje)
      → DoacaoDAO::registar()
          → BEGIN
          → SELECT estado, dataLimite FROM campanha ... FOR UPDATE
          → recusa se não estiver aprovada ou se dataLimite < hoje
          → INSERT doacao (estado pendente)
          → COMMIT (sem creditar a campanha)
  → a UI informa que o pagamento aguarda confirmação
```

**Mobile money — M-Pesa / e-Mola (ePay ou modo simulado):**

```
Página campanha.html → modal de doação mostra campo de telefone
  → valida número/prefixo (M-Pesa 84/85; e-Mola 86/87) e tecto
  → Apoia.api('doacao', 'criar', POST + CSRF)
      → PagamentoService::iniciarDoacaoMobile()
          → modo epay (chave configurada) ou simulado (local sem chave / modo=simulado)
          → DoacaoService::criarPendente()
              → INSERT doacao (estado pendente) — NÃO credita a campanha
          → INSERT pagamento (estado pendente, referência DOA-…)
          → [epay] POST /v1/payments (Idempotency-Key) → idTransacao + payment_url
                   POST /v1/payments/{id}/charge (method, phone, customer_*)
                   resposta 202 → pendente, polling_interval, remaining_seconds
          → [simulado] marca pagamento como simulado e devolve simulado=true
      → resposta { id, estado: 'pendente', pagamento, pollingInterval, ... }
  → ecrã “A aguardar confirmação no telemóvel”
  → polling Apoia.api('doacao', 'estadoPagamento', { idDoacao })
      → PagamentoService::estadoDoacao()
          → [epay] GET /v1/payments/{id}/status (autenticado, server-to-server)
          → [simulado] confirma após simuladoAtrasoSegundos; falha conforme sufixo
          → paid    → PagamentoDAO::confirmarPagamento() [transacção idempotente]
                      → doacao → confirmada + campanha.valorArrecadado += valor
                      → pagamento → pago/pagoEm
          → failed/cancelled → PagamentoDAO::falharPagamento()
                      → doacao → falhada, pagamento → falhado/cancelado, sem crédito
  → confirmação na UI + actualização do painel de contribuições
```

Em paralelo, a ePay pode chamar o webhook `backend/api/index.php?object=pagamento&funcao=webhook`
com o corpo assinado em `X-EducavelPay-Signature` (HMAC-SHA256 do corpo bruto
com a chave secreta): o controller valida a assinatura, chama
`PagamentoService::processarWebhook()` e aplica o estado (`paid`/`failed`/
`cancelled`) com a mesma lógica idempotente. Se o pagamento falhar antes de
chegar ao provedor (erro de rede, chave inválida, resposta inválida), a API
marca o pagamento como falhado e a doação como `falhada`, sem crédito, e
devolve o erro ao utilizador. Só as doações `confirmadas` aparecem nas
listagens públicas e contam para `valorArrecadado`, apoiadores e estatísticas.

O valor arrecadado é **incrementado**, nunca recalculado. Isto significa que
alterações manuais na tabela `doacao` não actualizam a campanha.

### 7.4 Prestação de contas

```
criador abre prestacao-contas.html?campanha=N
  → escolhe campanha (só as suas, aprovadas ou encerradas)
  → adiciona despesa
      → PrestacaoContasService::registar()
          → recusa campanhas que não estejam aprovadas ou encerradas
          → rejeita data futura
          → rejeita valor acima do saldo disponível
      → guardarAnexo() para cada comprovativo
  → recebido = campanha.valorArrecadado
  → gasto    = SUM(prestacao_contas.valorUtilizado)
  → saldo    = recebido - gasto
  → execução = gasto / recebido
```

O formulário mostra o saldo disponível e a data limite `max` é o dia de hoje; a
validação oficial continua no controller.

O apoiador vê os mesmos valores na aba “Prestação de contas” da campanha.

### 7.5 Validação pelo administrador

```
admin/pendentes.html                admin/publicadas.html
  → escolhe campanha pendente          → escolhe campanha publicada
  → admin/validar.html                 → admin/validar.html?origem=publicadas
      → aprovar: validacao + estado aprovada + notificação
      → rejeitar: motivo ≥ 15 → validacao + estado rejeitada + notificação
      → suspender (campanha aprovada/encerrada): motivo ≥ 15 →
           validacao (decisao = suspensa) + estado suspensa + notificação
           (a campanha sai do catálogo público e deixa de receber doações)
```

### 7.6 Recibo

```
apoiador → minhas-doacoes.php → recibo.php?id=N
  → verifica se a doação existe
  → autoriza se: admin, dono da doação, ou criador da campanha
  → mostra doador, método, campanha, valor e estado
  → botão Imprimir (window.print)
```

---

## 8. Código morto

A limpeza removeu os métodos, getters, regras CSS e ícones que nenhuma página
usava. A verificação foi repetida em todas as views, `bootstrap.php` e
`app.js`; os nomes abaixo já não existem no código.

### 8.1 Removido dos controllers

| Ficheiro                                      | Métodos removidos                                                                |
| --------------------------------------------- | --------------------------------------------------------------------------------- |
| `backend/api/Services/CampanhaService.php`  | `actualizarValor`, `metaAtingida`                                             |
| `backend/api/Services/DoacaoService.php`    | `totalPorCampanha`, `porMes`, `reembolsar`, `totalGeral`, `contarGeral` |
| `backend/api/Services/CategoriaService.php` | `criar`                                                                         |
| `backend/api/Services/AnexoService.php`     | `buscarPorId`, `apagar`                                                       |

> `DoacaoDAO::totalGeral()` e `contarGeral()` **mantêm-se**: são usados
> internamente por `totalGeralDesde(null)` e `contarGeralDesde(null)`.

### 8.2 Removido dos DAOs

| Ficheiro                         | Métodos removidos                               |
| -------------------------------- | ------------------------------------------------ |
| `backend/dao/CampanhaDAO.php`  | `actualizar`, `actualizarValor`              |
| `backend/dao/DoacaoDAO.php`    | `totalPorCampanha`, `porMes`, `reembolsar` |
| `backend/dao/CategoriaDAO.php` | `criar`                                        |
| `backend/dao/AnexoDAO.php`     | `buscarPorId`, `apagar`                      |

### 8.3 Removido dos modelos

| Ficheiro                              | Getter removido    |
| ------------------------------------- | ------------------ |
| `backend/model/MetodoPagamento.php` | `getActivo`      |
| `backend/model/Anexo.php`           | `getIdAnexo`     |
| `backend/model/Validacao.php`       | `getIdValidacao` |

> `Notificacao::getIdNotificacao` **mantém-se**: é usado pelo botão “Marcar
> como lida” em `perfil.php`.

### 8.4 Removido do CSS

`.tela`, `.badge-info`, `.progress.warn`, `.progress.full`,
`.container-narrow`, `.col`, `.mt-0`, `.mb-24`, `.mb-32`, `.nowrap`, `.mono`,
`.btn-dark`, `.btn.is-disabled`, `.campaign-grid.compact`, `.thumb-tag`,
`.field.is-invalid`, `.field.is-valid`, `.field-error`, `.field-ok`,
`.input-note`, `.modal-lg`, `.cell-main`, `.table-actions`, `.step.is-done`,
`.timeline`, `.timeline-item` e `.auth-quote`.

> `.icon-btn .ping` **mantém-se**: passou a ser usado pela topbar.

### 8.5 Ícones SVG removidos

`home`, `filter`, `mail` e `card`.

### 8.6 O que continua sem uso

| Objecto                 | Situação                                                                                                    |
| ----------------------- | ------------------------------------------------------------------------------------------------------------- |
| `comentario` (tabela) | Só aparece numa subconsulta de `UtilizadorDAO::temRegistos()`. A interface de comentários já não existe |
| `pais` (tabela)       | Existe na base, não está no SQL, nenhum PHP consulta                                                        |
| `provincia` (tabela)  | Existe na base, não está no SQL, nenhum PHP consulta                                                        |

---

## 9. Inconsistências e riscos

| #  | Assunto                      | Detalhe                                                                            | Impacto                                                              |
| -- | ---------------------------- | ---------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| 1  | `apoia.sql` desactualizado | 11 campanhas contra 13 na base; faltam ids 20 e 21                                 | Importar o SQL perde dados                                           |
| 2  | `README.md` actualizado    | Documenta `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` e o ficheiro local | —                                                                   |
| 3  | Credenciais fora do código | `conexao.php` lê ambiente/`conexao.local.php` (ignorado)                          | —                                                                   |
| 4  | Anexos validados            | `ficheiroValido()` valida MIME real, cabeçalho e extensão                         | —                                                                   |
| 5  | Sessão revalidada          | Estado da conta e versão da password são verificados em cada pedido              | —                                                                   |
| 6  | Uma ligação PDO por DAO    | `new Database()` em cada construtor                                              | Várias ligações por página                                       |
| 7  | Tema com flash               | Script no fim do `<body>`                                                        | Breve fundo claro antes do escuro                                    |
| 8  | `mb_strlen` no motivo      | Só na view                                                                        | Chamadas directas ao controller escapam ao mínimo de 15             |
| 9  | Sem paginação              | `listar()` traz tudo                                                             | Cresce mal com muitos registos                                       |
| 10 | Sem testes                   | Verificação manual                                                               | Regressões silenciosas                                              |

> As falhas de prazo, prestação de contas, notificações, correção de campanha,
> duplicação da página inicial, aviso ao administrador e CSRF estão resolvidas —
> ver secção 12.

---

## 10. Executar e testar

### Com Apache/XAMPP

Colocar a pasta em `htdocs` e abrir:

```
http://localhost/CrowdLink/frontend/index.html
```

### Com o servidor embutido

A partir da raiz do projecto (`CrowdLink/`):

```bash
php -S 127.0.0.1:8099
```

E abrir `http://127.0.0.1:8099/frontend/index.html`.

### Pagamentos (ePay)

As doações M-Pesa/e-Mola usam a API da ePay
(`https://checkout.epay.co.mz/api/v1`). A configuração está em
`backend/config/pagamentos.php` e aceita variáveis de ambiente
(`EPAY_SECRET_KEY`, `EPAY_API_URL`, `EPAY_WEBHOOK_URL`,
`PAGAMENTOS_URL_PUBLICA`) ou overrides em `backend/config/pagamentos.local.php`
(ignorado pelo Git):

- `modo = "auto"` (por omissão): usa a ePay se houver `chaveApi`; em ambiente
  local (`REMOTE_ADDR`/`SERVER_ADDR` locais) sem chave usa o modo `simulado`;
  noutro host sem chave os pagamentos online ficam indisponíveis (503);
- `modo = "epay"`: exige chave real (`sk_test_…`/`sk_live_…`);
- `modo = "simulado"`: simula localmente a confirmação após
  `simuladoAtrasoSegundos` e falhas nos telefones terminados em `0000001` a
  `0000004`.

O webhook é `backend/api/index.php?object=pagamento&funcao=webhook` e só aceita
POST com a assinatura `X-EducavelPay-Signature` válida (HMAC-SHA256 do corpo
bruto com a chave secreta). Requer uma URL pública HTTPS em produção
(`urlPublica`/`callbackUrl`). Em desenvolvimento local não é necessário
configurar webhook: o estado é confirmado por polling server-to-server
(`GET /v1/payments/{id}/status`). Para uma base de dados existente, aplicar
`backend/database/migracao_pagamentos.sql`.

### Verificações rápidas

```bash
# sintaxe de todos os PHP
find . -name "*.php" -exec php -l {} \;

# sintaxe dos JavaScript da nova interface
for f in frontend/assets/js/*.js; do node --check "$f"; done

# páginas HTML e API
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8099/frontend/index.html
curl -s -o /dev/null -w "%{http_code}\n" "http://127.0.0.1:8099/backend/api/index.php?object=campanha&funcao=home"
```

> As páginas `frontend/*.html` usam caminhos relativos e chamadas `fetch`/jQuery; por
> isso devem ser abertas por HTTP (Apache/XAMPP ou `php -S`), não por `file://`.

### Roteiro manual

1. Entrar com cada um dos três perfis.
2. Confirmar que cada perfil só vê a sua área.
3. Submeter uma campanha com foto e documento.
4. Aprovar com o administrador e confirmar a notificação.
5. Doar como apoiador (transferência/cartão e, com M-Pesa/e-Mola, aguardar a confirmação no telemóvel ou a simulação local) e ver o valor actualizado.
6. Lançar uma despesa com comprovativo.
7. Abrir o recibo, imprimir/guardar em PDF e enviar por e-mail.
8. Alternar o tema claro/escuro e recarregar.
9. Testar envios inválidos e confirmar que as contagens da base não mudam.

---

## 11. Simplificações recomendadas

A limpeza de código morto, os parciais de `<head>`/scripts e o CSRF já foram
aplicados (secção 12). O que resta, por ordem de ganho e risco:

### Prioridade 1 — base de dados

1. Tirar a subconsulta de `comentario` em `UtilizadorDAO::temRegistos()`.
2. Decidir o destino de `comentario`, `pais` e `provincia` (apagar ou manter).
3. Gerar um `apoia.sql` novo a partir da base actual, se for para entregar com
   os dados de demonstração.

> Os pontos 2 e 3 são destrutivos e exigem autorização.

### Prioridade 2 — robustez (opcional)

4. Ligação PDO partilhada.
5. Mover credenciais para um ficheiro de configuração não versionado.
6. Verificação MIME também nos anexos.
7. Paginação nas listagens.

---

## 12. Correções aplicadas

Registo das correcções de lógica/UX e da limpeza estrutural feitas depois da
análise inicial. A validação oficial continua em PHP; nenhuma alteração depende
de JavaScript.

| # | Falha                                                                                 | Correção                                                                                                                                                                                                                         |
| - | ------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1 | O prazo não bloqueava doações: `campanhaEncerrada()` só olhava para `estado`. | Novo helper `campanhaAceitaDoacoes()` (aprovada e `dataLimite` ≥ hoje) e `DoacaoDAO::aceitaDoacoes()`. O botão passa a “Prazo terminado” e o POST é recusado.                                                           |
| 2 | Prestação de contas aceitava datas futuras e despesas acima do arrecadado.          | `PrestacaoContasService::registar()` recusa data futura e valor acima do saldo. O formulário mostra o saldo e limita a data a hoje.                                                                                             |
| 3 | As notificações nunca ficavam lidas.                                                | `NotificacaoDAO::marcarComoLida($id,$idUtilizador)` valida o dono; `marcarTodasComoLidas()` e `contarNaoLidas()`. Botões em `perfil.php` e ponto `.ping` na topbar.                                                     |
| 4 | Campanha rejeitada não podia ser corrigida.                                          | `CampanhaService::editar()` (dono + estado pendente/rejeitada) e `CampanhaDAO::actualizarComCategoria()` numa transacção. Nova view `views/painel/editar-campanha.php`, ligada pelo botão “Corrigir” em `painel.php`. |
| 5 | “Destaques” e “recentes” mostravam as mesmas campanhas.                           | Destaques ordenados pelo prazo mais próximo; recentes são as mais novas que não estão em destaque.                                                                                                                             |
| 6 | O administrador não era avisado de campanhas novas.                                  | `NotificacaoDAO::enviarParaAdministradores()` é chamado ao criar (`nova-campanha.php`) e ao reenviar uma correção (`editar-campanha.php`).                                                                                |
| 7 | Campanhas continuavam `aprovada` depois do prazo e a meta não atingida não tinha regra definida. | `CampanhaDAO::fecharExpiradas()` (transacção + `FOR UPDATE`) e `CampanhaService::fecharExpiradas()` fecham automaticamente as `aprovada` expiradas, notificam o criador e mantêm o valor arrecadado quando a meta não é atingida (sem reembolso). `DoacaoDAO::registar()` volta a validar estado/prazo com a campanha bloqueada. A API expõe `metaAtingida`; a UI mostra o resultado ao criador e na campanha encerrada. |

### 12.1 Limpeza estrutural

| Alteração          | Detalhe                                                                                                                                                                                               |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| CSRF                 | `csrfToken()`, `csrfCampo()` e `verificarCsrf()` em `bootstrap.php`. Os 16 formulários POST recebem o campo e o `bootstrap.php` verifica o token em qualquer POST (403 sem token válido). |
| Código morto        | Removidos 10 métodos de controller, 8 de DAO, 3 getters, 26 regras CSS e 4 ícones (secção 8).                                                                                                     |
| Cabeçalho e scripts | `views/layout/head.php` e `views/layout/scripts.php`; as 16 views deixaram de repetir `<!DOCTYPE html>`, `<head>` e os dois `<script>`.                                                     |
| `papelDaConta()`   | Movida de `views/admin/utilizadores.php` para `bootstrap.php`.                                                                                                                                    |
| `ValidacaoDAO`     | Acrescentado à lista de DAOs do bootstrap; o `require` manual saiu do controller.                                                                                                                  |
| Tema escuro          | Bloco movido para o fim do CSS e reescrito com variáveis; `!important` caiu de 23 para 2 (apenas `.hide` e a grelha responsiva).                                                                 |
| Estilos inline       | Os repetidos passaram a classes (`.label-caps`, `.w-auto`, `.table-flush`, `.stat-icon-static`, `.list-row`, `.grid-form`, `.actions-end`, `.span-all`, etc.).                        |

### 12.2 Checklist do administrador

A página `views/admin/validar.php` passou a mostrar a checklist de verificação
de coerência usada na análise das campanhas:

| Nº | Item a verificar                                          | Sim | Não |
| --- | --------------------------------------------------------- | --- | ---- |
| 1   | Título, descrição, categoria e província preenchidos e coerentes | ○ | ○ |
| 2   | Meta financeira definida                              | ○  | ○   |
| 3   | Data limite definida                                  | ○  | ○   |
| 4   | Documento de suporte anexado                          | ○  | ○   |
| 5   | Sem título duplicado nem elementos suspeitos detectados | ○ | ○ |

- A página `views/admin/validar.php` mantém o layout anterior à inclusão da
  checklist: campanha, descrição e documentos na coluna principal; criador,
  decisão, histórico e regra do sistema na coluna lateral.
- O cartão **Decisão** tem o botão **Abrir checklist de validação**, que abre o
  popup `#modal-checklist` sem recarregar a página (através do mecanismo de
  modais já existente em `public/js/app.js`).
- Cada linha tem duas opções (Sim/Não) e a tabela está dentro do formulário de
  aprovação no popup, com `csrfCampo()`.
- No POST `acao=aprovar`, o PHP confirma que os cinco itens existem e estão
  marcados como `sim`; se algum estiver em falta ou como `nao`, mostra os
  números dos itens a corrigir e volta à página sem gravar nada.
- Enquanto houver um item marcado como **Não**, o CSS (`:has`) mostra um aviso
  no popup e desactiva visualmente o botão **Aprovar e publicar**; a verificação
  oficial continua a ser feita em PHP.
- A rejeição continua independente, com motivo obrigatório.
- A tabela usa a classe `.table-checklist` e o popup usa `.modal-lg` para não
  criar scroll horizontal em ecrãs estreitos.

---

## 13. Nova interface HTML + API JSON

### 13.1 Visão geral

A migração substituiu a interface antiga por uma camada de apresentação
**sem PHP nas views** e um backend JSON próprio. A interface antiga em `views/`
foi removida em 19/12/2026, depois de a nova interface e a API terem sido
validadas:

```text
frontend/*.html  (HTML puro + Bootstrap 5 + jQuery local)
    │  apoia.js / publicas.js / auth.js / painel.js / admin.js
    ▼
Apoia.api()  →  backend/api/index.php?object=<recurso>&funcao=<acção>
    │  sessão PHPSESSID partilhada + X-CSRF-Token
    ▼
*ApiController  →  backend/api/Services/*Service (regras)  →  backend/dao + backend/model  →  MySQL (`apoia`)
    │
    ▼
JSON { ok: true, dados: ... }  ou  { ok: false, erro, campos }
```

- O URL das páginas novas é `frontend/<pagina>.html` (por exemplo
  `frontend/campanha.html?id=1`); a API é `backend/api/index.php`.
- Não há PHP dentro de `frontend/*.html`: o layout, a sessão, o tema, a validação e
  os dados são tratados por JavaScript.
- A API reutiliza os modelos, DAOs (SQL com prepared statements) e services de
  regras de negócio já existentes, voltando a validar tudo antes de gravar.
- Bootstrap 5.3.3 e jQuery 3.7.1 estão guardados localmente em `frontend/assets/`
  (`css/bootstrap.min.css`, `js/bootstrap.bundle.min.js`, `js/jquery.min.js`).

### 13.2 Páginas em `frontend/`

| Área / layout                 | Páginas                                                                                                 | `body`                                                     | Script          |
| ------------------------------ | -------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ | --------------- |
| Público (`publico`)         | `index.html`, `explorar.html`, `campanha.html`                                                     | `data-layout="publico"`                                    | `publicas.js` |
| Autenticação (`auth`)      | `entrar.html`, `registo.html`, `recuperar-password.html`, `redefinir-password.html`                  | `data-layout="auth"`, `data-page="entrar"`/`"registo"`/`"recuperar-password"`/`"redefinir-password"` | `auth.js`     |
| Criador (`app`)              | `painel.html`, `nova-campanha.html`, `editar-campanha.html`, `prestacao-contas.html`             | `data-layout="app"`, `data-perfil="criador"`, `data-funcionalidade` | `painel.js`   |
| Qualquer autenticado (`app`) | `perfil.html`, `recibo.html`, `minhas-doacoes.html`                                                | `data-layout="app"` (sem `data-perfil`); `minhas-doacoes.html` com `data-funcionalidade="Consultar doações e recibos"` | `painel.js`   |
| Administração (`app`)      | `admin/pendentes.html`, `admin/publicadas.html`, `admin/validar.html`, `admin/utilizadores.html`, `admin/perfis.html`, `admin/relatorios.html` | `data-layout="app"`, `data-perfil="administrador"`, `data-funcionalidade` (excepto `admin/perfis.html`) | `admin.js`    |

Total: **20 páginas HTML puras**. Cada `body` pode ainda indicar
`data-page`, `data-activo` (item activo da sidebar), `data-crumbs` (HTML
estático seguro), `data-perfis` e `data-funcionalidade` (funcionalidade
necessária; se o perfil não a tiver, o layout redirecciona para
`Apoia.homePerfil(tipo)`).

**Layout injectado (`Apoia.iniciarLayout`):**

- `publico`: insere `header.site-header` e `footer.site-footer` e mostra flash
  no topo do primeiro `.container`.
- `app`: valida sessão, perfil e `data-funcionalidade`; se não houver sessão
  redirecciona para `entrar.html?next=...`; se o perfil ou a funcionalidade não
  corresponderem redirecciona para `Apoia.homePerfil(tipo)` (que escolhe a
  primeira área permitida, garantindo que «Perfis» fica sempre acessível ao
  administrador). Constrói `.app-shell` com `aside.sidebar`,
  `.sidebar-backdrop`, `.topbar` (menu, crumbs, tema, notificações, avatar) e
  move `main.page` para dentro de `.app-main`.
- `auth`: o HTML das páginas de autenticação contém
  `.auth-wrap > .auth-side + .auth-main > .auth-tema + .auth-card`; o
  `iniciarLayout` só injecta o sprite SVG, obtém a sessão e consome o flash
  antes do `h1` de `.auth-card`.
- Se já existir sessão noutra página de autenticação, o utilizador segue para
  `next` seguro ou para a página inicial do seu perfil
  (`admin/pendentes.html`, `painel.html` ou `minhas-doacoes.html`). A página
  `redefinir-password.html` é a excepção: aceita sempre o token para permitir
  concluir a recuperação (o backend termina a sessão após a troca de password).

**Tema e CSS (`frontend/assets/css/apoia.css`):**

- Carregado depois de `bootstrap.min.css`.
- Modo claro mantém a aparência original; modo escuro usa `data-tema="escuro"`
  no `<html>` + `data-bs-theme="dark"` no Bootstrap, com fundo preto
  (`#000`) e azul escuro nos componentes.
- A preferência é guardada em `localStorage` (`apoia-tema`); o botão
  `[data-btn-tema]` alterna claro/escuro.
- Modais usam Bootstrap 5 (`.modal.fade`, `bootstrap.Modal`), com abertura por
  `[data-modal-open="#id"]` e fecho por `[data-bs-dismiss="modal"]`.
  `Apoia.confirmar(mensagem, titulo, textoBotao)` cria um modal de confirmação
  dinâmico e devolve `Promise<boolean>`.
- Breakpoints responsivos em `1080px`, `900px` (sidebar passa a off-canvas com
  botão `[data-sidebar-toggle]` e backdrop) e `720px` (grelhas a uma coluna,
  modais em coluna, etc.). Há regras de impressão para o recibo.

### 13.3 JavaScript

| Ficheiro                           | Responsabilidade                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| ---------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `frontend/assets/js/apoia.js`    | Núcleo `Apoia`: `esc`, formatação (`mt`, `mt2`, `numero`, datas, `pct`), `api`, `get`, `post` e `postForm` (ligação a `backend/api/index.php`), sessão e CSRF, tema, layout (`iniciarLayout`), flash (`irPara`, `consumirFlash`), validação (`validar`, `mostrarErros`, `mostrarErroApi`, `limparErros`, `botaoOcupado`), uploads (`configurarFoto`, `configurarFicheiros`), modais/toasts/`confirmar`, notificações, ícones SVG e helpers de campanhas/províncias. |
| `frontend/assets/js/publicas.js` | Página inicial (destaques/recentes), explorar (pesquisa, categorias, ordenação) e detalhe da campanha (galeria, descrição, documentos, prestação de contas, doação, relacionadas).                                                                                                                                                                                                                                                                                                                                 |
| `frontend/assets/js/auth.js`     | Login, registo e recuperação de password (pedido de link, validação do token e definição da nova password), validação de `next` seguro, actualização de `Apoia.csrf`/`Apoia.utilizador` e flash pós-login/registo/redefinição.                                                                                                                                                                                                                                                                            |
| `frontend/assets/js/painel.js`   | Painel do criador, nova campanha, editar/reenviar campanha, prestação de contas, minhas doações, recibo e perfil (dados, password, notificações).                                                                                                                                                                                                                                                                                                                                                                     |
| `frontend/assets/js/admin.js`    | Campanhas pendentes, campanhas publicadas (consulta, filtro por categoria e suspensão), análise/validar (checklist automática e rejeição), utilizadores (pesquisa, filtro, bloquear/activar/remover) e relatórios (período, gráfico mensal, donut de categorias, top 5 e CSV).                                                                                                                                                                                                                                                                  |

**Detalhes do núcleo:**

- `Apoia.raiz` resolve a raiz do projecto a partir do `src` de `apoia.js`;
  `Apoia.url(caminho)` constrói URLs para `backend/uploads/...` e `backend/api/index.php`;
  `Apoia.appUrl(caminho)` constrói URLs para páginas dentro de `frontend/`
  (funciona a partir de `frontend/` e de `frontend/admin/`). `Apoia.irPara()` resolve
  caminhos relativos como relativos a `frontend/`.
- `Apoia.api(object, funcao, opcoes)`:
  - GET: `object`, `funcao` e restantes parâmetros na query string;
  - POST: `object`/`funcao` (e `opcoes.params`) na query string; corpo JSON ou
    `FormData` (`postForm`), com `Content-Type` adequado;
  - envia `X-CSRF-Token` em POST; em 403 `"Pedido inválido"` renova o token e
    repete **uma vez**;
  - em 401 fora do layout `auth`, redirecciona para `entrar.html?next=...`.
- `next` seguro (login/registo): só aceita páginas conhecidas da lista de 16
  páginas relativas a `frontend/` (`index`, `explorar`, `campanha`, `painel`,
  `nova-campanha`, `editar-campanha`, `minhas-doacoes`, `perfil`,
  `prestacao-contas`, `recibo`, `admin/pendentes`, `admin/publicadas`,
  `admin/validar`, `admin/utilizadores`, `admin/perfis`, `admin/relatorios`), rejeitando vazio, `\`, início `/`,
  `..` e esquemas como `http:`/`javascript:`; permite query string/hash.
- Flash: `Apoia.irPara(url, mensagem, tipo)` guarda a mensagem em
  `sessionStorage('apoia-flash')`; `consumirFlash()` mostra-a como `.alert`
  (e remove-a ao fim de 9 s).
- `Apoia.esc` escapa `& < > " '` antes de inserir dados no DOM; o mesmo cuidado
  é aplicado no PHP da API com `htmlspecialchars()`/`e()`.

### 13.4 API JSON (`backend/api/`)

- `backend/api/index.php` é o front controller único; recebe `object` e `funcao` por
  `$_GET` e dados por JSON ou `FormData`.
- `backend/api/bootstrap.php` inicia a sessão com cookie `HttpOnly` e `SameSite=Lax`,
  liga ao PDO, carrega modelos, DAOs, os 10 services de regras de negócio (em
  `backend/api/Services/`, incluindo `PagamentoService` e `PerfilService`) e os 12
  `*ApiController.php` (em `backend/api/Controllers/`, incluindo
  `PagamentoApiController` e `PerfilApiController`), os helpers
  (`backend/api/helpers/basic.php`, `backend/api/helpers/foto_campanha.php`,
  `backend/api/helpers/ValidarDados.php`, `backend/api/helpers/recuperacao.php`,
  `backend/api/helpers/pagamentos.php`),
  `backend/config/upload.php`, `backend/config/recuperacao.php`,
  `backend/config/pagamentos.php`, `backend/api/Auth.php` e
  `backend/api/serializers.php`.
- CSRF próprio: todos os POST exigem o header `X-CSRF-Token` (obtido em
  `auth/me`, `auth/entrar` ou `auth/registo`), **excepto** o webhook
  `pagamento/webhook`, que é chamado pela ePay sem sessão e validado pela
  assinatura HMAC-SHA256.
- Resposta de sucesso: `{ "ok": true, "dados": ... }`.
- Resposta de erro: `{ "ok": false, "erro": "...", "campos": {...} }` com
  códigos HTTP `401` (sessão/assinatura do webhook), `403` (permissão/CSRF),
  `404`, `422` (validação), `500` (erro interno, com log no servidor e mensagem
  genérica), `502` (erro do serviço de pagamentos) e `503` (pagamentos online
  não configurados).
- `relatorio/csv` responde `text/csv; charset=UTF-8` com
  `Content-Disposition: attachment` (apenas administrador).

| `object`      | `funcao` disponíveis                                                                                                  |
| --------------- | ------------------------------------------------------------------------------------------------------------------------ |
| `auth`        | `me`, `entrar`, `registo`, `sair`, `recuperarPassword`, `validarToken`, `redefinirPassword`                       |
| `campanha`    | `home`, `listar`, `ver`, `verificarTitulo`, `minhas`, `criar`, `editar`, `encerrar`, `pendentes`, `publicadas`, `aprovar`, `rejeitar`, `suspender` |
| `categoria`   | `listar`                                                                                                               |
| `metodo`      | `listar`                                                                                                               |
| `doacao`      | `criar`, `estadoPagamento`, `minhas`, `recibo`, `emailRecibo`                                                                                        |
| `pagamento`   | `webhook` (público, POST assinado pela ePay com `X-EducavelPay-Signature`)                                            |
| `prestacao`   | `listar`, `criar`, `apagar`                                                                                        |
| `utilizador`  | `perfil`, `actualizarPerfil`, `alterarPassword`, `listar`, `bloquear`, `activar`, `apagar`                 |
| `notificacao` | `listar`, `marcarLida`, `marcarTodas`                                                                              |
| `anexo`       | `listar`                                                                                                               |
| `perfil`      | `listar`, `criar`, `adicionarFuncionalidade`, `removerFuncionalidade` (apenas administrador)                           |
| `relatorio`   | `resumo`, `csv`                                                                                                      |

Notas de implementação:

- `backend/api/helpers/basic.php` define `provinciasMocambique()` como wrapper de
  `provinciasApi()` para compatibilidade com os services existentes.
- `campanha/criar` e `campanha/editar` aceitam `multipart/form-data` para foto
  (`foto`) e anexos (`ficheiros[]`). A submissão só é aceite quando os 5 itens da
  checklist estão conformes: a API recusa com `422` conteúdo suspeito, título
  duplicado, documento em falta ou ficheiro inválido (PDF/JPG/PNG até 10 MB).
  Os ficheiros são validados antes de gravar a campanha; em `criar`, se nenhum
  documento chegar a ser guardado por erro técnico, a campanha criada é removida
  (`CampanhaService::eliminar`) e a API responde `500`. Em `editar`, a campanha
  pode manter o documento existente ou acrescentar um novo; falhas parciais em
  anexos adicionais devolvem `{ id, avisos[] }` e o aviso é mostrado na UI.
- `campanha/verificarTitulo` (só criador autenticado) recebe `titulo` e,
  opcionalmente, `excluir` (id da própria campanha em edição) e devolve
  `{ disponivel, duplicado }`. É usado pelo formulário para actualizar o item 5
  da checklist em tempo real; a API repete sempre a verificação em
  `criar`/`editar` para evitar duplicados mesmo com pedidos directos.
- `campanha/ver` devolve `403` para campanhas não públicas de terceiros;
  `campanha/editar` recusa campanhas aprovadas/encerradas; `prestacao/criar` e
  `prestacao/apagar` validam dono, estado da campanha, saldo disponível e datas.
- A prestação de contas só está disponível para campanhas `aprovada` ou
  `encerrada`: `campanha/ver` só expõe `podeGerirContas` nesses estados,
  `prestacao/listar` filtra as restantes (`pendente`, `rejeitada`, `suspensa`) e
  `prestacao/criar`/`prestacao/apagar` recusam-nas com `422`. O botão
  “Prestação de contas” não aparece na página de campanhas rejeitadas/pendentes.
- O serializer `campanhaApi()` expõe `metaAtingida`
  (`valorArrecadado >= metaFinanceira`) e `aceitaDoacoes`; o serializer de
  doação continua igual.
- O arranque da API (`bootstrap.php`) chama `CampanhaService::fecharExpiradas()`
  em cada pedido, pelo que o fecho automático acontece sem tarefa agendada; o
  estado `encerrada` fica persistido e uma nova chamada não duplica
  notificações.
- `utilizador/actualizarPerfil` e `alterarPassword` só actuam na conta
  autenticada; as restantes acções de utilizador são exclusivas do
  administrador, que não pode bloquear/remover a própria conta.
- `auth/recuperarPassword` e `auth/redefinirPassword` exigem POST e CSRF;
  `auth/validarToken` é só leitura. O pedido devolve sempre a mesma mensagem
  genérica, independentemente de o e-mail existir (protecção contra enumeração
  de contas) e nunca devolve o link de recuperação. O token em claro nunca é
  guardado na base (só o hash SHA-256), expira em 30 minutos e é consumido na
  primeira utilização.
- `doacao/criar` aceita `telefone` para pagamentos online. Os métodos `M-Pesa` e
  `e-Mola` (detectados pelo nome) delegam em `PagamentoService`, devolvendo
  `estado: "pendente"` com o objecto `pagamento` (provedor, estado, método,
  telefone formatado, url, falhas) e `pollingInterval`/`remainingSeconds`;
  transferência/cartão devolvem `estado: "pendente"` sem `pagamento` e sem
  creditar a campanha. A validação de telefone (prefixos e formato), o valor
  mínimo (50 MT) e o tecto do método são feitos na API.
- `doacao/estadoPagamento` (só o apoiador dono da doação) consulta o estado
  actualizado do pagamento junto do provedor ou da simulação e devolve
  `estado`, `pagamento`, `restanteSegundos`, `intervaloSegundos` e `aviso`.
- `pagamento/webhook` lê o corpo bruto, valida
  `X-EducavelPay-Signature = hash_hmac("sha256", corpo, chave)` com
  `hash_equals()`, devolve `401` se inválida e aplica o estado de forma
  idempotente (verifica também que o valor recebido coincide com o da doação
  quando `status = paid`). Responde `200` com `{ recebido: true, processado }`
  mesmo que o pagamento não exista, sem revelar detalhes; erros de
  configuração devolvem `503`.
- `campanha/ver` e `metodo/listar` enriquecem os métodos com `online`,
  `requerTelefone`, `codigo`, `prefixos` e `maximo` (para a UI mostrar o campo
  de telefone e validar limites) e `campanha/ver` expõe
  `pagamentos: { modo, simulado, onlineDisponivel }` para avisar o utilizador
  quando os pagamentos online estão em simulação ou indisponíveis.
- `doacao/minhas` inclui o `pagamento` de cada doação e devolve
  `estatisticas` apenas com doações confirmadas (mais a contagem `pendentes`);
  o recibo inclui o estado/pagamento. O histórico mostra os estados
  `pendente`/`falhada` e o motivo da falha.
- A API não introduz SQL injection (usa os DAOs com prepared statements), não
  guarda credenciais no código, exige sessão/CSRF e não abre CORS. Os segredos
  da ePay e do Resend são lidos de variáveis de ambiente ou de ficheiros
  `backend/config/*.local.php` ignorados pelo Git.

### 13.5 Regras de negócio replicadas na UI

- **Submissão e checklist de campanha:** o formulário de nova campanha/edição
  mostra automaticamente a checklist de 5 itens e **não permite submeter** se
  qualquer item não estiver conforme: título/descrição/categoria/província
  coerentes, meta definida, data limite futura, documento de suporte anexado e
  sem título duplicado nem elementos suspeitos. O item 5 consulta
  `campanha/verificarTitulo` (excluindo a própria campanha na edição) e o botão
  de submissão fica bloqueado com erros gerais/por campo enquanto a verificação
  não confirma um título único. A API `campanha/criar`/`campanha/editar` repete
  todas as validações (incluindo conteúdo legível, coerência com a categoria por
  palavras-chave, documento e título único) e recusa com `422` ou `500` conforme
  o caso. A aprovação administrativa também só é aceite quando os 5 itens estão
  conformes; o administrador confirma depois se as informações e o conteúdo
  estão de acordo antes de publicar.
- **Rejeição:** motivo obrigatório com pelo menos 15 caracteres (JS e API).
- **Recuperação de password:** e-mail válido obrigatório; link de uso único
  válido por 30 minutos; nova password com pelo menos 8 caracteres e igual à
  confirmação. O link nunca é exposto na API nem na UI.
- **Prestação de contas:** despesa limitada ao saldo disponível
  (`valorUtilizado <= valorArrecadado - totalUtilizado`), data não futura,
  comprovativo opcional (PDF/JPG/PNG até 10 MB); o ficheiro é apagado quando a
  despesa é removida.
- **Editar/reenviar:** apenas campanhas `pendente` ou `rejeitada` do próprio
  criador; o formulário mostra o motivo da rejeição e o botão “Guardar e
  reenviar”.
- **Recibo:** só o apoiador dono da doação (ou perfis autorizados) pode
  consultar e enviar por e-mail; caso contrário mostra “Sem permissão para consultar este recibo.”. O envio (`doacao/emailRecibo`) reutiliza essa autorização, valida o destinatário (por omissão o e-mail da conta) e envia o recibo em texto e HTML pelo Resend.
- **Notificações:** apenas as do próprio utilizador; “Marcar como lida” e
  “Marcar todas como lidas” actualizam o badge e o ponto `.ping` da topbar.
- **Validação visível:** formulários novos usam `novalidate` e as regras
  `Apoia.validar`; erros gerais surgem em `.form-erro` e erros de campo em
  `.campo-erro`, com `.campo-invalido` no input.

### 13.6 Testes realizados (19/12/2026)

- `php -l` em todos os PHP e `node --check` em
  `apoia.js`, `publicas.js`, `auth.js`, `painel.js` e `admin.js`: sem erros.
  Confirmado que `frontend/*.html` não contém `<?php`/`<?=`.
- **Páginas públicas:** index (destaques, recentes, hero), explorar (14
  campanhas, chips, pesquisa `água` → 2 resultados) e campanha (`id=1`:
  descrição, prestação de contas, métodos, relacionadas; campanha rejeitada
  `id=22` → “não existe ou ainda não foi publicada”; visitante em “Contribuir
  agora” → modal com botão “Entrar”).
- **Autenticação:** login válido/inválido, logout, validação de login e
  registo, criação de conta de teste e redireccionamento para
  `minhas-doacoes.html`, `next` seguro (`?next=painel.html`,
  `?next=admin/relatorios.html?periodo=ano`) e `next` inválido
  (`https://evil.example/x` → página inicial do perfil), preservação de
  `?next=` nos links entrar/registo.
- **Criador:** painel (9 campanhas, filtros, campanha rejeitada), nova campanha
  (validação, categorias/províncias, pré-visualização, upload de PDF,
  bloqueio de submissão sem documento ou com título duplicado), submissão válida
  end-to-end, editar/reenviar (aviso de rejeição, bloqueio de campanha aprovada,
  verificação do título com `excluir=id`),
  prestação de contas (validação de saldo, despesa com PDF, remoção com
  confirmação e eliminação do ficheiro).
- **Administração:** pendentes (estatísticas e recentes), publicadas (estatísticas, lista, filtro por categoria e suspensão), validar (checklist
  automática 1–5; aprovação recusada pela API com checklist incompleta;
  aprovação válida → flash, redirect e notificação), rejeição (motivo curto
  bloqueado no JS; motivo válido aceite),
  utilizadores (pesquisa, filtro, bloquear → login recusado, activar → login
  aceite, remover → conta eliminada) e relatórios (`6m`/`ano`/inválido,
  gráfico, donut, top 5, CSV `200` com cabeçalho e linhas correctas).
- **Apoiador:** `minhas-doacoes` (4 doações, totais 412 500 MT, links de
  recibo), `recibo` (`id=4` próprio com dados, `id=2` de outro → sem
  permissão, `id=99999` → não encontrado), `perfil` (dados pessoais, password
  actual errada/certa, notificações: 5 → marcar uma → 4 → marcar todas → 0).
- **Tema e responsividade:** alternância claro/escuro (`data-tema`,
  `data-bs-theme`, `localStorage`, fundo preto/azul escuro); testes em iframe
  com larguras `390`, `692` e `760` px sem overflow horizontal, addon `MT`
  dentro do grupo de input e sidebar off-canvas a abrir/fechar.
- **API directamente (curl):** `401` sem sessão, `403` para perfil sem
  permissão, `403` em POST sem `X-CSRF-Token`, `403` em campanha não pública
  de terceiros, `200` para dono/admin e CSV apenas com sessão de administrador.
- **Limpeza:** os dados criados nos testes (campanhas 25 e 26, anexo PDF,
  validações, notificações e conta de teste) foram removidos no
  fim; o estado base ficou com 16 campanhas (15 aprovadas/encerradas e 1
  rejeitada), 0 pendentes e 9 utilizadores. As notificações do criador usadas
  no teste de “marcar como lida” foram repostas como não lidas.

**Actualização (27/12/2026) — fim de campanha:** testado o fecho automático
(19 verificações directas e teste HTTP): doação recusada em campanha expirada,
doação aceite no último dia, fecho apenas de `aprovada` expiradas (pendentes e
futuras intactas), valor arrecadado mantido, `metaAtingida` correcto nos dois
sentidos, segundo fecho sem duplicar notificações e notificação ao criador com
a regra de não reembolso. No teste HTTP, o primeiro pedido à API fechou a
campanha e a doação seguinte foi recusada.

**Nota operacional (uploads):** a pasta actual é `backend/uploads/` (fotos em
`backend/uploads/campanhas/`), dentro de `backend/`, com permissões de escrita para o
utilizador do servidor web. As fotos das campanhas existentes foram copiadas
para `backend/uploads/campanhas/`; o caminho antigo `public/uploads/` deixou de ser
usado. A mensagem de erro actual é “Não foi possível guardar a foto. Verifique
as permissões de backend/uploads/campanhas.”.

### 13.7 Ficheiros principais da nova camada

```text
CrowdLink/
├── frontend/
│   ├── index.html, explorar.html, campanha.html
│   ├── entrar.html, registo.html, recuperar-password.html, redefinir-password.html
│   ├── painel.html, nova-campanha.html, editar-campanha.html,
│   │   prestacao-contas.html, minhas-doacoes.html, perfil.html, recibo.html
│   ├── admin/
│   │   ├── pendentes.html, publicadas.html, validar.html,
│   │   └── utilizadores.html, perfis.html, relatorios.html
│   └── assets/
│       ├── css/apoia.css, bootstrap.min.css
│       ├── js/apoia.js, publicas.js, auth.js, painel.js, admin.js,
│       │      jquery.min.js, bootstrap.bundle.min.js
│       └── img/
├── backend/
│   ├── api/
│   │   ├── index.php, bootstrap.php, Auth.php, serializers.php
│   │   ├── helpers/
│   │   │   ├── basic.php
│   │   │   ├── ValidarDados.php
│   │   │   ├── recuperacao.php
│   │   │   ├── pagamentos.php
│   │   │   └── foto_campanha.php
│   │   ├── Controllers/
│   │   │   ├── AuthApiController.php          ├── CampanhaApiController.php
│   │   │   ├── CategoriaApiController.php     ├── MetodoApiController.php
│   │   │   ├── DoacaoApiController.php        ├── PagamentoApiController.php
│   │   │   ├── PrestacaoApiController.php     ├── UtilizadorApiController.php
│   │   │   ├── NotificacaoApiController.php   ├── AnexoApiController.php
│   │   │   ├── PerfilApiController.php        └── RelatorioApiController.php
│   │   └── Services/
│   │       ├── AnexoService.php               ├── CampanhaService.php
│   │       ├── CategoriaService.php           ├── DoacaoService.php
│   │       ├── NotificacaoService.php         ├── PagamentoService.php
│   │       ├── PerfilService.php              ├── PrestacaoContasService.php
│   │       ├── UtilizadorService.php          └── ValidacaoService.php
│   ├── config/
│   │   ├── conexao.php
│   │   ├── recuperacao.php
│   │   ├── pagamentos.php
│   │   └── upload.php
│   ├── dao/
│   ├── model/
│   ├── uploads/
│   │   ├── campanhas/                       # fotos das campanhas
│   │   └── .gitkeep
│   └── database/
│       ├── apoia.sql
│       ├── migracao_pagamentos.sql
│       └── migracao_perfis.sql
├── docs/DOCUMENTACAO.md
├── README.md
├── LICENSE
└── .gitignore
```

A interface antiga em `views/` (páginas PHP e layouts), `public/css/estilo.css`,
`public/js/app.js` e `bootstrap.php` da raiz foram removidos em 19/12/2026 por
já não serem usados pela aplicação actual. O projecto passou a estar separado em
`frontend/` (HTML, CSS, JS e assets locais) e `backend/` (PHP, API, DAOs, modelos,
configuração e uploads). Os controllers de regras de negócio foram renomeados
para services e movidos para `backend/api/Services/`, os controllers HTTP ficaram
em `backend/api/Controllers/`, os helpers em `backend/api/helpers/`, os uploads em
`backend/uploads/` e os assets locais (Bootstrap e jQuery) em `frontend/assets/`.
Os DAOs, modelos, `backend/config/` e `backend/database/` mantiveram-se por serem usados
pela API. Não foi executado nenhum SQL destrutivo nem removidos dados que não
fossem criados pelos próprios testes.

### 13.8 Pagamentos online / mobile money (ePay)

- **Configuração:** `backend/config/pagamentos.php` (ePay API
  `https://checkout.epay.co.mz/api/v1`). Variáveis de ambiente:
  `EPAY_SECRET_KEY`, `EPAY_API_URL`, `EPAY_WEBHOOK_URL`,
  `PAGAMENTOS_URL_PUBLICA`; overrides alternativos em
  `backend/config/pagamentos.local.php` (ignorado pelo Git). Nunca guardar a
  chave no frontend nem no repositório.
- **Modos:** `auto` (usa ePay se houver chave; localmente sem chave cai em
  `simulado`; noutro host sem chave fica `indisponivel` e `doacao/criar`
  devolve `503`), `epay` (exige chave) e `simulado` (testes locais).
- **Fluxo ePay:** criar pagamento (`POST /v1/payments`, com
  `Idempotency-Key`) → pedido de PIN (`POST /v1/payments/{id}/charge` com
  `method`, `phone`, `customer_*`) → polling `GET /v1/payments/{id}/status` e/ou
  webhook assinado (`callback_url` HTTPS). A chave vai apenas no servidor em
  `Authorization: Bearer …`. Os URL de retorno/cancelamento e o webhook são
  derivados de `urlPublica` (ou das variáveis próprias).
- **Webhook:** `backend/api/index.php?object=pagamento&funcao=webhook`; aceita
  apenas POST, valida `X-EducavelPay-Signature` (HMAC-SHA256 hex do corpo bruto
  com a chave secreta) e rejeita com `401` sem assinatura válida. Não usa CSRF
  nem sessão. Confirmação idempotente (`pagamento` pago + `doacao` confirmada +
  crédito único à campanha); falha/cancelamento marca a doação como `falhada`
  sem crédito; webhooks repetidos ou fora de ordem não duplicam valores e um
  pagamento pago nunca recua.
- **Modo simulado:** confirma após `simuladoAtrasoSegundos` (5 s por omissão);
  os telefones terminados em `0000001` a `0000004` simulam timeout,
  saldo/PIN recusado, erro do operador e cancelamento, como o banco de testes
  da ePay. A UI mostra o aviso “Simulação local: nenhum valor real está a ser
  cobrado”. Nenhum valor real é movimentado.
- **Métodos e limites:** M-Pesa (prefixos 84/85, até 250 000 MT), e-Mola
  (prefixos 86/87, até 25 000 MT). Transferência bancária e Cartão são
  registados como pendentes, sem crédito à campanha e sem pagamento online.
- **Base de dados:** tabela `pagamento` (1:1 com `doacao`, `idTransacao` e
  `referenciaExterna` únicas, estados `pendente`/`pago`/`falhado`/`cancelado`)
  e índice `idx_doacao_estado`; migração em
  `backend/database/migracao_pagamentos.sql`.
- **Testes realizados (29/12/2026):** validação de sintaxe; modo simulado
  (confirmação após ~5 s, crédito único, falha e-Mola, validações de prefixo e
  tecto, transferência pendente, `minhas` com estados); simulação com servidor
  mock da API ePay (create/charge/status autenticados com `Bearer` e
  `Idempotency-Key`, webhook `paid`/`failed` assinado, assinatura inválida →
  `401` sem efeitos, webhook repetido idempotente, valor divergente recusado,
  chave errada do provedor → `502` e doação `falhada`, servidor inacessível →
  `502` sem crédito). Dados de teste removidos e campanha restaurada ao valor
  original.
- **Limitações:** em produção é necessária chave ePay real (`sk_test_…` ou
  `sk_live_…`) e URL pública HTTPS para receber webhooks; sem isso o fluxo
  local usa a simulação. O reembolso/estorno e a conciliação bancária não estão
  automatizados.

### 13.9 Perfis e funcionalidades (`admin/perfis.html`)

- **Objectivo:** ecrã administrativo simples para criar perfis e associar ou
  remover funcionalidades de um perfil existente.
- **Base de dados:** `perfil` (nome único, descrição), `funcionalidade` (nome
  único, descrição) e `perfil_funcionalidade` (N:M com chaves estrangeiras em
  cascata). Migração em `backend/database/migracao_perfis.sql`; o `apoia.sql`
  já inclui o esquema e os dados iniciais (perfis Administrador, Criador e
  Apoiador; 10 funcionalidades; 18 associações).
- **API (`object=perfil`, apenas administrador):** `listar` (perfis com as
  funcionalidades e catálogo completo), `criar` (nome, descrição opcional e
  lista opcional de funcionalidades), `adicionarFuncionalidade` (por
  `idFuncionalidade` existente ou `nomeFuncionalidade` nova, reutilizando se já
  existir) e `removerFuncionalidade`. Todas as escritas exigem POST + CSRF e
  são validadas no `PerfilService`; nomes duplicados e associações repetidas
  devolvem `422` com mensagem em `campos`.
- **Frontend:** `frontend/admin/perfis.html` + `iniciarPerfis()` em
  `frontend/assets/js/admin.js`; item «Perfis» na sidebar e no rodapé de
  administração (`apoia.js`). Cada cartão de perfil lista as funcionalidades
  associadas, permite remover (com confirmação) e abrir o modal «Adicionar
  funcionalidade»; o botão «Novo perfil» abre um modal com nome, descrição e
  checkboxes das funcionalidades iniciais.
- **Integração real com permissões:** os perfis base `Administrador`,
  `Criador` e `Apoiador` correspondem aos tipos de conta
  (`administrador`, `criador`, `apoiador`). `PerfilService::funcionalidadesDoTipo()`
  lê as funcionalidades associadas ao perfil e a sessão/`auth/me` inclui o array
  `funcionalidades`. O backend valida cada acção com
  `exigirFuncionalidadeApi()` (`Auth.php`), em conjunto com `exigirTipoApi()`
  onde aplicável:
  - «Contribuir para campanhas» — `doacao/criar`; criadores e administradores
    passam a poder doar (é garantida uma linha em `apoiador` com o mesmo
    `idUtilizador` via `UtilizadorDAO::garantirApoiador()`, sem mudar o tipo
    principal); também controla `permissoes.podeDoar` em `campanha/ver`.
  - «Consultar doações e recibos» — `doacao/minhas`, estatísticas de doações no
    perfil e páginas/menus de histórico.
  - «Criar e gerir campanhas» — `campanha/criar`, `editar`, `encerrar`,
    `verificarTitulo`, `minhas`, `podeEditar`/`podeEncerrar` e páginas
    `painel.html`, `nova-campanha.html`, `editar-campanha.html`.
  - «Submeter prestação de contas» — `prestacao/listar`, `criar`, `apagar`,
    `podeGerirContas` e página `prestacao-contas.html`.
  - «Validar campanhas» — `campanha/pendentes`, `publicadas`, `aprovar`,
    `rejeitar`, `suspender`, `podeValidar`/`podeSuspender` e páginas de
    administração de campanhas.
  - «Gerir utilizadores» — `utilizador/listar`, `bloquear`, `activar`, `apagar`.
  - «Consultar relatórios» — `relatorio/resumo` e `relatorio/csv`.
  - «Gerir perfis e funcionalidades» — o ecrã/API `object=perfil` continua
    reservado ao tipo `administrador` e permanece sempre disponível para evitar
    bloqueios de acesso.
- **Frontend:** `Apoia.temFuncionalidade(nome)` e `Apoia.homePerfil(tipo)`
  (`apoia.js`) adaptam header, sidebar, rodapé e redireccionamentos; os `body`
  usam `data-funcionalidade` e elementos podem usar o mesmo atributo para
  mostrar/ocultar. `publicas.js` activa/desactiva o botão «Contribuir agora» e
  o modal de doação; `painel.js` deixa de restringir o histórico a contas
  `apoiador` e passa a depender da funcionalidade. O aviso em
  `admin/perfis.html` explica que as funcionalidades têm efeito imediato.
- **Testes realizados (30/12/2026):** `php -l` nos ficheiros PHP,
  `node --check` no JS, `git diff --check`, migração aplicada à base local,
  login administrativo via API e fluxo `listar` → `criar` →
  `adicionarFuncionalidade` (nova) → `removerFuncionalidade`. Testado também o
  fluxo real: adicionar «Contribuir para campanhas» ao Criador → `auth/me`
  inclui a funcionalidade → `campanha/ver` devolve `podeDoar: true` →
  `doacao/criar` cria doação confirmada de 50 MT com `idApoiador = 2` e linha
  em `apoiador` → `doacao/minhas` sem «Consultar doações e recibos» devolve
  `403` → remover a funcionalidade volta a `podeDoar: false` e `doacao/criar`
  devolve `403`. Confirmado que, sem «Validar campanhas», o administrador perde
  `campanha/pendentes` mas mantém `perfil/listar`; dados de teste limpos e
  perfis repostos no estado inicial (Criador: 1, 2, 5, 6; Administrador: 1–10).

---

## Anexo A — Tabela ↔ ficheiros

| Entidade      | Model                           | DAO                        | Service                        | Views principais                                 |
| ------------- | ------------------------------- | -------------------------- | ------------------------------ | ------------------------------------------------ |
| Utilizador    | `Utilizador.php` (+3 papéis) | `UtilizadorDAO.php`      | `UtilizadorService.php`      | entrar, registo, perfil, utilizadores            |
| Campanha      | `Campanha.php`                | `CampanhaDAO.php`        | `CampanhaService.php`        | index, explorar, campanha, painel, nova-campanha |
| Categoria     | `Categoria.php`               | `CategoriaDAO.php`       | `CategoriaService.php`       | explorar, nova-campanha                          |
| Doação      | `Doacao.php`                  | `DoacaoDAO.php`          | `DoacaoService.php`          | campanha, minhas-doacoes, recibo                 |
| Pagamento   | `Pagamento.php`               | `PagamentoDAO.php`       | `PagamentoService.php`       | campanha (modal de doação), minhas-doacoes, recibo |
| Validação   | `Validacao.php`               | `ValidacaoDAO.php`       | `ValidacaoService.php`       | admin/pendentes, admin/validar                   |
| Prestação   | `PrestacaoContas.php`         | `PrestacaoContasDAO.php` | `PrestacaoContasService.php` | prestacao-contas, campanha                       |
| Anexo         | `Anexo.php`                   | `AnexoDAO.php`           | `AnexoService.php`           | campanha, prestacao-contas, admin/validar        |
| Notificação | `Notificacao.php`             | `NotificacaoDAO.php`     | `NotificacaoService.php`     | perfil, admin/validar                            |
| Método       | `MetodoPagamento.php`         | `MetodoPagamentoDAO.php` | —                             | campanha, minhas-doacoes, recibo                 |
| Perfil / Funcionalidade | `Perfil.php`, `Funcionalidade.php` | `PerfilDAO.php` | `PerfilService.php` | admin/perfis |

## Anexo B — Perfis e permissões

| Acção                             | Visitante | Apoiador       | Criador                | Admin |
| ----------------------------------- | --------- | -------------- | ---------------------- | ----- |
| Ver catálogo e campanhas aprovadas | Sim       | Sim            | Sim                    | Sim   |
| Ver campanha pendente/rejeitada     | Não      | Não           | Só a própria         | Sim   |
| Doar                                | Não      | Sim            | Não                   | Não  |
| Criar campanha                      | Não      | Não           | Sim                    | Não  |
| Encerrar campanha                   | Não      | Não           | Só a própria         | Não  |
| Lançar despesas                    | Não      | Não           | Só nas suas campanhas | Não  |
| Ver recibo                          | Não      | Só o próprio | Só campanhas suas     | Sim   |
| Validar campanhas                   | Não      | Não           | Não                   | Sim   |
| Gerir utilizadores                  | Não      | Não           | Não                   | Sim   |
| Ver relatórios                     | Não      | Não           | Não                   | Sim   |

## Anexo C — Ficheiros por tamanho

| Ficheiro                              | Linhas |
| ------------------------------------- | ------ |
| `public/css/estilo.css`             | 701    |
| `bootstrap.php`                     | 436    |
| `backend/database/apoia.sql`        | 409    |
| `public/js/app.js`                  | 406    |
| `views/publico/campanha.php`        | 400    |
| `views/admin/validar.php`           | 363    |
| `views/painel/prestacao-contas.php` | 307    |
| `views/admin/relatorios.php`        | 300    |
| `views/painel/nova-campanha.php`    | 276    |
| `views/painel/perfil.php`           | 225    |
| `backend/dao/CampanhaDAO.php`       | 210    |
| `views/admin/utilizadores.php`      | 197    |
| `views/painel/painel.php`           | 197    |
| `views/admin/pendentes.php`         | 195    |
| `views/painel/minhas-doacoes.php`   | 184    |
| `backend/dao/DoacaoDAO.php`         | 174    |

---

**Apoia — Documentação interna do projecto**
