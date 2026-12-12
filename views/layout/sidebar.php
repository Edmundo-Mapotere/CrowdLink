<?php
$utilizadorSidebar = utilizadorActual();
$perfilSidebar = $utilizadorSidebar["tipo"];
$activoSidebar = isset($activo) ? $activo : "";
$itemSidebar = function ($chave, $href, $icone, $texto) use ($activoSidebar) {
    $classe = $chave === $activoSidebar ? " is-active" : "";
    return '<a class="side-link' . $classe . '" href="' . $href . '">' . icone($icone) . " " . e($texto) . "</a>";
};
?>
<aside class="sidebar">
  <a class="brand" href="../publico/index.php">
    <span class="brand-mark">A</span>
    <span>Apoia<small><?= $perfilSidebar === "administrador" ? "Administração" : ($perfilSidebar === "criador" ? "Painel do criador" : "Área do apoiador") ?></small></span>
  </a>

  <div class="side-label">Principal</div>
  <?php if ($perfilSidebar === "administrador"): ?>
    <?= $itemSidebar("pendentes", "../admin/pendentes.php", "shield", "Campanhas pendentes") ?>
  <?php elseif ($perfilSidebar === "criador"): ?>
    <?= $itemSidebar("painel", "../painel/painel.php", "chart", "Painel") ?>
  <?php else: ?>
    <?= $itemSidebar("doacoes", "../painel/minhas-doacoes.php", "wallet", "As minhas doações") ?>
  <?php endif; ?>
  <?= $itemSidebar("explorar", "../publico/explorar.php", "compass", "Explorar campanhas") ?>

  <?php if ($perfilSidebar === "criador"): ?>
    <div class="side-label">Criador</div>
    <?= $itemSidebar("nova", "../painel/nova-campanha.php", "plus", "Nova campanha") ?>
    <?= $itemSidebar("prestacao", "../painel/prestacao-contas.php", "file", "Prestação de contas") ?>
  <?php endif; ?>

  <div class="side-label">Conta</div>
  <?= $itemSidebar("perfil", "../painel/perfil.php", "user", "O meu perfil") ?>

  <?php if ($perfilSidebar === "administrador"): ?>
    <div class="side-label">Administração</div>
    <?= $itemSidebar("utilizadores", "../admin/utilizadores.php", "users", "Utilizadores") ?>
    <?= $itemSidebar("relatorios", "../admin/relatorios.php", "target", "Relatórios") ?>
  <?php endif; ?>

  <div class="side-foot">
    <div class="side-user">
      <span class="avatar<?= $perfilSidebar === "administrador" ? " amber" : "" ?>"><?= e($utilizadorSidebar["iniciais"]) ?></span>
      <div>
        <b><?= e($utilizadorSidebar["nome"]) ?></b>
        <span><?= e(ucfirst($perfilSidebar)) ?></span>
      </div>
    </div>
    <a class="side-link" href="../auth/sair.php"><?= icone("logout") ?> Terminar sessão</a>
  </div>
</aside>
<div class="sidebar-backdrop"></div>
