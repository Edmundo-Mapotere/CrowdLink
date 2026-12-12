<?php
require_once __DIR__ . "/../../bootstrap.php";
?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mapa de telas — Apoia</title>
<link rel="stylesheet" href="../../public/css/estilo.css">
<style>
  .tela{display:block;background:#fff;border:1px solid var(--line);border-radius:var(--radius);overflow:hidden;color:var(--ink);transition:transform .18s ease,box-shadow .18s ease}
  .tela:hover{transform:translateY(-4px);box-shadow:var(--shadow);color:var(--ink)}
  .tela-top{height:96px;position:relative;padding:12px;display:flex;align-items:flex-end}
  .tela-top::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,transparent 40%,rgba(2,6,23,.35))}
  .tela-body{padding:14px 16px 16px}
  .tela-body b{display:block;font-size:.95rem}
  .tela-body span{font-size:.8rem;color:var(--muted)}
  .num{position:absolute;top:10px;left:10px;z-index:2;width:24px;height:24px;border-radius:8px;background:rgba(255,255,255,.92);color:var(--ink);font-size:.72rem;font-weight:800;display:grid;place-items:center}
</style>
</head>
<body data-page="mapa">

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="index.php">
      <span class="brand-mark">A</span>
      <span>Apoia<small>Mapa de telas</small></span>
    </a>
    <nav class="site-nav">
      <a href="index.php">Site público</a>
      <a href="../painel/painel.php">Área do criador</a>
      <a href="../admin/pendentes.php">Administração</a>
      <a href="mapa-telas.php" class="is-active">Mapa de telas</a>
    </nav>
    <div class="header-actions">
      <a class="btn btn-primary" href="index.php">Abrir plataforma</a>
    </div>
  </div>
</header>

<main>
  <section class="section-tight" style="background:#fff;border-bottom:1px solid var(--line)">
    <div class="container">
      <span class="eyebrow-dark">Secção 6.8 — Protótipos das interfaces</span>
      <h1 class="mt-8">Mapa de telas do sistema</h1>
      <p class="text-muted" style="max-width:52rem">Conjunto de ecrãs de alta fidelidade que representam as interfaces da Plataforma de Financiamento Colectivo. Cada tela corresponde a um requisito funcional do plano de acção e está ligada a dados reais da base de dados.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section-head">
        <div><h2>1. Área pública</h2><p>Acesso sem autenticação: divulgação e pesquisa de campanhas.</p></div>
      </div>
      <div class="grid grid-3">
        <a class="tela" href="index.php">
          <div class="tela-top thumb-1"><span class="num">01</span><span class="badge badge-glass">Página inicial</span></div>
          <div class="tela-body"><b>Início</b><span>Hero, campanhas em destaque, categorias e como funciona.</span></div>
        </a>
        <a class="tela" href="explorar.php">
          <div class="tela-top thumb-7"><span class="num">02</span><span class="badge badge-glass">Catálogo</span></div>
          <div class="tela-body"><b>Explorar campanhas</b><span>Pesquisa, filtros por categoria e ordenação (RF11).</span></div>
        </a>
        <a class="tela" href="campanha.php?id=1">
          <div class="tela-top thumb-3"><span class="num">03</span><span class="badge badge-glass">Detalhe</span></div>
          <div class="tela-body"><b>Detalhe da campanha</b><span>Descrição, documentos, contribuições, contas e doação (RF3, RF9, RF12).</span></div>
        </a>
        <a class="tela" href="../auth/entrar.php">
          <div class="tela-top thumb-2"><span class="num">04</span><span class="badge badge-glass">Autenticação</span></div>
          <div class="tela-body"><b>Entrar</b><span>Login com validação de e-mail e password (RF8).</span></div>
        </a>
        <a class="tela" href="../auth/registo.php">
          <div class="tela-top thumb-4"><span class="num">05</span><span class="badge badge-glass">Registo</span></div>
          <div class="tela-body"><b>Criar conta</b><span>Cadastro de criadores e apoiadores (RF1).</span></div>
        </a>
      </div>

      <div class="section-head mt-32">
        <div><h2>2. Área do criador e do apoiador</h2><p>Telas autenticadas de gestão de campanhas, doações e perfil.</p></div>
      </div>
      <div class="grid grid-3">
        <a class="tela" href="../painel/painel.php">
          <div class="tela-top thumb-6"><span class="num">06</span><span class="badge badge-glass">Painel</span></div>
          <div class="tela-body"><b>Painel do criador</b><span>Indicadores, lista e estado das campanhas (RF7, RF19).</span></div>
        </a>
        <a class="tela" href="../painel/nova-campanha.php">
          <div class="tela-top thumb-8"><span class="num">07</span><span class="badge badge-glass">Formulário</span></div>
          <div class="tela-body"><b>Nova campanha</b><span>Título, categoria, meta, prazo e ficheiros (RF2, RF5, RF16).</span></div>
        </a>
        <a class="tela" href="../painel/prestacao-contas.php">
          <div class="tela-top thumb-5"><span class="num">08</span><span class="badge badge-glass">Contas</span></div>
          <div class="tela-body"><b>Prestação de contas</b><span>Despesas, comprovativos e saldo (RF9).</span></div>
        </a>
        <a class="tela" href="../painel/minhas-doacoes.php">
          <div class="tela-top thumb-2"><span class="num">09</span><span class="badge badge-glass">Histórico</span></div>
          <div class="tela-body"><b>As minhas doações</b><span>Histórico, métodos e recibos (RF10, RF20).</span></div>
        </a>
        <a class="tela" href="../painel/perfil.php">
          <div class="tela-top thumb-1"><span class="num">10</span><span class="badge badge-glass">Conta</span></div>
          <div class="tela-body"><b>O meu perfil</b><span>Dados pessoais, segurança e notificações (RF13).</span></div>
        </a>
      </div>

      <div class="section-head mt-32">
        <div><h2>3. Área de administração</h2><p>Validação de campanhas, gestão de utilizadores e relatórios.</p></div>
      </div>
      <div class="grid grid-3">
        <a class="tela" href="../admin/pendentes.php">
          <div class="tela-top thumb-3"><span class="num">11</span><span class="badge badge-glass">Fila</span></div>
          <div class="tela-body"><b>Campanhas pendentes</b><span>Lista de submissões à espera de validação (RF6).</span></div>
        </a>
        <a class="tela" href="../admin/validar.php?id=4">
          <div class="tela-top thumb-8"><span class="num">12</span><span class="badge badge-glass">Decisão</span></div>
          <div class="tela-body"><b>Validar campanha</b><span>Análise de documentos, aprovação e rejeição com motivo.</span></div>
        </a>
        <a class="tela" href="../admin/utilizadores.php">
          <div class="tela-top thumb-4"><span class="num">13</span><span class="badge badge-glass">Contas</span></div>
          <div class="tela-body"><b>Utilizadores</b><span>Pesquisa, bloqueio e remoção de contas (RF14).</span></div>
        </a>
        <a class="tela" href="../admin/relatorios.php">
          <div class="tela-top thumb-6"><span class="num">14</span><span class="badge badge-glass">Relatórios</span></div>
          <div class="tela-body"><b>Relatórios de arrecadação</b><span>Gráficos, ranking e exportação (RF18).</span></div>
        </a>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-bottom" style="margin-top:0;border-top:0">
      <span>© 2026 Apoia — Plataforma de financiamento colectivo · CV5 Técnico de Programação de Aplicações Web</span>
      <span><a href="index.php" style="display:inline;color:#9ec9c3">Voltar ao início</a></span>
    </div>
  </div>
</footer>

<script src="../../public/vendor/jquery.min.js"></script>
<script src="../../public/js/app.js"></script>
</body>
</html>
