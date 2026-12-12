<?php $utilizadorTopbar = utilizadorActual(); ?>
<header class="topbar">
  <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Abrir menu">
    <svg class="icon"><use href="#i-menu"></use></svg>
  </button>
  <div class="crumbs"><?= $crumbs ?></div>
  <div class="topbar-actions">
    <a class="icon-btn" href="../painel/perfil.php#notificacoes" aria-label="Notificações">
      <svg class="icon"><use href="#i-bell"></use></svg>
    </a>
    <a class="avatar sm<?= $utilizadorTopbar["tipo"] === "administrador" ? " amber" : "" ?>" href="../painel/perfil.php" title="O meu perfil"><?= e($utilizadorTopbar["iniciais"]) ?></a>
  </div>
</header>
