
# Apoia — Plataforma de Financiamento Colectivo (protótipo)

Protótipo de interfaces (telas) do projecto **Plataforma de Financiamento Colectivo**, desenvolvido no âmbito do curso **CV5 — Técnico de Programação de Aplicações Web** (ITC).

Construído apenas com **HTML5, CSS3 e jQuery**, sem frameworks e sem dependências externas (o jQuery está incluído localmente na pasta `assets/vendor`).

---

## Como abrir

**Opção 1 — directo no navegador**

Abra o ficheiro `index.html` com duplo clique. Tudo funciona offline.

**Opção 2 — servidor local (XAMPP)**

Copie/ligue a pasta para `htdocs` e abra:

```
http://localhost/Projecto/index.html
```

---

## Telas incluídas

| #  | Ficheiro                    | Tela                                                | Requisitos cobertos              |
| -- | --------------------------- | --------------------------------------------------- | -------------------------------- |
| 01 | `index.html`              | Página inicial (hero, destaques, categorias)       | RF11, RF19                       |
| 02 | `explorar.html`           | Explorar campanhas (pesquisa, filtros, ordenação) | RF11                             |
| 03 | `campanha.html`           | Detalhe da campanha + doação                      | RF3, RF9, RF12, RF15, RF19, RF20 |
| 04 | `entrar.html`             | Autenticação                                      | RF8                              |
| 05 | `registo.html`            | Registo de criadores e apoiadores                   | RF1                              |
| 06 | `painel.html`             | Painel do criador (indicadores e campanhas)         | RF7, RF19                        |
| 07 | `nova-campanha.html`      | Submissão de campanha                              | RF2, RF5, RF12, RF16             |
| 08 | `prestacao-contas.html`   | Prestação de contas e despesas                    | RF9                              |
| 09 | `minhas-doacoes.html`     | Histórico de doações                             | RF10, RF20                       |
| 10 | `perfil.html`             | Perfil e segurança da conta                        | RF13                             |
| 11 | `admin-pendentes.html`    | Fila de campanhas pendentes                         | RF6                              |
| 12 | `admin-validar.html`      | Aprovar / rejeitar campanha                         | RF2, RF6                         |
| 13 | `admin-utilizadores.html` | Gestão de utilizadores                             | RF14                             |
| 14 | `admin-relatorios.html`   | Relatórios de arrecadação                        | RF18                             |
| — | `mapa-telas.html`         | Mapa visual de todas as telas                       | Secção 6.8                     |

---

## Estrutura de pastas

```text
Projecto/
├── index.html               # Página inicial
├── explorar.html            # Catálogo de campanhas
├── campanha.html            # Detalhe + modal de doação
├── entrar.html / registo.html
├── painel.html              # Painel do criador
├── nova-campanha.html
├── prestacao-contas.html
├── minhas-doacoes.html
├── perfil.html
├── admin-pendentes.html
├── admin-validar.html
├── admin-utilizadores.html
├── admin-relatorios.html
├── mapa-telas.html          # Mapa dos protótipos
├── README.md
└── assets/
    ├── css/estilo.css       # Sistema de design (cores, componentes, responsivo)
    ├── js/dados.js          # Dados fictícios (campanhas, doações, utilizadores)
    ├── js/app.js            # Comportamento com jQuery (render, filtros, modais, validação)
    └── vendor/jquery.min.js # jQuery 3.7.1 local
```

---

## O que está funcional no protótipo

- Pesquisa e filtros de campanhas em tempo real (`explorar.html`).
- Página de campanha carregada por `?id=`, com abas de descrição, actualizações, documentos e contribuições.
- Doação com validação do montante (mínimo 50 MT), actualização imediata do valor arrecadado e da barra de progresso (RF19).
- Login e registo com validação de campos e mensagens de erro/sucesso.
- Submissão de campanha com validação de título, categoria, meta (mín. 50.000 MT), data futura, descrição e documentos.
- Prestação de contas: adicionar/remover despesas, cálculo automático de gasto, saldo e execução.
- Histórico de doações com filtro por método de pagamento e totais calculados.
- Administração: aprovar campanha, rejeitar com motivo obrigatório, bloquear/activar/remover utilizadores.
- Relatórios: gráfico de barras, distribuição por categoria e ranking das campanhas.
- Layout responsivo (telemóvel, tablet, computador) e navegação lateral em ecrãs pequenos.

> Todos os dados são fictícios e guardados apenas em memória (`assets/js/dados.js`). Nada é enviado para servidor. Na implementação final, estes pontos de leitura passam a chamadas AJAX ao back-end PHP/MySQL.

---

## Correspondência com os requisitos não funcionais

| RNF             | Como o protótipo responde                                                                                |
| --------------- | --------------------------------------------------------------------------------------------------------- |
| Segurança      | Campos de password com tipo `password`, validação de sessão e confirmação de acções destrutivas. |
| Confiabilidade  | Dados de demonstração isolados; acções com confirmação e mensagens de erro claras.                  |
| Desempenho      | Sem bibliotecas externas além do jQuery; CSS único e renderização local.                              |
| Usabilidade     | Interface consistente, mensagens de erro junto aos campos, navegação previsível.                       |
| Disponibilidade | Ficheiros estáticos, sem dependências de rede.                                                          |

---

## Próximos passos (implementação)

1. Criar a base de dados MySQL a partir do modelo relacional.
2. Substituir `dados.js` por pedidos AJAX (`$.get`, `$.post`) aos endpoints PHP.
3. Implementar autenticação com sessões PHP e password hash (`password_hash`).
4. Upload real de ficheiros com validação de tipo e tamanho.
5. Notificações automáticas de validação e actualizações (RF17).

---

**Autor:** Edmundo Fernando Mapotere · **Supervisor:** Afzal José Cuinhane · Maputo, Dezembro de 2026
