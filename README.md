# Apoia — Plataforma de Financiamento Colectivo

Aplicação web PHP + MySQL do projecto **Plataforma de Financiamento Colectivo**, desenvolvida no âmbito do curso **CV5 — Técnico de Programação de Aplicações Web** (ITC).

O interface foi migrado para HTML5, CSS3, Bootstrap 5.3.3 e jQuery 3.7.1 puros em `frontend/` (sem PHP nas páginas), comunicando com o backend através de uma API JSON em `backend/api/`. Todos os dados — campanhas, doações, utilizadores, validações e prestação de contas — são lidos e gravados numa base de dados MySQL através das camadas `model`, `dao`, dos services em `backend/api/Services/` e dos controllers HTTP em `backend/api/Controllers/`.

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

   O script cria a base `apoia`, as 15 tabelas (incluindo `recuperacao_password`) e os dados iniciais.

2. **Configurar a ligação**

   Edite `backend/config/conexao.php` e ajuste o DSN (`host`, `port`, `dbname`) e as
   credenciais (`user`, `password`) à sua instalação MySQL/MariaDB.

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

   A recuperação de password gera um link seguro (validade de 30 minutos, uso único) e tenta enviá-lo por `mail()`. A configuração está em `backend/config/recuperacao.php`:

   - `remetente`: endereço de origem dos e-mails;
   - `validadeMinutos`: tempo de validade do link (30 por omissão);
   - `urlBase`: raiz pública do projecto (ex.: `https://apoia.mz/`); se vazio, é inferida do pedido;
   - `modoEntrega`: `auto` (tenta enviar e usa fallback local), `email` (só envia) ou `local` (não tenta enviar);
   - `exporLinkEmDesenvolvimento`: quando `true`, e não havendo servidor de e-mail funcional, a API devolve o link na resposta e a página mostra o botão para continuar.

   Em desenvolvimento local o fallback permite concluir todo o fluxo sem servidor de e-mail. Em produção configure o envio real (`sendmail_path`/SMTP no PHP), defina `exporLinkEmDesenvolvimento` como `false` (idealmente `modoEntrega = "email"`) e ajuste `urlBase` para o domínio público.

---

## Contas iniciais

| Perfil        | E-mail                | Password      |
| ------------- | --------------------- | ------------- |
| Administrador | `admin@apoia.mz`      | `admin123`    |
| Criador       | `criador@apoia.mz`    | `criador123`  |
| Criador       | `codemaputo@apoia.mz` | `criador123`  |
| Apoiador      | `ana@apoia.mz`        | `apoiador123` |
| Apoiador      | `carlos@apoia.mz`     | `apoiador123` |

As passwords são guardadas com `password_hash()` (bcrypt).

---

## Funcionalidades

- **Página inicial e catálogo** — campanhas aprovadas, pesquisa por texto, filtro por categoria e ordenação; valores e apoiadores calculados a partir das doações.
- **Detalhe da campanha** — descrição, documentos, contribuições, prestação de contas e formulário de doação (mínimo 50 MT).
- **Autenticação** — registo de criadores e apoiadores, login com sessão PHP e logout.
- **Recuperação de password** — pedido por e-mail (resposta genérica para não revelar contas), link com token aleatório guardado apenas em hash SHA-256, válido por 30 minutos e de uso único, páginas próprias para pedir o link e definir a nova password.
- **Painel do criador** — indicadores reais, lista de campanhas com filtro por estado (incluindo separador “Encerradas”), encerramento manual e resultado da meta.
- **Fim de campanha** — o prazo é inclusivo até ao fim de `dataLimite`; depois disso a campanha é fechada automaticamente (`aprovada` → `encerrada`), as doações são recusadas e o criador é notificado. Se a meta não for atingida, **o valor arrecadado fica com o criador e as doações não são reembolsadas**; a página da campanha e o painel mostram se a meta foi ou não atingida.
- **Nova campanha** — submissão com categoria, meta, prazo, descrição e upload de documentos (PDF/JPG/PNG, máx. 10 MB). Fica pendente até validação.
- **Prestação de contas** — registo e remoção de despesas com comprovativo, cálculo de gasto, saldo e execução.
- **Histórico de doações** — doações do apoiador, filtro por método e recibo imprimível.
- **Perfil** — edição de nome/e-mail, alteração de password e notificações reais.
- **Administração** — fila de campanhas pendentes, aprovação/rejeição com motivo e notificação ao criador, suspensão de campanhas publicadas com motivo, gestão de utilizadores (activar, bloquear, remover) e relatórios com exportação CSV.

---

## Estrutura de pastas

```text
CrowdLink/
├── frontend/                 # frontend HTML puro (sem PHP)
│   ├── index.html, entrar.html, registo.html, explorar.html, campanha.html
│   ├── recuperar-password.html, redefinir-password.html
│   ├── nova-campanha.html, editar-campanha.html, minhas-doacoes.html, painel.html
│   ├── prestacao-contas.html, perfil.html, recibo.html
│   ├── admin/                # pendentes.html, validar.html, utilizadores.html, relatorios.html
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
│   │   ├── Controllers/      # *ApiController.php (HTTP/JSON)
│   │   ├── Services/         # *Service.php (regras de negócio)
│   │   └── helpers/          # basic.php, ValidarDados.php, recuperacao.php, foto_campanha.php
│   ├── config/
│   │   ├── conexao.php       # ligação PDO (Database)
│   │   ├── recuperacao.php   # envio/fallback e validade dos links de recuperação
│   │   └── upload.php        # validação/upload de anexos
│   ├── dao/                  # acesso à base de dados (PDO + transacções)
│   ├── model/                # modelos de domínio
│   ├── uploads/
│   │   └── campanhas/        # fotos das campanhas e anexos gerados em runtime
│   └── database/
│       └── apoia.sql         # schema completo + dados iniciais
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
- Sessões com cookies `HttpOnly` e `SameSite=Lax`.
- Controlo de acesso por perfil na API (`exigirTipoApi()` em `backend/api/Auth.php`) e validação de CSRF (`X-CSRF-Token`).
- Escape de saída no JavaScript novo (`Apoia.esc()`).
- Validação de tipo e tamanho dos ficheiros carregados.
- Transacções nas operações que afectam várias tabelas (doações, validações, campanhas, fecho automático de campanhas, recuperação de password).
- O fecho automático (`CampanhaDAO::fecharExpiradas()`) e o registo de doações (`DoacaoDAO::registar()`) usam `SELECT ... FOR UPDATE` sobre a campanha, impedindo doações concorrentes no limite do prazo e fechos duplicados.

> Nota: a plataforma não processa pagamentos reais. As doações são registadas internamente para fins académicos.

---

**Autor:** Edmundo Fernando Mapotere · **Supervisor:** Afzal José Cuinhane · Maputo, Dezembro de 2026
