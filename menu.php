<?php
// Menu lateral usado por todas as páginas.
// Antes de incluir, a página define $pagina (ex.: $pagina = "painel";)
?>
<aside class="sidebar">
  <a class="logo" href="painel.php">
    <span class="logo-ic">🛵</span>
    <span class="logo-txt">Roteador<b>Entregas</b></span>
  </a>
  <nav class="nav" aria-label="Navegação principal">
    <a href="painel.php" <?= ativo($pagina, "painel") ?>>📊 Painel</a>
    <a href="pedidos.php" <?= ativo($pagina, "pedidos") ?>>📥 Pedidos</a>
    <a href="entregadores.php" <?= ativo($pagina, "entregadores") ?>>🛵 Entregadores</a>
    <a href="despacho.php" <?= ativo($pagina, "despacho") ?>>🚀 Despacho</a>
    <a href="mapa.php" <?= ativo($pagina, "mapa") ?>>🗺️ Mapa</a>
    <a href="busca.php" <?= ativo($pagina, "busca") ?>>🔎 Busca</a>
    <a href="estatisticas.php" <?= ativo($pagina, "estatisticas") ?>>📈 Estatísticas</a>
    <a href="login.html" class="sair">⏻ Sair</a>
  </nav>
  <div class="side-foot"><span class="dot ok"></span> Central online · Turno tarde</div>
</aside>
