# Apoia — Plataforma de Financiamento Colectivo

Aplicação web PHP + MySQL do projecto **Plataforma de Financiamento Colectivo**, desenvolvida no âmbito do curso **CV5 — Técnico de Programação de Aplicações Web** (ITC).

O interface foi migrado para HTML5, CSS3, Bootstrap 5.3.3 e jQuery 3.7.1 puros em `frontend/` (sem PHP nas páginas), comunicando com o backend através de uma API JSON em `backend/api/`. Todos os dados — campanhas, doações, pagamentos, utilizadores, validações e prestação de contas — são lidos e gravados numa base de dados MySQL através das camadas `model`, `dao`, dos services em `backend/api/Services/` e dos controllers HTTP em `backend/api/Controllers/`.

> Para perceber o funcionamento interno (backend, frontend, base de dados e código morto), ver **[`docs/DOCUMENTACAO.md`](docs/DOCUMENTACAO.md)**.

---

## Requisitos

- PHP 8.1 ou superior com extensões `pdo_mysql` e `mbstring`
- MySQL 8.0 ou MariaDB 10.4 ou superior
- Um servidor web com PHP (Apache/XAMPP, Nginx + PHP-FPM) ou o servidor embutido `php -S`

---

## Instalação

1. **Criar a base de dados**

   ```bash
   mysql -u root -p < backend/database/apoia.sql
   ```

   O script cria a base `apoia`, as 19 tabelas (incluindo `recuperacao_password`, `pagamento` e as tabelas de perfis) e os dados iniciais.

   Numa base de dados já existente, aplique apenas as migrações (não apagam dados):

   ```bash
   mysql -u root -p apoia < backend/database/migracao_pagamentos.sql
   mysql -u root -p apoia < backend/database/migracao_perfis.sql
   ```

   A migração de pagamentos cria a tabela `pagamento` e o índice `idx_doacao_estado`; se o índice já existir, o erro de índice duplicado no fim pode ser ignorado. A migração de perfis cria as tabelas `perfil`, `funcionalidade` e `perfil_funcionalidade` e os dados iniciais do catálogo.

2. **Configurar a ligação**

   `backend/config/conexao.php` lê `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e
   `DB_PASS` do ambiente (por omissão `127.0.0.1:3306`, base `apoia`). Para
   desenvolvimento local, crie `backend/config/conexao.local.php` (ignorado pelo
   Git) com os overrides pretendidos:

   ```php
   <?php
   return ["user" => "<utilizador>", "pass" => "<password>"];
   ```

3. **Arrancar a aplicação**

   Com XAMPP/Apache, coloque a pasta em `htdocs` e abra:

   ```
   http://localhost/CrowdLink/frontend/index.html
   ```

   Ou com o servidor embutido do PHP, a partir da pasta do projecto:

   ```bash
   php -S 127.0.0.1:8099
   ```

   e abra `http://127.0.0.1:8099/frontend/index.html`.

4. **Permissões de upload**

   As pastas `backend/uploads/` e `backend/uploads/campanhas/` são criadas automaticamente no primeiro upload. Garanta que o utilizador do servidor web tem permissão de escrita em `backend/uploads/`.

5. **Recuperação de password (e-mail)**

   A recuperação de password gera um link seguro (validade de 30 minutos, uso único) e envia-o por e-mail. A configuração está em `backend/config/recuperacao.php`:

   - `transporte`: `resend` (por omissão, produção) ou `smtp` (desenvolvimento local, ex.: Mailpit); também configurável por `MAIL_TRANSPORTE`;
   - `smtpHost` / `smtpPort`: servidor SMTP local (por omissão `127.0.0.1:1025`); também configuráveis por `MAIL_HOST` e `MAIL_PORT`;
   - `resendApiKey`: chave da API Resend (por omissão lida da variável de ambiente `RESEND_API_KEY`);
   - `remetente`: endereço/remetente verificado no Resend (ex.: `Apoia <no-reply@seudominio.mz>`); pode ser definido por `RESEND_FROM`;
   - `resendApiUrl`: URL da API Resend (por omissão `https://api.resend.com/emails`);
   - `validadeMinutos`: tempo de validade do link (30 por omissão);
   - `urlBase`: raiz pública do projecto (ex.: `https://apoia.mz/`), também configurável por `APP_URL_BASE`; se vazia usa `http://localhost/` como fallback seguro;
   - o link de recuperação **nunca** é devolvido na resposta da API nem mostrado na interface; o pedido responde sempre com uma mensagem genérica.

   Para não guardar segredos no repositório, define as variáveis de ambiente ou cria `backend/config/recuperacao.local.php` (ignorado pelo Git) com os overrides pretendidos.

   Em produção (Resend):

   ```php
   <?php
   return [
       "resendApiKey" => "<chave-da-api-resend>",
       "remetente" => "Apoia <no-reply@seudominio.mz>",
       "urlBase" => "https://apoia.mz/",
   ];
   ```

   Em desenvolvimento local com Mailpit (interface em `http://127.0.0.1:8025`), podes usar qualquer e-mail fictício e ver o link na caixa local:

   ```php
   <?php
   return [
       "remetente" => "Apoia <no-reply@apoia.local>",
       "transporte" => "smtp",
       "smtpHost" => "127.0.0.1",
       "smtpPort" => 1025,
       "urlBase" => "http://localhost/CrowdLink/",
   ];
   ```

   Configura a chave e um remetente/domínio verificado no Resend e ajusta `urlBase` para o domínio público. Sem chave ou em caso de falha de envio, o pedido continua a responder de forma genérica e o e-mail não é enviado. O mesmo transporte é usado nos recibos enviados por e-mail.

6. **Pagamentos online / mobile money (ePay)**

   As doações por **M-Pesa** e **e-Mola** usam a API da **ePay** (`https://checkout.epay.co.mz/api/v1`):
   criação do pagamento (`POST /v1/payments`), pedido de PIN no telemóvel
   (`POST /v1/payments/{id}/charge`), consulta de estado (`GET /v1/payments/{id}/status`)
   e aviso assinado da ePay (`callback_url`). A configuração está em
   `backend/config/pagamentos.php`:

   - `modo`: `auto` (usa a ePay quando há chave; em desenvolvimento local sem chave usa simulação), `epay` (exige chave real) ou `simulado` (apenas para desenvolvimento/testes);
   - `chaveApi`: chave secreta da ePay (`sk_test_…` ou `sk_live_…`); por omissão é lida da variável de ambiente `EPAY_SECRET_KEY`;
   - `apiUrl`: URL base da API ePay (por omissão `https://checkout.epay.co.mz/api/v1`, configurável por `EPAY_API_URL`);
   - `urlPublica`: URL pública HTTPS da raiz do projecto (ex.: `https://apoia.mz/`), usada no `return_url`/`cancel_url` e no webhook; pode ser definida por `PAGAMENTOS_URL_PUBLICA`;
   - `callbackUrl`: URL completa do webhook (por omissão `<urlPublica>backend/api/index.php?object=pagamento&funcao=webhook`); pode ser definida por `EPAY_WEBHOOK_URL`;
   - `intervaloPollingSegundos`: intervalo sugerido de consulta de estado;
   - `simuladoAtrasoSegundos`: atraso da confirmação no modo simulado;
   - `tectos`: limites por método em MT (M-Pesa 250 000; e-Mola 25 000).

   Tal como na recuperação de password, não guarde segredos no repositório: use
   variáveis de ambiente (`EPAY_SECRET_KEY`, `EPAY_API_URL`, `EPAY_WEBHOOK_URL`,
   `PAGAMENTOS_URL_PUBLICA`) ou crie `backend/config/pagamentos.local.php`
   (ignorado pelo Git) com os overrides pretendidos, por exemplo:

   ```php
   <?php
   return [
       "modo" => "epay",
       "chaveApi" => "<chave-secreta-da-epay>",
       "urlPublica" => "https://apoia.mz/",
   ];
   ```

   **Funcionamento:** uma doação online fica registada com estado `pendente` e
   **não** soma ao valor arrecadado da campanha até o pagamento ser confirmado.
   A confirmação chega pelo webhook assinado (`X-EducavelPay-Signature` =
   HMAC-SHA256 em hexadecimal do corpo bruto, calculado com a chave secreta) ou
   pela consulta de estado `doacao/estadoPagamento`, que o site faz
   periodicamente enquanto o apoiador aguarda. Se o pagamento falhar ou for
   cancelado, a doação fica `falhada` sem creditar a campanha. A confirmação é
   transaccional e idempotente (repetir webhooks/consultas não duplica o valor).

   **Webhook:** o endpoint `pagamento/webhook` não exige sessão nem CSRF (a ePay
   chama-o directamente), mas rejeita com `401` qualquer pedido sem assinatura
   válida. Em produção tem de ser público e HTTPS; sem `urlPublica` HTTPS os
   pagamentos online ePay ficam indisponíveis (503) e em modo simulado local a
   confirmação é feita por polling.

   **Modo simulado:** quando não há chave ePay em ambiente local (ou com
   `modo = "simulado"`), nenhum valor real é movimentado e o pagamento é
   confirmado automaticamente após alguns segundos. Para testar falhas, os
   números terminados em `0000001` a `0000004` simulam timeout, saldo/PIN
   recusado, erro do operador e cancelamento, tal como o banco de testes da ePay.
   Em produção use `modo = "epay"`, uma chave real e `urlPublica` HTTPS. Os
   métodos **Transferência bancária** e **Cartão** são registados como doações
   pendentes, sem creditar a campanha, até confirmação manual/administrativa;
   a interface informa que o pagamento aguarda confirmação.

---

## Contas iniciais

| Perfil        | E-mail                |
| ------------- | --------------------- |
| Administrador | `admin@apoia.mz`      |
| Criador       | `criador@apoia.mz`    |
| Criador       | `codemaputo@apoia.mz` |
| Apoiador      | `ana@apoia.mz`        |
| Apoiador      | `carlos@apoia.mz`     |

As contas de teste são criadas pelo `apoia.sql` apenas com o hash bcrypt da
password (`password_hash()`); as passwords em texto simples não são
documentadas nem guardadas no repositório.

---

## Funcionalidades

- **Página inicial e catálogo** — campanhas aprovadas, pesquisa por texto, filtro por categoria e ordenação; valores e apoiadores calculados a partir das doações.
- **Detalhe da campanha** — descrição, documentos, contribuições, prestação de contas e formulário de doação (mínimo 50 MT).
- **Doações online / mobile money** — M-Pesa e e-Mola através da ePay (pagamento pendente, confirmação no telemóvel, polling e webhook assinado) com validação de número/prefixos/limites e modo simulado para desenvolvimento; transferência bancária e cartão ficam pendentes até confirmação.
- **Autenticação** — registo de criadores e apoiadores, login com sessão PHP e logout.
- **Recuperação de password** — pedido por e-mail (resposta genérica para não revelar contas), link com token aleatório guardado apenas em hash SHA-256, válido por 30 minutos e de uso único, páginas próprias para pedir o link e definir a nova password.
- **Painel do criador** — indicadores reais, lista de campanhas com filtro por estado (incluindo separador “Encerradas”), encerramento manual e resultado da meta.
- **Fim de campanha** — o prazo é inclusivo até ao fim de `dataLimite`; depois disso a campanha é fechada automaticamente (`aprovada` → `encerrada`), as doações são recusadas e o criador é notificado. Se a meta não for atingida, **o valor arrecadado fica com o criador e as doações não são reembolsadas**; a página da campanha e o painel mostram se a meta foi ou não atingida.
- **Nova campanha** — submissão com categoria, meta, prazo, descrição e upload de documentos (PDF/JPG/PNG, máx. 10 MB por ficheiro, 10 por pedido, 30 por campanha). Fica pendente até validação.
- **Prestação de contas** — registo e remoção de despesas com comprovativo, cálculo de gasto, saldo e execução.
- **Histórico de doações** — doações do utilizador com estado (confirmada/pendente/falhada), filtro por método e recibo visualizável, imprimível/guardável em PDF e enviável por e-mail (para o e-mail da conta ou outro indicado) através do Resend; os totais contam apenas as confirmadas. Criadores e administradores com a funcionalidade «Contribuir para campanhas» também podem doar — é criado automaticamente o registo de apoiador com o mesmo `idUtilizador`, sem alterar o tipo principal da conta.
- **Perfil** — edição de nome/e-mail, alteração de password e notificações reais.
- **Administração** — fila de campanhas pendentes, aprovação/rejeição com motivo e notificação ao criador, suspensão de campanhas publicadas com motivo, gestão de utilizadores (activar, bloquear, remover), relatórios com exportação CSV e gestão de perfis e funcionalidades.
- **Perfis e funcionalidades com efeito real** — as funcionalidades associadas aos perfis base `Administrador`, `Criador` e `Apoiador` controlam menus, páginas e endpoints da API (contribuir, consultar doações/recibos, criar/gerir campanhas, prestar contas, validar campanhas, gerir utilizadores e consultar relatórios). «Gerir perfis e funcionalidades» permanece sempre acessível ao administrador.

---

## Estrutura de pastas

```text
CrowdLink/
├── frontend/                 # frontend HTML puro (sem PHP)
│   ├── index.html, entrar.html, registo.html, explorar.html, campanha.html
│   ├── recuperar-password.html, redefinir-password.html
│   ├── nova-campanha.html, editar-campanha.html, minhas-doacoes.html, painel.html
│   ├── prestacao-contas.html, perfil.html, recibo.html
│   ├── admin/                # pendentes.html, validar.html, utilizadores.html, perfis.html, relatorios.html
│   └── assets/
│       ├── css/              # apoia.css (claro + escuro), bootstrap.min.css
│       ├── js/               # apoia.js, publicas.js, auth.js, painel.js, admin.js,
│       │                     # jquery.min.js, bootstrap.bundle.min.js
│       └── img/
├── backend/                  # backend PHP + API JSON
│   ├── api/
│   │   ├── index.php         # ponto de entrada: ?object=...&funcao=...
│   │   ├── bootstrap.php     # sessão, PDO, modelos, DAOs, services, controllers e helpers
│   │   ├── Auth.php          # sessão, perfil e CSRF da API
│   │   ├── serializers.php   # conversão de modelos em JSON
│   │   ├── Controllers/      # *ApiController.php (HTTP/JSON, inclui PagamentoApiController)
│   │   ├── Services/         # *Service.php (regras de negócio, inclui PagamentoService)
│   │   └── helpers/          # basic.php, ValidarDados.php, recuperacao.php, pagamentos.php, foto_campanha.php
│   ├── config/
│   │   ├── conexao.php       # ligação PDO (Database) via ambiente/ficheiro local
│   │   ├── recuperacao.php   # envio via Resend e validade dos links de recuperação
│   │   ├── pagamentos.php    # ePay / modo simulado, limites e URLs de pagamento
│   │   └── upload.php        # validação/upload de anexos
│   ├── dao/                  # acesso à base de dados (PDO + transacções)
│   ├── model/                # modelos de domínio
│   ├── uploads/
│   │   └── campanhas/        # fotos das campanhas e anexos gerados em runtime
│   └── database/
│       ├── apoia.sql         # schema completo (inclui pagamento e perfis) + dados iniciais
│       ├── migracao_pagamentos.sql # migração da tabela pagamento/índice para bases existentes
│       └── migracao_perfis.sql # migração das tabelas de perfis e funcionalidades
├── docs/
│   └── DOCUMENTACAO.md       # documentação técnica detalhada
├── .gitignore
├── LICENSE
└── README.md
```

---

## Segurança

- Prepared statements em todas as consultas SQL.
- Escape de saída com `htmlspecialchars()`.
- Passwords com `password_hash()` / `password_verify()`.
- Recuperação de password com token aleatório de 256 bits guardado apenas como hash SHA-256, expiração de 30 minutos, uso único, invalidação de pedidos anteriores, mensagem genérica (sem revelar se o e-mail existe) e POST + CSRF nos endpoints de pedido e redefinição.
- Sessões revalidam conta activa e versão de password, com timeout de 7200 s, cookies `HttpOnly`, `SameSite=Lax`, `Secure` em HTTPS, `use_strict_mode` e `use_only_cookies`.
- Controlo de acesso por tipo de conta (`exigirTipoApi()`) e por funcionalidades activas do perfil (`exigirFuncionalidadeApi()`) na API, com validação de CSRF (`X-CSRF-Token`) em todos os POST e bloqueio central de mutações fora de POST (`405`).
- Escape de saída no JavaScript novo (`Apoia.esc()`).
- Uploads validados pelo conteúdo real (MIME com `finfo`, cabeçalho `%PDF-`, `getimagesize`, extensão coerente), limite de 10 MB por ficheiro, 10 por pedido e 30 por campanha; `.htaccess` em `backend/uploads/` bloqueia execução de scripts.
- `backend/.htaccess` bloqueia acesso directo a configurações, DAOs, modelos, controladores e SQL; `.htaccess` na raiz bloqueia ficheiros sensíveis.
- Credenciais da base de dados e chaves de API fora do repositório (variáveis de ambiente ou ficheiros `*.local.php` ignorados).
- Rate limiting em login (20/300 s), recuperação de password (5/900 s) e envio de recibos por e-mail (5/600 s).
- Exportação CSV neutraliza células iniciadas por `=`, `+`, `-`, `@`, tabulação ou retorno de carro (prevenção de CSV injection).
- Transacções nas operações que afectam várias tabelas (doações, validações, campanhas, fecho automático de campanhas, recuperação de password).
- O fecho automático (`CampanhaDAO::fecharExpiradas()`) e o registo de doações (`DoacaoService::criarPendente()`) usam `SELECT ... FOR UPDATE` sobre a campanha, impedindo doações concorrentes no limite do prazo e fechos duplicados.
- Pagamentos: a chave da ePay só é usada no servidor; o webhook `pagamento/webhook` é validado por HMAC-SHA256 em tempo constante (`hash_equals`) sobre o corpo bruto, valida valor/referência/metadata e a confirmação do pagamento/doação/campanha é feita numa transacção com bloqueio de linhas, apenas a partir de `pendente` e com idempotência. A confirmação de uma doação online depende sempre do estado confirmado pelo provedor (webhook ou consulta server-to-server), nunca do browser.

> Nota: sem chave ePay configurada (ou em `modo = "simulado"`), os pagamentos M-Pesa/e-Mola são simulados localmente e não movimentam dinheiro real. Com chave configurada, a ePay processa pagamentos reais; confirme o ambiente (`sk_test_…` vs `sk_live_…`). Transferência bancária e cartão são registados como pendentes e não creditam a campanha até confirmação.

---

**Autor:** Edmundo Fernando Mapotere · **Supervisor:** Afzal José Cuinhane · Maputo, Dezembro de 2026
