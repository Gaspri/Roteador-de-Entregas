<?php
require "funcoes.php";

$pedidos = lerPedidos();
$frota = lerEntregadores();
$fila = pegarFila($pedidos);

// MATRIZ 2D 10x10 (linha = Y, coluna = X)
$matriz = montarMatriz($pedidos, $frota);

$letras = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J");

// pedidos que ainda não foram entregues (fila + mochilas)
$pendentes = array();
foreach ($pedidos as $p) {
    if ($p["entregador"] !== "#ok") {
        $pendentes[] = $p;
    }
}

$totalMarcadores = 1 + count($pendentes) + count($frota);
$pagina = "mapa";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mapa · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Mapa da cidade</h1>
        <p>Matriz 10×10 · linha = Y · coluna = X · central em Q(1,1)</p>
      </div>
      <div class="user">
        <span class="tag"><?= $totalMarcadores ?> marcadores</span>
        <span class="avatar">CS</span>
      </div>
    </header>

    <div class="grid g-21">

      <!-- MAPA -->
      <section class="card">
        <div class="card-head">
          <h2>🗺️ Quadrantes monitorados</h2>
          <span class="tag">matriz[$y][$x]</span>
        </div>
        <div class="mapa-box">
          <div class="eixo-y" aria-hidden="true"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span><span>10</span></div>
          <div class="mapa">
            <?php desenharMapa($matriz); ?>
          </div>
          <div class="eixo-x" aria-hidden="true"><span>A</span><span>B</span><span>C</span><span>D</span><span>E</span><span>F</span><span>G</span><span>H</span><span>I</span><span>J</span></div>
        </div>
        <div class="legenda">
          <span><i class="chip chip-acc"></i> Central de despacho</span>
          <span><i class="chip chip-info"></i> Entregador (na central ou indo para a próxima entrega)</span>
          <span><i class="chip chip-ok"></i> Ponto de entrega</span>
        </div>
      </section>

      <!-- PAINEL LATERAL -->
      <div class="col">

        <section class="card">
          <div class="card-head">
            <h2>📍 Posições</h2>
          </div>
          <div class="res-linha"><span>Q(1,1) · A1</span><b>🏢 Central</b></div>

          <?php foreach ($matriz as $y => $linha): ?>
            <?php foreach ($linha as $x => $celula): ?>
              <?php foreach ($celula as $marcador): ?>
                <?php if ($marcador["tipo"] != "central"): ?>
                  <div class="res-linha">
                    <span>Q(<?= $x ?>,<?= $y ?>) · <?= $letras[$x - 1] . $y ?></span>
                    <b><?= $marcador["tipo"] == "moto" ? "🛵" : "📦" ?> <?= h($marcador["texto"]) ?></b>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </section>

        <section class="card">
          <div class="card-head">
            <h2>🧭 Rota de cada entregador</h2>
          </div>
          <?php
          $temRota = false;
          foreach ($frota as $e) {
              $mochila = pegarMochila($pedidos, $e["id"]);
              if (count($mochila) > 0) {
                  $temRota = true;
                  // sai da central e entrega do topo da pilha para baixo
                  $total = 0;
                  $ax = 1;
                  $ay = 1;
                  $caminho = "Central";
                  for ($n = count($mochila) - 1; $n >= 0; $n--) {
                      $total = $total + distancia($ax, $ay, $mochila[$n]["x"], $mochila[$n]["y"]);
                      $ax = $mochila[$n]["x"];
                      $ay = $mochila[$n]["y"];
                      $caminho = $caminho . " → " . $mochila[$n]["codigo"];
                  }
                  echo '<div class="res-linha"><span>' . h($e["nome"]) . ': ' . h($caminho) . '</span><b class="mono">' . $total . ' quadras</b></div>';
              }
          }
          if (!$temRota) {
              echo '<p class="vazio">Nenhum entregador em rota.</p>';
          }
          ?>
        </section>

        <section class="card">
          <div class="card-head">
            <h2>📐 Distância da central (fila)</h2>
          </div>
          <?php foreach ($fila as $p): ?>
            <div class="res-linha">
              <span>Central → <?= h($p["codigo"]) ?> (<?= $p["x"] ?>,<?= $p["y"] ?>)</span>
              <b class="mono"><?= distancia(1, 1, $p["x"], $p["y"]) ?> quadras</b>
            </div>
          <?php endforeach; ?>
          <?php if (count($fila) == 0): ?>
            <p class="vazio">Fila vazia.</p>
          <?php endif; ?>
        </section>

      </div>
    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
