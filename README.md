# Apoia — Plataforma de Financiamento Colectivo

Aplicação web PHP + MySQL do projecto **Plataforma de Financiamento Colectivo**, desenvolvida no âmbito do curso **CV5 — Técnico de Programação de Aplicações Web** (ITC).

O interface mantém o design original (HTML5, CSS3 e jQuery), mas todos os dados — campanhas, doações, utilizadores, validações e prestação de contas — são lidos e gravados numa base de dados MySQL através das camadas `model`, `dao` e `controller`.

---

## Requisitos

- PHP 8.1 ou superior com extensões `pdo_mysql` e `mbstring`
- MySQL 8.0 ou MariaDB 10.4 ou superior
- Um servidor web com PHP (Apache/XAMPP, Nginx + PHP-FPM) ou o servidor embutido `php -S`

---

## Instalação

1. **Criar a base de dados**

   ```bash
   mysql -u root -p < database/apoia.sql
   ```

   O script cria a base `apoia`, as 14 tabelas e os dados iniciais.

2. **Configurar a ligação**

   Edite `config/conexao.php` ou use variáveis de ambiente:

   | Variável  | Valor por omissão |
   | --------- | ----------------- |
   | `DB_HOST` | `localhost`       |
   | `DB_PORT` | `3306`            |
   | `DB_NAME` | `apoia`           |
   | `DB_USER` | `root`            |
   | `DB_PASS` | *(vazio)*         |

3. **Arrancar a aplicação**

   Com XAMPP/Apache, coloque a pasta em `htdocs` e abra:

   ```
   http://localhost/CrowdLink/views/publico/index.php
   ```

   Ou com o servidor embutido do PHP, a partir da pasta do projecto:

   ```bash
   php -S localhost:8000
   ```

   e abra `http://localhost:8000/views/publico/index.php`.

4. **Permissões de upload**

   A pasta `public/uploads/` é criada automaticamente no primeiro upload. Garanta que o utilizador do servidor web tem permissão de escrita em `public/`.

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
- **Painel do criador** — indicadores reais, lista de campanhas com filtro por estado, encerramento de campanhas.
- **Nova campanha** — submissão com categoria, meta, prazo, descrição e upload de documentos (PDF/JPG/PNG, máx. 10 MB). Fica pendente até validação.
- **Prestação de contas** — registo e remoção de despesas com comprovativo, cálculo de gasto, saldo e execução.
- **Histórico de doações** — doações do apoiador, filtro por método e recibo imprimível.
- **Perfil** — edição de nome/e-mail, alteração de password e notificações reais.
- **Administração** — fila de campanhas pendentes, aprovação/rejeição com motivo e notificação ao criador, gestão de utilizadores (activar, bloquear, remover) e relatórios com exportação CSV.

---

## Estrutura de pastas

```text
CrowdLink/
├── bootstrap.php             # sessão + carregamento de modelos, DAOs e controllers
├── config/
│   ├── Acesso.php            # controlo de acesso por perfil
│   ├── conexao.php           # ligação PDO (Database)
│   └── helpers.php           # escape, flash, formatação, uploads e cartões
├── controller/               # regras de negócio e validação
├── dao/                      # acesso à base de dados (PDO + transacções)
├── database/
│   └── apoia.sql             # schema completo + dados iniciais
├── model/                    # modelos de domínio
├── public/
│   ├── css/estilo.css        # sistema de design
│   ├── js/app.js             # apenas comportamento de interface (jQuery)
│   ├── uploads/              # documentos carregados
│   └── vendor/jquery.min.js
└── views/
    ├── admin/                # pendentes, validar, utilizadores, relatórios
    ├── auth/                 # entrar, registo, sair
    ├── layout/               # header, footer, sidebar, topbar, auth-side
    ├── painel/               # painel, nova campanha, contas, doações, perfil, recibo
    └── publico/              # index, explorar, campanha, mapa de telas
```

---

## Segurança

- Prepared statements em todas as consultas SQL.
- Escape de saída com `htmlspecialchars()`.
- Passwords com `password_hash()` / `password_verify()`.
- Sessões com cookies `HttpOnly` e `SameSite=Lax`.
- Controlo de acesso por perfil (`Acesso::exigirTipo`).
- Validação de tipo e tamanho dos ficheiros carregados.
- Transacções nas operações que afectam várias tabelas (doações, validações, campanhas).

> Nota: a plataforma não processa pagamentos reais. As doações são registadas internamente para fins académicos.

---

**Autor:** Edmundo Fernando Mapotere · **Supervisor:** Afzal José Cuinhane · Maputo, Dezembro de 2026
