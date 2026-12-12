<?php $utilizadorFooter = utilizadorActual(); ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand"><span class="brand-mark">A</span> Apoia</div>
        <p style="color:#9ec9c3;font-size:.88rem;max-width:22rem">Plataforma de financiamento colectivo desenvolvida como projecto integrado do curso CV5 — Técnico de Programação de Aplicações Web.</p>
      </div>
      <div>
        <h4>Plataforma</h4>
        <a href="../publico/explorar.php">Explorar campanhas</a>
        <?php if ($utilizadorFooter === null || $utilizadorFooter["tipo"] === "criador"): ?>
          <a href="../painel/nova-campanha.php">Criar campanha</a>
        <?php endif; ?>
        <?php if ($utilizadorFooter === null): ?>
          <a href="../auth/registo.php">Criar conta</a>
        <?php endif; ?>
      </div>
      <div>
        <h4>Apoiador</h4>
        <a href="../publico/explorar.php">Descobrir campanhas</a>
        <?php if ($utilizadorFooter === null): ?>
          <a href="../auth/entrar.php">Entrar</a>
        <?php else: ?>
          <a href="../painel/minhas-doacoes.php">As minhas doações</a>
          <a href="../painel/perfil.php">Perfil</a>
        <?php endif; ?>
      </div>
      <div>
        <h4>Administração</h4>
        <?php if ($utilizadorFooter !== null && $utilizadorFooter["tipo"] === "administrador"): ?>
          <a href="../admin/pendentes.php">Campanhas pendentes</a>
          <a href="../admin/utilizadores.php">Utilizadores</a>
          <a href="../admin/relatorios.php">Relatórios</a>
        <?php else: ?>
          <a href="../auth/entrar.php">Área reservada</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© 2026 Apoia — Plataforma de financiamento colectivo.</span>
      <span>Maputo, Moçambique</span>
    </div>
  </div>
</footer>
