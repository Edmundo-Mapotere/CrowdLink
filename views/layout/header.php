<?php $utilizadorHeader = utilizadorActual(); ?>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="../publico/index.php">
      <span class="brand-mark">A</span>
      <span>Apoia<small>Financiamento Colectivo</small></span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Abrir menu">
      <svg class="icon"><use href="#i-menu"></use></svg>
    </button>
    <nav class="site-nav">
      <a href="../publico/explorar.php">Explorar campanhas</a>
      <a href="../publico/index.php#como-funciona">Como funciona</a>
      <?php if ($utilizadorHeader === null || $utilizadorHeader["tipo"] === "criador"): ?>
        <a href="../painel/nova-campanha.php">Criar campanha</a>
      <?php endif; ?>
      <?php if ($utilizadorHeader !== null && $utilizadorHeader["tipo"] === "administrador"): ?>
        <a href="../admin/pendentes.php">Administração</a>
      <?php endif; ?>
    </nav>
    <div class="header-actions">
      <?php if ($utilizadorHeader === null): ?>
        <a class="btn btn-outline" href="../auth/entrar.php">Entrar</a>
        <a class="btn btn-primary" href="../auth/registo.php">Criar conta</a>
      <?php else: ?>
        <a class="btn btn-outline" href="<?= $utilizadorHeader["tipo"] === "administrador" ? "../admin/pendentes.php" : ($utilizadorHeader["tipo"] === "criador" ? "../painel/painel.php" : "../painel/minhas-doacoes.php") ?>">
          <?= e($utilizadorHeader["nome"]) ?>
        </a>
        <a class="btn btn-primary" href="../auth/sair.php">Sair</a>
      <?php endif; ?>
    </div>
  </div>
</header>
